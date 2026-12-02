<?php

namespace App\Models\Medixa;

use App\Jobs\Medixa\EnsureParticipantShortLinks;
use App\Models\User;
use App\Services\Medixa\ParticipantLinks;
use App\Services\ShortUrlClient;
use Database\Factories\Medixa\ParticipantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'medixa_participants';

    protected $fillable = [
        'owner_user_id', 'organisation_id', 'first_name', 'last_name', 'date_of_birth', 'photo_path',
        'status', 'id_type', 'scan_token', 'id_active', 'last_accessed_at',
    ];

    protected $hidden = ['scan_token', 'qr_short_url', 'nfc_short_url'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'id_active' => 'boolean',
            'last_accessed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Participant $participant): void {
            $participant->scan_token ??= self::newScanToken();

            // A participant created by someone who manages an organisation belongs to it, so the
            // organisation's team gets access at their member level.
            if ($participant->organisation_id === null && $participant->owner_user_id) {
                $owner = User::query()->find($participant->owner_user_id);
                $organisation = Organisation::currentFor($owner);
                if ($organisation && $organisation->isManagedBy($owner)) {
                    $participant->organisation_id = $organisation->id;
                }
            }
        });

        // Short links (ParticipantLinks) point at the scan link. A new participant gets them in the
        // background; when the ID is replaced the old ones are dropped, so a lost card stops working,
        // and new ones are made for the new link.
        static::created(fn (Participant $participant) => self::queueShortLinks($participant));
        static::updating(function (Participant $participant): void {
            if ($participant->isDirty('scan_token')) {
                $participant->qr_short_url = null;
                $participant->nfc_short_url = null;
            }
        });
        static::updated(function (Participant $participant): void {
            if ($participant->wasChanged('scan_token')) {
                self::queueShortLinks($participant);
            }
        });
    }

    private static function queueShortLinks(Participant $participant): void
    {
        if (app(ShortUrlClient::class)->isConfigured()) {
            EnsureParticipantShortLinks::dispatch($participant->id)->afterCommit();
        }
    }

    /** QR code / ID card link: the short link when one exists, otherwise the scan link. */
    public function qrLink(): string
    {
        return app(ParticipantLinks::class)->qr($this);
    }

    /** NFC wristband link: the short link when one exists, otherwise the scan link + ?t=nfc. */
    public function nfcLink(): string
    {
        return app(ParticipantLinks::class)->nfc($this);
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }

    public static function newScanToken(): string
    {
        return Str::random(40);
    }

    protected static function newFactory(): ParticipantFactory
    {
        return ParticipantFactory::new();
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
        return $this->hasMany(ParticipantSection::class, 'participant_id');
    }

    public function accessGrants(): HasMany
    {
        return $this->hasMany(ParticipantAccess::class, 'participant_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'medixa_participant_user', 'participant_id', 'user_id')
            ->withPivot(['level', 'granted_by'])
            ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'participant_id');
    }

    public function careNotes(): HasMany
    {
        return $this->hasMany(CareNote::class, 'participant_id');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class, 'participant_id');
    }

    /** Section row for a key, created (empty, visible, default permissions) if missing. */
    public function section(string $key): ParticipantSection
    {
        return $this->sections()->firstOrCreate(['section_key' => $key], ['is_visible' => true]);
    }

    /** Participants the user holds any level on. */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        // Direct grant on the participant, or membership of the participant's organisation.
        return $query->where(function (Builder $q) use ($user): void {
            $q->whereHas('accessGrants', fn (Builder $g) => $g->where('user_id', $user->id))
                ->orWhereIn('organisation_id', OrganisationMember::query()->select('organisation_id')->where('user_id', $user->id));
        });
    }

    /**
     * Participants the user manages: level >= manage_level given directly, or held in the
     * participant's organisation. The one definition used by Access, Devices, Reports, Orders and the menu
     * (same rule as SectionPermissions::canManage, which takes the higher of the two).
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        $manageLevel = (int) config('medixa.manage_level', 4);

        return $query->where(function (Builder $q) use ($user, $manageLevel): void {
            $q->whereHas('accessGrants', fn (Builder $g) => $g->where('user_id', $user->id)->where('level', '>=', $manageLevel))
                ->orWhereIn('organisation_id', OrganisationMember::query()->select('organisation_id')
                    ->where('user_id', $user->id)->where('level', '>=', $manageLevel));
        });
    }

    /** Access-checked URL of the participant's photo, or null when none is uploaded. */
    public function photoUrl(): ?string
    {
        if (blank($this->photo_path)) {
            return null;
        }

        // Cache-buster so a replaced photo shows straight away.
        return route('medixa.participants.photo.show', ['participant' => $this->id, 'v' => substr(md5((string) $this->photo_path), 0, 8)]);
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
