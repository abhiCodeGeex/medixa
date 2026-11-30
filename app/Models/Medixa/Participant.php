<?php

namespace App\Models\Medixa;

use App\Models\User;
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
        'owner_user_id', 'first_name', 'last_name', 'date_of_birth', 'photo_path',
        'status', 'id_type', 'scan_token', 'id_active', 'last_accessed_at',
    ];

    protected $hidden = ['scan_token'];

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
        });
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
        return $query->whereHas('accessGrants', fn (Builder $q) => $q->where('user_id', $user->id));
    }

    /** Public scan URL encoded in QR codes and written to NFC tags. */
    public function scanUrl(): string
    {
        return url('/m/'.$this->scan_token);
    }
}
