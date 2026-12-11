<?php

namespace App\Services\Medixa;

use App\Enums\UserType;
use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creating owners (admin) and users (owners), and their email invitations to set a password
 * (docs/owners-patients-spec.md, sections 1-2). One rule for both doors:
 *   - an email belongs to one owner only, and an owner can never also be a user;
 *   - an account that exists but is not a care account yet (e.g. a removed user) is reused and
 *     told by email; anyone else gets a new account and an invitation link (valid 14 days).
 */
class CareAccounts
{
    public function __construct(private readonly SectionPermissions $perms) {}

    // ------------------------------------------------------------------ owners (admin)

    /** @return array{0: User, 1: string} [owner, message] */
    public function createOwner(string $name, string $email, ?User $admin): array
    {
        $email = self::normaliseEmail($email);
        $existing = self::userByEmail($email);

        if ($existing) {
            if ($existing->isCareOwner()) {
                throw new InvalidArgumentException('That email already belongs to an owner.');
            }
            if ($existing->isCareUser()) {
                throw new InvalidArgumentException('That email belongs to a user of another owner. An owner cannot also be a user.');
            }
            if ($existing->holdsAdminRole()) {
                throw new InvalidArgumentException('That email belongs to an admin account.');
            }

            $existing->forceFill(['care_account' => User::CARE_OWNER, 'owner_id' => null, 'care_role' => null, 'can_edit' => false])->save();
            Mail::to($existing->email)->send(new InvitationMail(Invitation::KIND_OWNER, $existing, (string) ($admin?->name ?? 'Medixa'), route('medixa.login'), true));
            app(AccessLogger::class)->log(null, 'owner_created', null, 'admin', "{$email} (existing account) is now an owner");

            return [$existing, "{$existing->email} already had an account and is now an owner. We've emailed them."];
        }

        $owner = User::query()->create([
            'name' => trim($name) !== '' ? trim($name) : Str::before($email, '@'),
            'email' => $email,
            'password' => Str::random(48),
            'user_type' => UserType::Portal,
            'admin_role' => null,
            'care_account' => User::CARE_OWNER,
        ]);

        $this->invite($owner, Invitation::KIND_OWNER, null, $admin);
        app(AccessLogger::class)->log(null, 'owner_created', null, 'admin', "{$email} invited as owner");

        return [$owner, "Owner created. We've emailed {$email} a link to set their password."];
    }

    // ------------------------------------------------------------------ users (owner)

    /**
     * 'role' / 'can_edit' apply to all the user's patients; 'patients' as in syncPatients().
     *
     * @param  array{name: string, email: string, role: string, can_edit?: bool, patients?: array<int|string, mixed>}  $data
     * @return array{0: User, 1: string} [user, message]
     */
    public function createUser(User $owner, array $data, ?User $actor = null): array
    {
        $actor ??= $owner;
        $email = self::normaliseEmail($data['email']);
        $role = self::role($data['role']);
        $canEdit = (bool) ($data['can_edit'] ?? false);

        if ($problem = self::emailProblemForUser($email, $owner)) {
            throw new InvalidArgumentException($problem);
        }

        $existing = self::userByEmail($email);

        return DB::transaction(function () use ($owner, $actor, $data, $email, $role, $canEdit, $existing): array {
            $fields = ['care_account' => User::CARE_USER, 'owner_id' => $owner->id, 'care_role' => $role, 'can_edit' => $canEdit];

            if ($existing) {
                $existing->forceFill($fields)->save();
                $this->syncPatients($owner, $existing, (array) ($data['patients'] ?? []));
                Mail::to($existing->email)->send(new InvitationMail(Invitation::KIND_USER, $existing, (string) $owner->name, route('medixa.login'), true));
                app(AccessLogger::class)->log(null, 'user_created', null, 'web', "{$email} (existing account) added as {$role} by owner #{$owner->id}");

                return [$existing, "{$existing->name} already had a Medixa account and is now one of your users. We've emailed them."];
            }

            $user = User::query()->create([
                'name' => trim((string) $data['name']),
                'email' => $email,
                'password' => Str::random(48),
                'user_type' => UserType::Portal,
                'admin_role' => null,
            ] + $fields);

            $this->syncPatients($owner, $user, (array) ($data['patients'] ?? []));
            $this->invite($user, Invitation::KIND_USER, $owner, $actor);
            app(AccessLogger::class)->log(null, 'user_created', null, 'web', "{$email} invited as {$role} by owner #{$owner->id}");

            return [$user, "Invitation sent to {$email}."];
        });
    }

    /**
     * Changes the user's role / Edit Profile (all their patients) and, when 'patients' is given,
     * which patients they are assigned to (see syncPatients()).
     *
     * @param array{name?: string, role: string, can_edit?: bool, patients?: array<int|string, mixed>} $data
     */
    public function updateUser(User $owner, User $user, array $data): void
    {
        $this->assertOwns($owner, $user);

        $fill = ['care_role' => self::role($data['role']), 'can_edit' => (bool) ($data['can_edit'] ?? false)];
        if (isset($data['name']) && trim((string) $data['name']) !== '' && $user->hasPendingCareInvitation()) {
            $fill['name'] = trim((string) $data['name']); // the user sets their own name once active
        }

        DB::transaction(function () use ($owner, $user, $fill, $data): void {
            $user->forceFill($fill)->save();
            if (array_key_exists('patients', $data)) {
                $this->syncPatients($owner, $user, (array) ($data['patients'] ?? []));
            }
        });
        $this->perms->forget();

        app(AccessLogger::class)->log(null, 'user_changed', null, 'web', "{$user->email}: {$fill['care_role']}".($fill['can_edit'] ? ' + Edit Profile' : ''));
    }

    /**
     * Removes the user: all access goes. A user who never accepted is deleted; anyone else keeps
     * their login (no care account any more) so their past notes stay signed with their name.
     */
    public function removeUser(User $owner, User $user): void
    {
        $this->assertOwns($owner, $user);

        DB::transaction(function () use ($user): void {
            $neverActive = $user->hasPendingCareInvitation() && $user->email_verified_at === null
                && ! \App\Models\Medixa\CareNote::query()->where('user_id', $user->id)->exists();

            $user->assignedPatients()->detach();
            Invitation::query()->where('user_id', $user->id)->delete();
            \App\Models\Medixa\AlertSubscription::query()->where('user_id', $user->id)->delete();

            if ($neverActive) {
                $user->delete();
            } else {
                $user->forceFill(['care_account' => null, 'owner_id' => null, 'care_role' => null, 'can_edit' => false])->save();
                $user->tokens()->delete();
            }
        });
        $this->perms->forget();

        app(AccessLogger::class)->log(null, 'user_removed', null, 'web', "{$user->email} removed by owner #{$owner->id}");
    }

    /** New link (14 more days) and the email again. */
    public function resend(User $account, ?User $actor = null): Invitation
    {
        $invitation = Invitation::query()->where('user_id', $account->id)->whereNull('accepted_at')->latest('id')->first();
        abort_if($invitation === null, 404, 'There is no pending invitation for this account.');

        $invitation->renew();
        $this->mail($invitation, $actor);

        return $invitation;
    }

    /**
     * Assign exactly these patients (of the owner) to the user. $patients is a list of patient ids;
     * [patientId => anything] is accepted too (values ignored: role / Edit Profile are on the user).
     *
     * @param  array<int|string, mixed>  $patients
     */
    public function syncPatients(User $owner, User $user, array $patients): void
    {
        $ids = [];
        foreach ($patients as $key => $value) {
            $ids[] = (int) (is_array($value) ? $key : $value);
        }

        $allowed = Participant::query()->where('owner_user_id', $owner->id)
            ->whereIn('id', $ids)->pluck('id')->all();

        $user->assignedPatients()->syncWithPivotValues($allowed, ['granted_by' => $owner->id], true);
        $this->perms->forget();
    }

    /**
     * Assign one patient to one of the owner's users (no-op if already assigned). When $role /
     * $canEdit are given they change the USER's role / Edit Profile, for all their patients.
     */
    public function assign(User $owner, User $user, Participant $patient, ?string $role = null, ?bool $canEdit = null): ParticipantAccess
    {
        $this->assertOwns($owner, $user);
        abort_unless((int) $patient->owner_user_id === (int) $owner->id, 404);

        $this->setRole($owner, $user, $role, $canEdit);

        $access = ParticipantAccess::query()->firstOrCreate(
            ['participant_id' => $patient->id, 'user_id' => $user->id],
            ['granted_by' => $owner->id],
        );
        $this->perms->forget();

        if ($access->wasRecentlyCreated) {
            app(AccessLogger::class)->log($patient, 'access_granted', null, 'web', $user->email);
        }

        return $access;
    }

    /** Change a user's role / Edit Profile (applies to all their patients). Null = unchanged. */
    public function setRole(User $owner, User $user, ?string $role = null, ?bool $canEdit = null): void
    {
        $this->assertOwns($owner, $user);

        $fill = [];
        if ($role !== null && $role !== $user->care_role) {
            $fill['care_role'] = self::role($role);
        }
        if ($canEdit !== null && $canEdit !== (bool) $user->can_edit) {
            $fill['can_edit'] = $canEdit;
        }
        if ($fill === []) {
            return;
        }

        $user->forceFill($fill)->save();
        $this->perms->forget();
        app(AccessLogger::class)->log(null, 'user_changed', null, 'web',
            "{$user->email}: {$user->care_role}".($user->can_edit ? ' + Edit Profile' : ''));
    }

    /** Remove this patient from the user (the user stays). */
    public function unassign(User $owner, User $user, Participant $patient): void
    {
        $this->assertOwns($owner, $user);
        abort_unless((int) $patient->owner_user_id === (int) $owner->id, 404);

        ParticipantAccess::query()->where('participant_id', $patient->id)->where('user_id', $user->id)->delete();
        \App\Models\Medixa\AlertSubscription::query()->where('participant_id', $patient->id)->where('user_id', $user->id)->delete();
        $this->perms->forget();

        app(AccessLogger::class)->log($patient, 'access_removed', null, 'web', $user->email);
    }

    // ------------------------------------------------------------------ invitations

    public function invite(User $account, string $kind, ?User $owner, ?User $inviter): Invitation
    {
        Invitation::query()->where('user_id', $account->id)->whereNull('accepted_at')->delete();

        $invitation = Invitation::query()->create([
            'kind' => $kind,
            'user_id' => $account->id,
            'owner_id' => $owner?->id,
            'email' => $account->email,
            'role' => $account->care_role,
            'can_edit' => (bool) $account->can_edit,
            'invited_by' => $inviter?->id,
        ]);

        $this->mail($invitation, $inviter);

        return $invitation;
    }

    private function mail(Invitation $invitation, ?User $inviter): void
    {
        $inviterName = $invitation->kind === Invitation::KIND_USER
            ? (string) ($invitation->owner?->name ?? $inviter?->name ?? 'Your care provider')
            : (string) ($inviter?->name ?? config('medixa.brand.name', 'Medixa'));

        Mail::to($invitation->email)->send(new InvitationMail(
            (string) $invitation->kind,
            $invitation->user,
            $inviterName,
            route('medixa.invitations.show', $invitation->token),
        ));
    }

    // ------------------------------------------------------------------ rules

    /** Why this email cannot become a user of $owner, or null. */
    public static function emailProblemForUser(string $email, User $owner): ?string
    {
        $existing = self::userByEmail(self::normaliseEmail($email));

        return match (true) {
            $existing === null => null,
            (int) $existing->id === (int) $owner->id, $existing->isCareOwner() => 'That email belongs to an owner account. An owner cannot also be a user.',
            $existing->isCareUser() && (int) $existing->owner_id === (int) $owner->id => 'That person is already one of your users.',
            $existing->isCareUser() => 'That email is already a user of another owner. A user belongs to one owner only.',
            $existing->holdsAdminRole() => 'That email belongs to an admin account and cannot be a user.',
            default => null,
        };
    }

    public static function role(string $role): string
    {
        if (! array_key_exists($role, (array) config('medixa.roles', []))) {
            throw new InvalidArgumentException('Choose a role.');
        }

        return $role;
    }

    public static function normaliseEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    public static function userByEmail(string $email): ?User
    {
        return User::query()->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))])->first();
    }

    private function assertOwns(User $owner, User $user): void
    {
        abort_unless($user->isCareUser() && (int) $user->owner_id === (int) $owner->id, 404);
    }
}
