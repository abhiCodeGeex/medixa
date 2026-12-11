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
use App\Services\Medixa\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * LOCAL DEMO DATA for the Medixa care app. Run:
 *   docker compose exec app php artisan db:seed --class=MedixaDemoSeeder
 *
 * Demo logins (local only), all with password "password":
 *   level4@yopmail.com  Manager (owner of all participants and of Sunrise Care Services)
 *   level3@yopmail.com  Doctor with Edit Profile (all participants)
 *   level2@yopmail.com  Carer (team member of Sunrise Care Services: all participants)
 *   level1@yopmail.com  Family (Alex Smith only)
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
        // participant of the organisation as Carer without per-participant invites.
        $organisation = Organisation::query()->firstOrCreate(
            ['name' => 'Sunrise Care Services', 'owner_user_id' => $users['sarah']->id],
        );
        OrganisationMember::query()->updateOrCreate(
            ['organisation_id' => $organisation->id, 'user_id' => $users['sarah']->id],
            ['role' => Roles::MANAGER, 'can_edit' => true, 'added_by' => $users['sarah']->id],
        );
        OrganisationMember::query()->updateOrCreate(
            ['organisation_id' => $organisation->id, 'user_id' => $users['worker']->id],
            ['role' => Roles::CARER, 'can_edit' => false, 'added_by' => $users['sarah']->id],
        );

        $people = [
            // [first, last, dob, status, id type, direct grants: user => [role, Edit Profile], last accessed hours ago]
            ['Alex', 'Smith', '1994-03-12', 'active', 'qr_nfc', ['fam' => [Roles::FAMILY, false], 'worker' => [Roles::CARER, false], 'nurse' => [Roles::DOCTOR, true]], 2],
            ['Jane', 'Brown', '1988-07-02', 'active', 'qr', ['worker' => [Roles::CARER, false], 'nurse' => [Roles::DOCTOR, true]], 26],
            ['Michael', 'Jones', '2001-11-20', 'needs_attention', 'nfc', ['worker' => [Roles::CARER, false], 'nurse' => [Roles::DOCTOR, true]], 72],
            ['Emily', 'Wilson', '1979-01-30', 'active', 'nfc', ['nurse' => [Roles::DOCTOR, true]], 96],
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
                ['role' => Roles::MANAGER, 'can_edit' => true],
            );
            foreach ($grants as $key => [$role, $canEdit]) {
                ParticipantAccess::query()->updateOrCreate(
                    ['participant_id' => $participant->id, 'user_id' => $users[$key]->id],
                    ['role' => $role, 'can_edit' => $canEdit, 'granted_by' => $users['sarah']->id],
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
        $alex = $first === 'Alex';

        $data = [
            'details' => [
                'preferred_name' => $first, 'gender' => 'Prefer not to say', 'phone' => '0400 000 000',
                'address' => '12 Example St, Sydney NSW 2000', 'language' => 'English', 'interpreter_needed' => false,
                'ndis_number' => '430000000', 'plan_start' => '2026-07-01', 'plan_end' => '2027-06-30',
                'plan_manager' => 'Example Plan Management', 'support_coordinator' => 'Sarah Mitchell',
                'medicare_number' => '0000 00000 0', 'gp_name' => 'Dr Jane Lee', 'gp_phone' => '02 9000 0000',
                'preferred_hospital' => 'Royal Prince Alfred',
            ],
            'communication' => [
                'contact_method' => 'Phone', 'how_they_communicate' => 'Speaks clearly; prefers short sentences and time to answer.',
                'communication_aids' => 'Picture cards for new places.', 'best_times' => 'Weekdays 10am-4pm',
            ],
            'medications' => ['items' => $alex ? [
                ['medicine' => 'Sodium valproate', 'dose' => '500mg', 'when' => '8am and 8pm with food', 'given_by' => 'Support worker', 'notes' => 'Do not miss a dose. Pharmacy: Local Chemist, Sydney.'],
                ['medicine' => 'Melatonin', 'dose' => '2mg', 'when' => '9pm', 'given_by' => 'Family / carer', 'notes' => null],
            ] : [
                ['medicine' => 'Paracetamol', 'dose' => '500mg', 'when' => 'As needed, max 4 times a day', 'given_by' => 'Self', 'notes' => null],
            ]],
            'emergency_contacts' => ['items' => $alex ? [
                ['name' => 'Linda Smith', 'relationship' => 'Mother', 'phone' => '0400 111 222', 'other_phone' => '02 9111 2222'],
                ['name' => 'Peter Smith', 'relationship' => 'Brother', 'phone' => '0400 333 444', 'other_phone' => null],
            ] : [
                ['name' => 'Sarah Mitchell', 'relationship' => 'Support coordinator', 'phone' => '0400 555 666', 'other_phone' => null],
            ]],
            'allergies' => [
                'adrenaline_autoinjector' => $alex,
                'items' => $alex ? [
                    ['allergen' => 'Penicillin', 'reaction' => 'Rash and swelling. Call 000 if breathing is affected.', 'severity' => 'Severe'],
                ] : [],
            ],
            'personal_care' => [
                'personal_care' => 'Prompting for showering and teeth.', 'mobility' => 'Independent',
                'eating_drinking' => 'No restrictions. Cut food into small pieces.', 'daily_routines' => 'Walk after lunch; quiet time at 3pm.',
                'equipment' => 'Shower chair.',
            ],
            'diagnosis' => [
                'clinical_diagnoses' => $alex ? 'Epilepsy (tonic-clonic seizures)' : 'None recorded',
                'behavioural_diagnoses' => $alex ? 'Anxiety' : null,
                'behaviour_support' => $alex ? 'Positive behaviour support plan (2026), held by the coordinator.' : null,
                'triggers' => 'Loud, crowded places.', 'calming_strategies' => 'Music and a quiet space.',
            ],
            'red_alerts' => ['items' => $alex ? [
                ['alert' => 'Risk of self-harm – follow safety plan', 'what_to_do' => 'Stay with Alex, remove sharp objects and call Linda (mother) or 000.'],
            ] : []],
            'high_risk' => [
                'blood_type' => 'O+', 'advance_care_directive' => false,
                'items' => $alex ? [
                    ['condition' => 'Epilepsy – risk of seizures', 'risk_plan' => 'Time the seizure. Call 000 if it lasts longer than 5 minutes or another follows.'],
                ] : [],
            ],
        ];

        // Demo data: always (re)written, so the demo profiles match the current section layout.
        foreach ($data as $key => $values) {
            $participant->section($key)->update(['data' => $values]);
        }
    }
}
