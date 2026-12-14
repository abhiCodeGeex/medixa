<?php

namespace App\Models\Medixa;

use App\Jobs\Medixa\EnsurePatientShortLinks;
use App\Models\User;
use App\Services\Medixa\PatientLinks;
use App\Services\ShortUrlClient;
use Database\Factories\Medixa\PatientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'medixa_patients';

    protected $fillable = [
        'owner_user_id', 'first_name', 'last_name', 'date_of_birth', 'photo_path',
        'status', 'id_type', 'scan_token', 'id_active', 'last_accessed_at',
        'photo_expires_at',
    ];

    protected $hidden = ['scan_token', 'qr_short_url', 'nfc_short_url', 'scan_pin'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'id_active' => 'boolean',
            'last_accessed_at' => 'datetime',
            'scan_pin_enabled' => 'boolean',
            'photo_expires_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient): void {
            $patient->scan_token ??= self::newScanToken();
        });

        // Short links (PatientLinks) point at the scan link. A new patient gets them in the
        // background; when the ID is replaced the old ones are dropped, so a lost card stops working,
        // and new ones are made for the new link.
        static::created(fn (Patient $patient) => self::queueShortLinks($patient));
        static::updating(function (Patient $patient): void {
            if ($patient->isDirty('scan_token')) {
                $patient->qr_short_url = null;
                $patient->nfc_short_url = null;
            }
        });
        static::updated(function (Patient $patient): void {
            if ($patient->wasChanged('scan_token')) {
                self::queueShortLinks($patient);
            }
        });
    }

    private static function queueShortLinks(Patient $patient): void
    {
        if (app(ShortUrlClient::class)->isConfigured()) {
            EnsurePatientShortLinks::dispatch($patient->id)->afterCommit();
        }
    }

    /** QR code / ID card link: the short link when one exists, otherwise the scan link. */
    public function qrLink(): string
    {
        return app(PatientLinks::class)->qr($this);
    }

    /** NFC wristband link: the short link when one exists, otherwise the scan link + ?t=nfc. */
    public function nfcLink(): string
    {
        return app(PatientLinks::class)->nfc($this);
    }

    public static function newScanToken(): string
    {
        return Str::random(40);
    }

    protected static function newFactory(): PatientFactory
    {
        return PatientFactory::new();
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PatientSection::class, 'patient_id');
    }

    /** Assignments of the owner's users to this patient. */
    public function accessGrants(): HasMany
    {
        return $this->hasMany(PatientAccess::class, 'patient_id');
    }

    /** The owner's users assigned to this patient. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'medixa_patient_user', 'patient_id', 'user_id')
            ->withPivot(['granted_by'])
            ->withTimestamps();
    }

    /**
     * Assign exactly these users of the patient's owner (anyone else is ignored). $users is a list
     * of user ids; [userId => anything] is accepted too (the values are ignored: role and Edit
     * Profile are on the user).
     *
     * @param  array<int|string, mixed>  $users
     */
    public function syncUsers(array $users, ?int $grantedBy = null): void
    {
        $ids = [];
        foreach ($users as $key => $value) {
            $ids[] = (int) (is_array($value) ? $key : $value);
        }

        $allowed = User::query()
            ->where('care_account', User::CARE_USER)
            ->where('owner_id', $this->owner_user_id)
            ->whereIn('id', $ids)
            ->pluck('id')->all();

        $this->users()->syncWithPivotValues($allowed, ['granted_by' => $grantedBy ?? $this->owner_user_id], true);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'patient_id');
    }

    public function careNotes(): HasMany
    {
        return $this->hasMany(CareNote::class, 'patient_id');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class, 'patient_id');
    }

    /** Section row for a key, created (empty, template ticks) if missing. */
    public function section(string $key): PatientSection
    {
        return $this->sections()->firstOrCreate(['section_key' => $key]);
    }

    /**
     * Patients the user can open: their own (owner), or assigned to them by their owner (user).
     * Same rule as SectionPermissions::hasAccess.
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->care_disabled_at !== null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('owner_user_id', $user->id);

            if ($user->isCareUser()) {
                $q->orWhere(fn (Builder $a) => $a
                    ->where('owner_user_id', $user->owner_id)
                    ->whereHas('accessGrants', fn (Builder $g) => $g->where('user_id', $user->id)));
            }
        });
    }

    /**
     * Patients the user manages = owns. The one definition used by Devices, Reports, Orders and
     * the menu (same rule as SectionPermissions::canManage).
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        return $query->where('owner_user_id', $user->id);
    }

    /** Access-checked URL of the patient's photo, or null when none is uploaded. */
    public function photoUrl(): ?string
    {
        if (blank($this->photo_path)) {
            return null;
        }

        // Cache-buster so a replaced photo shows straight away.
        return route('medixa.patients.photo.show', ['patient' => $this->id, 'v' => substr(md5((string) $this->photo_path), 0, 8)]);
    }

    /** The photo's renewal date has passed (false when no date is set). */
    public function photoExpired(): bool
    {
        return $this->photo_expires_at !== null && $this->photo_expires_at->lt(today());
    }

    /** The photo is still valid but its renewal date is within $days days. */
    public function photoExpiresSoon(int $days = 30): bool
    {
        return $this->photo_expires_at !== null
            && ! $this->photoExpired()
            && $this->photo_expires_at->lte(today()->addDays($days));
    }

    /** Up to two initials for the avatar placeholder. */
    public function initials(): string
    {
        $initials = mb_substr((string) $this->first_name, 0, 1).mb_substr((string) $this->last_name, 0, 1);

        return mb_strtoupper($initials !== '' ? $initials : '?');
    }

    /** Public scan URL encoded in QR codes and written to NFC tags. */
    public function scanUrl(): string
    {
        return url('/m/'.$this->scan_token);
    }
}
