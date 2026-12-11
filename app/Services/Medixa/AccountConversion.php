<?php

namespace App\Services\Medixa;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * One-off move from levels 1-4 + teams (organisations) to owners and users
 * (docs/owners-patients-spec.md, section 6). Used by the 2026_12_11_120000 migration.
 *
 *  - A patient in an organisation belongs to the organisation's owner (an organisation = an owner).
 *  - Every patient owner (and organisation owner) becomes an Owner account. A care account that
 *    signed up on the website and has no access anywhere becomes an owner too.
 *  - Everyone else with access becomes a user of that owner: level 4 or 3 -> Doctor + Edit Profile,
 *    level 2 -> Carer, level 1 -> Family (highest level wins; the role is on the user, for all their
 *    patients). Team members get every patient of the organisation with the same mapping.
 *  - A user with access under two owners stays with the owner they have most patients with; the
 *    other grants are dropped and listed in the report. Grants of owners on other owners' patients
 *    are dropped too (an owner cannot also be a user).
 *  - Pending (not yet accepted) invitations become user invitations of the patient's / team's owner.
 *
 * Works on plain tables (no models), so it runs the same in a migration and in tests.
 */
class AccountConversion
{
    /** @var list<string> */
    private array $report = [];

    /** @return list<string> lines describing what was done / dropped */
    public function run(): array
    {
        $this->report = [];

        DB::transaction(function (): void {
            $this->moveTeamPatientsToTeamOwner();
            $owners = $this->markOwners();
            $this->convertGrants($owners);
            $this->convertPendingInvitations($owners);
        });

        return $this->report;
    }

    public static function roleForLevel(?int $level): array
    {
        return match (true) {
            $level >= 3 => ['doctor', true],
            $level === 2 => ['carer', false],
            default => ['family', false],
        };
    }

    private function moveTeamPatientsToTeamOwner(): void
    {
        if (! Schema::hasTable('medixa_organisations') || ! Schema::hasColumn('medixa_participants', 'organisation_id')) {
            return;
        }

        $rows = DB::table('medixa_participants as p')
            ->join('medixa_organisations as o', 'o.id', '=', 'p.organisation_id')
            ->whereColumn('p.owner_user_id', '!=', 'o.owner_user_id')
            ->get(['p.id', 'o.owner_user_id']);

        foreach ($rows as $row) {
            DB::table('medixa_participants')->where('id', $row->id)->update(['owner_user_id' => $row->owner_user_id]);
        }

        if ($rows->isNotEmpty()) {
            $this->report[] = $rows->count().' team patient(s) moved to their organisation\'s owner.';
        }

        // An owner is the organisation: name / ABN / phone move onto the owner (blank fields only).
        foreach (DB::table('medixa_organisations')->orderBy('id')->get() as $org) {
            $owner = DB::table('users')->where('id', $org->owner_user_id)->first();
            if (! $owner) {
                continue;
            }
            $fill = array_filter([
                'business_name' => blank($owner->business_name ?? null) ? $org->name : null,
                'abn' => blank($owner->abn ?? null) ? ($org->abn ?? null) : null,
                'phone' => blank($owner->phone ?? null) ? ($org->phone ?? null) : null,
            ], fn ($v) => filled($v));
            if ($fill !== []) {
                DB::table('users')->where('id', $owner->id)->update($fill);
                $this->report[] = "Organisation \"{$org->name}\" details moved onto its owner {$owner->email}.";
            }
        }
    }

    /** @return array<int, true> owner user ids */
    private function markOwners(): array
    {
        $ids = DB::table('medixa_participants')->distinct()->pluck('owner_user_id');

        if (Schema::hasTable('medixa_organisations')) {
            $ids = $ids->merge(DB::table('medixa_organisations')->pluck('owner_user_id'));
        }

        // Care accounts that signed up on the website but have no access anywhere: owners (sign-up
        // creates an owner account from now on).
        $withAccess = DB::table('medixa_participant_user')->distinct()->pluck('user_id');
        if (Schema::hasTable('medixa_organisation_members')) {
            $withAccess = $withAccess->merge(DB::table('medixa_organisation_members')->pluck('user_id'));
        }
        $signedUp = DB::table('users')
            ->where('user_type', 'portal')
            ->whereNull('care_account')
            ->whereNotIn('id', $withAccess->unique()->all())
            ->when(Schema::hasTable('client_users') && Schema::hasColumn('client_users', 'auth_user_id'),
                fn ($q) => $q->whereNotExists(fn ($s) => $s->from('client_users')->whereColumn('client_users.auth_user_id', 'users.id')))
            ->pluck('id');
        $ids = $ids->merge($signedUp);

        $owners = $ids->filter()->map(fn ($id) => (int) $id)->unique()->values();
        foreach ($owners->chunk(500) as $chunk) {
            DB::table('users')->whereIn('id', $chunk->all())->update([
                'care_account' => 'owner', 'owner_id' => null, 'care_role' => null, 'can_edit' => false,
            ]);
        }

        if ($owners->isNotEmpty()) {
            $this->report[] = $owners->count().' owner account(s).';
        }

        return array_fill_keys($owners->all(), true);
    }

    /** @param array<int, true> $owners */
    private function convertGrants(array $owners): void
    {
        $patientOwner = DB::table('medixa_participants')->pluck('owner_user_id', 'id')->map(fn ($id) => (int) $id);

        /** @var Collection<int, array{user: int, owner: int, patient: int, level: int}> $grants */
        $grants = collect();
        foreach (DB::table('medixa_participant_user')->get(['participant_id', 'user_id', 'level']) as $row) {
            if (! $patientOwner->has($row->participant_id)) {
                continue;
            }
            $grants->push(['user' => (int) $row->user_id, 'owner' => $patientOwner[$row->participant_id], 'patient' => (int) $row->participant_id, 'level' => (int) $row->level]);
        }

        if (Schema::hasTable('medixa_organisation_members') && Schema::hasColumn('medixa_participants', 'organisation_id')) {
            $members = DB::table('medixa_organisation_members as m')
                ->join('medixa_organisations as o', 'o.id', '=', 'm.organisation_id')
                ->get(['m.user_id', 'm.level', 'm.organisation_id', 'o.owner_user_id']);
            foreach ($members as $member) {
                foreach (DB::table('medixa_participants')->where('organisation_id', $member->organisation_id)->pluck('id') as $pid) {
                    $grants->push(['user' => (int) $member->user_id, 'owner' => (int) $member->owner_user_id, 'patient' => (int) $pid, 'level' => (int) $member->level]);
                }
            }
        }

        $email = DB::table('users')->pluck('email', 'id');
        $kept = []; // user => [patient => true]

        foreach ($grants->groupBy('user') as $userId => $userGrants) {
            $userId = (int) $userId;

            if (isset($owners[$userId])) {
                // Owners keep their own patients (implicit); grants on other owners' patients go.
                foreach ($userGrants->where('owner', '!=', $userId)->unique('patient') as $g) {
                    $this->report[] = "Dropped: owner {$email[$userId]} had access to patient #{$g['patient']} of another owner.";
                }

                continue;
            }

            $byOwner = $userGrants->groupBy('owner')
                ->map(fn (Collection $g) => $g->pluck('patient')->unique()->count())
                ->sortKeys()->sortDesc();
            $owner = (int) $byOwner->keys()->first();

            foreach ($userGrants->where('owner', '!=', $owner)->unique('patient') as $g) {
                $this->report[] = "Dropped: {$email[$userId]} kept with owner {$email[$owner]}; access to patient #{$g['patient']} (owner {$email[$g['owner']]}) removed.";
            }

            $mine = $userGrants->where('owner', $owner);
            [$role, $canEdit] = self::roleForLevel((int) $mine->max('level'));

            DB::table('users')->where('id', $userId)->update([
                'care_account' => 'user', 'owner_id' => $owner, 'care_role' => $role, 'can_edit' => $canEdit,
            ]);

            foreach ($mine->pluck('patient')->unique() as $pid) {
                $kept[$userId][(int) $pid] = true;
            }
        }

        // Pivot = assignments of users only: rewrite it from what was kept.
        $existing = DB::table('medixa_participant_user')->get(['id', 'participant_id', 'user_id']);
        foreach ($existing as $row) {
            if (! isset($kept[(int) $row->user_id][(int) $row->participant_id])) {
                DB::table('medixa_participant_user')->where('id', $row->id)->delete();
            } else {
                unset($kept[(int) $row->user_id][(int) $row->participant_id]);
            }
        }
        $now = now();
        foreach ($kept as $userId => $patients) {
            foreach (array_keys($patients) as $pid) {
                DB::table('medixa_participant_user')->insert([
                    'participant_id' => $pid, 'user_id' => $userId, 'level' => null,
                    'granted_by' => $patientOwner[$pid] ?? null, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $users = DB::table('users')->where('care_account', 'user')->count();
        $this->report[] = $users.' user account(s) of owners.';
    }

    /** @param array<int, true> $owners */
    private function convertPendingInvitations(array $owners): void
    {
        $pending = DB::table('medixa_invitations')->whereNull('accepted_at')->whereNull('kind')->get();

        foreach ($pending as $invitation) {
            $owner = null;
            $patients = [];

            if ($invitation->participant_id) {
                $owner = DB::table('medixa_participants')->where('id', $invitation->participant_id)->value('owner_user_id');
                $patients = [(int) $invitation->participant_id];
            } elseif (($invitation->organisation_id ?? null) && Schema::hasTable('medixa_organisations')) {
                $owner = DB::table('medixa_organisations')->where('id', $invitation->organisation_id)->value('owner_user_id');
                $patients = DB::table('medixa_participants')->where('organisation_id', $invitation->organisation_id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            }

            $email = Str::lower(trim((string) $invitation->email));
            $user = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->first();

            if (! $owner || ($user && ($user->care_account !== 'user' || (int) $user->owner_id !== (int) $owner))) {
                DB::table('medixa_invitations')->where('id', $invitation->id)->delete();
                $this->report[] = "Dropped pending invitation for {$email} (account exists elsewhere or no owner).";

                continue;
            }

            [$role, $canEdit] = self::roleForLevel((int) $invitation->level);

            if ($user) {
                // Already a user of this owner: just add the patients.
                $userId = (int) $user->id;
                DB::table('medixa_invitations')->where('id', $invitation->id)->delete();
            } else {
                $userId = (int) DB::table('users')->insertGetId([
                    'name' => Str::before($email, '@'),
                    'email' => $email,
                    'password' => bcrypt(Str::random(40)),
                    'user_type' => 'portal',
                    'care_account' => 'user',
                    'owner_id' => (int) $owner,
                    'care_role' => $role,
                    'can_edit' => $canEdit,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('medixa_invitations')->where('id', $invitation->id)->update([
                    'kind' => 'user', 'user_id' => $userId, 'owner_id' => (int) $owner, 'role' => $role, 'can_edit' => $canEdit,
                    'participant_id' => null, 'organisation_id' => null,
                ]);
            }

            foreach ($patients as $pid) {
                $exists = DB::table('medixa_participant_user')->where('participant_id', $pid)->where('user_id', $userId)->exists();
                if (! $exists) {
                    DB::table('medixa_participant_user')->insert([
                        'participant_id' => $pid, 'user_id' => $userId, 'level' => null, 'granted_by' => (int) $owner,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            $this->report[] = "Pending invitation for {$email} is now a user invitation (role {$role}).";
        }
    }
}
