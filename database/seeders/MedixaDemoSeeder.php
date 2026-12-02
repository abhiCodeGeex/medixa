<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * LOCAL DEMO DATA for the Medixa care app. Run:
 *   docker compose exec app php artisan db:seed --class=MedixaDemoSeeder
 *
 * Demo logins (local only), all with password "password":
 *   level4@yopmail.com  Level 4 (owner of all participants)
 *   level3@yopmail.com  Level 3 (all participants)
 *   level2@yopmail.com  Level 2 (team member of Sunrise Care Services: all participants)
 *   level1@yopmail.com  Level 1 (Alex Smith only)
 * yopmail.com inboxes are public: use these accounts with demo data only, never real participants.
 */
class MedixaDemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        $users = [];
        foreach ([
            'sarah' => ['Sarah Mitchell', 'level4@yopmail.com'],
            'fam' => ['Linda Smith', 'level1@yopmail.com'],
            'worker' => ['Tom Nguyen', 'level2@yopmail.com'],
            'nurse' => ['Priya Patel', 'level3@yopmail.com'],
        ] as $key => [$name, $email]) {
            $users[$key] = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make(self::PASSWORD),
                'user_type' => UserType::Portal,
                'admin_role' => null,
                'email_verified_at' => now(),
            ]);
        }

        // Sarah's provider organisation; Tom (support worker) is a team member, so he sees every
        // participant of the organisation at level 2 without per-participant invites.
        $organisation = Organisation::query()->firstOrCreate(
            ['name' => 'Sunrise Care Services', 'owner_user_id' => $users['sarah']->id],
        );
        OrganisationMember::query()->updateOrCreate(
            ['organisation_id' => $organisation->id, 'user_id' => $users['sarah']->id],
            ['level' => 4, 'added_by' => $users['sarah']->id],
        );
        OrganisationMember::query()->updateOrCreate(
            ['organisation_id' => $organisation->id, 'user_id' => $users['worker']->id],
            ['level' => 2, 'added_by' => $users['sarah']->id],
        );

        $people = [
            ['Alex', 'Smith', '1994-03-12', 'active', 'qr_nfc', ['fam' => 1, 'worker' => 2, 'nurse' => 3], 2],
            ['Jane', 'Brown', '1988-07-02', 'active', 'qr', ['worker' => 2, 'nurse' => 3], 26],
            ['Michael', 'Jones', '2001-11-20', 'needs_attention', 'nfc', ['worker' => 2, 'nurse' => 3], 72],
            ['Emily', 'Wilson', '1979-01-30', 'active', 'bracelet', ['nurse' => 3], 96],
        ];

        foreach ($people as [$first, $last, $dob, $status, $idType, $grants, $hoursAgo]) {
            $participant = Participant::query()->firstOrCreate(
                ['first_name' => $first, 'last_name' => $last, 'owner_user_id' => $users['sarah']->id],
                ['date_of_birth' => $dob, 'status' => $status, 'id_type' => $idType, 'id_active' => true],
            );
            $participant->forceFill([
                'last_accessed_at' => now()->subHours($hoursAgo),
                'organisation_id' => $organisation->id,
            ])->saveQuietly();

            ParticipantAccess::query()->updateOrCreate(
                ['participant_id' => $participant->id, 'user_id' => $users['sarah']->id],
                ['level' => 4],
            );
            foreach ($grants as $key => $level) {
                ParticipantAccess::query()->updateOrCreate(
                    ['participant_id' => $participant->id, 'user_id' => $users[$key]->id],
                    ['level' => $level, 'granted_by' => $users['sarah']->id],
                );
            }

            $this->fillSections($participant, $first);

            if ($participant->careNotes()->count() === 0) {
                foreach ([
                    ['general', 'Morning routine completed. In good spirits.', 'worker'],
                    ['medication', 'Morning medication given at 8:05am as charted.', 'worker'],
                    ['health', 'Blood pressure 122/78. No concerns.', 'nurse'],
                ] as [$category, $body, $author]) {
                    CareNote::query()->create([
                        'participant_id' => $participant->id,
                        'user_id' => $users[$author]->id,
                        'category' => $category,
                        'body' => $body,
                    ]);
                }
            }

            if ($participant->accessLogs()->count() === 0) {
                AccessLog::query()->create([
                    'participant_id' => $participant->id, 'user_id' => $users['nurse']->id,
                    'action' => 'scan', 'method' => 'qr', 'ip' => '127.0.0.1',
                ]);
            }
        }
    }

    private function fillSections(Participant $participant, string $first): void
    {
        $data = [
            'personal' => ['preferred_name' => $first, 'gender' => 'Prefer not to say', 'address' => '12 Example St, Sydney NSW 2000', 'phone' => '0400 000 000', 'language' => 'English', 'interpreter_needed' => false],
            'emergency' => ['contact_name' => 'Linda Smith', 'contact_relationship' => 'Mother', 'contact_phone' => '0400 111 222', 'blood_type' => 'O+', 'advance_care_directive' => false, 'notes' => 'Call mother first.'],
            'allergies' => ['allergies' => 'Penicillin', 'severity' => 'Severe', 'reaction' => 'Rash and swelling. Call 000 if breathing is affected.', 'adrenaline_autoinjector' => true],
            'medications' => ['current' => 'Sodium valproate 500mg twice daily', 'schedule' => '8am and 8pm with food', 'administered_by' => 'Support worker', 'pharmacy' => 'Local Chemist, Sydney'],
            'medical' => ['conditions' => 'Epilepsy', 'seizure_plan' => 'Time the seizure. Call 000 if longer than 5 minutes.', 'mobility' => 'Independent', 'dietary' => 'No restrictions'],
            'healthcare_contacts' => ['gp_name' => 'Dr Jane Lee', 'gp_phone' => '02 9000 0000', 'specialists' => 'Neurologist - Dr Chen', 'preferred_hospital' => 'Royal Prince Alfred', 'medicare_number' => '0000 00000 0'],
            'ndis' => ['ndis_number' => '430000000', 'plan_start' => '2026-07-01', 'plan_end' => '2027-06-30', 'plan_manager' => 'Example Plan Management', 'support_coordinator' => 'Sarah Mitchell', 'goals' => 'Build independence in daily living.'],
            'support_needs' => ['communication' => 'Speaks clearly; prefers short sentences.', 'personal_care' => 'Prompting for showering.', 'behaviour_support' => '', 'triggers' => 'Loud, crowded places.', 'calming' => 'Music and quiet space.', 'routines' => 'Walk after lunch.'],
        ];

        foreach ($data as $key => $values) {
            $section = $participant->section($key);
            if (empty($section->data)) {
                $section->update(['data' => $values]);
            }
        }
    }
}
