<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AdminRole;
use App\Enums\UserType;
use App\Models\Mavira\Invitation;
use App\Models\Mavira\Patient;
use App\Support\LoginEntrance;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'admin_role', 'user_type', 'care_account', 'owner_id', 'care_role', 'can_edit', 'business_name', 'abn', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;

    /** Mavira Health care accounts (care_account): an owner owns patients and users; a user belongs to one owner. */
    public const CARE_OWNER = 'owner';

    public const CARE_USER = 'user';

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->user_type === null) {
                $user->user_type = UserType::Admin;
            }

            if ($user->user_type === UserType::Admin && $user->admin_role === null) {
                $user->admin_role = AdminRole::Support;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'admin_role' => AdminRole::class,
            'user_type' => UserType::class,
            'can_edit' => 'boolean',
            'care_disabled_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------------ Mavira Health care accounts

    public function isCareOwner(): bool
    {
        return $this->care_account === self::CARE_OWNER;
    }

    public function isCareUser(): bool
    {
        return $this->care_account === self::CARE_USER && $this->owner_id !== null;
    }

    /** A user's owner. */
    public function careOwner(): BelongsTo
    {
        return $this->belongsTo(self::class, 'owner_id');
    }

    /** An owner's users. */
    public function careUsers(): HasMany
    {
        return $this->hasMany(self::class, 'owner_id')->where('care_account', self::CARE_USER);
    }

    /** Patients an owner owns. */
    public function ownedPatients(): HasMany
    {
        return $this->hasMany(Patient::class, 'owner_user_id');
    }

    /** Patients a user is assigned to. */
    public function assignedPatients(): BelongsToMany
    {
        return $this->belongsToMany(Patient::class, 'mavira_patient_user', 'user_id', 'patient_id')
            ->withPivot(['granted_by'])
            ->withTimestamps();
    }

    /** "Owner", or the user's role (the same on all their patients). */
    public function careRoleLabel(): ?string
    {
        if ($this->isCareOwner()) {
            return 'Owner';
        }

        return $this->care_role ? (string) config('mavira.roles.'.$this->care_role, ucfirst((string) $this->care_role)) : null;
    }

    /** A user created by an owner who has not accepted the invitation (set a password) yet. */
    public function hasPendingCareInvitation(): bool
    {
        return Invitation::query()->where('user_id', $this->id)->whereNull('accepted_at')->exists();
    }

    public function clientMemberships(): HasMany
    {
        return $this->hasMany(ClientUser::class, 'auth_user_id');
    }

    public function primaryClientMembership(): HasOne
    {
        return $this->hasOne(ClientUser::class, 'auth_user_id')->where('role', 5);
    }

    /**
     * A VOCC card holder: someone who signs in through their own card's login rather than
     * as a member of the client. They see their card and nothing else — legacy bounced them
     * out of every dashboard action.
     */
    public function isVocCardHolder(): bool
    {
        return $this->user_type === UserType::Voc
            && ! $this->hasActiveClientMembership();
    }

    /**
     * Standing to use the client portal: an active membership of some client.
     *
     * This is what the client login asks for. Legacy authenticated that door against
     * `client_users`, so an "Additional User Access Login" - which exists only in `voc_users`
     * - could not use it, while an email present in both tables could use either door. This
     * predicate reproduces both halves of that.
     */
    public function hasActiveClientMembership(): bool
    {
        return $this->clientMemberships()->active()->exists();
    }

    /**
     * Standing to use the VOCC login: a `voc_users` row points at this identity.
     *
     * Deliberately not a `user_type` check. VocUserProvisioner::provision() links a voc row to
     * an email that already signs in as a client or admin *without* changing its type, so a
     * real card holder can be user_type = portal; live data already has that shape.
     */
    public function hasVocCardHolderAccess(): bool
    {
        return VocUser::query()->where('auth_user_id', $this->id)->exists();
    }

    /**
     * Each panel needs the door it belongs to *and* the role that door serves. A person may hold
     * several roles under this one login; the door they signed in at picks which one they act
     * in, so an admin who is also a card holder is only a card holder after /voclogin, and only
     * an admin after the admin login. See LoginEntrance.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        $door = LoginEntrance::current($this);

        if ($panel->getId() === 'portal') {
            return match ($door) {
                LoginEntrance::CLIENT => $this->hasActiveClientMembership(),
                // An unlinked legacy card holder still counts: provisioning may not have
                // pointed the voc_users row at this login yet.
                LoginEntrance::VOC => $this->hasVocCardHolderAccess() || $this->user_type === UserType::Voc,
                default => false,
            };
        }

        return $door === LoginEntrance::ADMIN && $this->holdsAdminRole();
    }

    /**
     * Holds a Mavira Health admin role. "Enable Admin Access" on a client member is not one — in
     * legacy it granted full rights inside their own client account, never over Mavira Health.
     */
    public function holdsAdminRole(): bool
    {
        if ($this->admin_role instanceof AdminRole) {
            return $this->admin_role->canAccessPanel();
        }

        return $this->user_type === UserType::Admin
            && (str_ends_with((string) $this->email, '@scanlink.com') || $this->id === 1);
    }

    public function canManageAdmins(): bool
    {
        return $this->admin_role === AdminRole::SuperAdmin;
    }
}
