<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\Mavira\AccessLog;
use App\Models\Mavira\CareNote;
use App\Models\Mavira\Patient;
use App\Services\Mavira\SectionEntries;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * LOCAL DEMO DATA for the Mavira Health care app (docs/owners-patients-spec.md, section 7). Run:
 *   docker compose exec app php artisan db:seed --class=MaviraDemoSeeder
 *
 * Demo logins (local only), all with password "password":
 *   level4@yopmail.com  Owner (Sarah Mitchell, Sunrise Care Services; owns the 4 demo patients)
 *   level3@yopmail.com  User - Doctor + Edit Profile, all 4 patients
 *   level2@yopmail.com  User - Carer, all 4 patients
 *   level1@yopmail.com  User - Family, Alex Smith only
 * (admin@yopmail.com, the admin, comes from Phase2Seeder.)
 * yopmail.com inboxes are public: use these accounts with demo data only, never real patients.
 */
class MaviraDemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        $owner = User::query()->updateOrCreate(['email' => 'level4@yopmail.com'], [
            'name' => 'Sarah Mitchell',
            'password' => Hash::make(self::PASSWORD),
            'user_type' => UserType::Portal,
            'admin_role' => null,
            'email_verified_at' => now(),
        ]);
        $owner->forceFill([
            'care_account' => User::CARE_OWNER, 'owner_id' => null, 'care_role' => null, 'can_edit' => false,
            'care_disabled_at' => null,
            'business_name' => $owner->business_name ?: 'Sunrise Care Services',
            'phone' => $owner->phone ?: '02 9000 1234',
        ])->save();

        $users = [];
        foreach ([
            'nurse' => ['Priya Patel', 'level3@yopmail.com', 'doctor', true],
            'worker' => ['Tom Nguyen', 'level2@yopmail.com', 'carer', false],
            'fam' => ['Linda Smith', 'level1@yopmail.com', 'family', false],
        ] as $key => [$name, $email, $role, $canEdit]) {
            $user = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make(self::PASSWORD),
                'user_type' => UserType::Portal,
                'admin_role' => null,
                'email_verified_at' => now(),
            ]);
            $user->forceFill(['care_account' => User::CARE_USER, 'owner_id' => $owner->id, 'care_role' => $role, 'can_edit' => $canEdit])->save();
            $users[$key] = $user;
        }

        $people = [
            ['Alex', 'Smith', '1994-03-12', 'active', 'qr_nfc', ['fam', 'worker', 'nurse'], 2],
            ['Jane', 'Brown', '1988-07-02', 'active', 'qr', ['worker', 'nurse'], 26],
            ['Michael', 'Jones', '2001-11-20', 'needs_attention', 'nfc', ['worker', 'nurse'], 72],
            ['Emily', 'Wilson', '1979-01-30', 'active', 'nfc', ['worker', 'nurse'], 96],
        ];

        foreach ($people as [$first, $last, $dob, $status, $idType, $assigned, $hoursAgo]) {
            $patient = Patient::query()->firstOrCreate(
                ['first_name' => $first, 'last_name' => $last, 'owner_user_id' => $owner->id],
                ['date_of_birth' => $dob, 'status' => $status, 'id_type' => $idType, 'id_active' => true],
            );
            $patient->forceFill(['last_accessed_at' => now()->subHours($hoursAgo)])->saveQuietly();
            $patient->syncUsers(array_map(fn (string $key): int => $users[$key]->id, $assigned), $owner->id);

            $this->fillSections($patient, $first);

            if ($patient->careNotes()->count() === 0) {
                foreach ([
                    ['general', 'Morning routine completed. In good spirits.', 'worker'],
                    ['medication', 'Morning medication given at 8:05am as charted.', 'worker'],
                    ['health', 'Blood pressure 122/78. No concerns.', 'nurse'],
                ] as [$category, $body, $author]) {
                    CareNote::query()->create([
                        'patient_id' => $patient->id,
                        'user_id' => $users[$author]->id,
                        'category' => $category,
                        'body' => $body,
                    ]);
                }
            }

            if ($patient->accessLogs()->count() === 0) {
                AccessLog::query()->create([
                    'patient_id' => $patient->id, 'user_id' => $users['nurse']->id,
                    'action' => 'scan', 'method' => 'qr', 'ip' => '127.0.0.1',
                ]);
            }
        }
    }

    private function fillSections(Patient $patient, string $first): void
    {
        $data = [
            'details' => ['preferred_name' => $first, 'gender' => 'Prefer not to say', 'phone' => '0400 000 000', 'address' => '12 Example St, Sydney NSW 2000', 'language' => 'English', 'interpreter_needed' => false, 'ndis_number' => '430000000', 'medicare_number' => '0000 00000 0', 'gp_name' => 'Dr Jane Lee', 'gp_phone' => '02 9000 0000', 'preferred_hospital' => 'Royal Prince Alfred'],
            'communication' => ['contact_method' => 'Phone', 'how_they_communicate' => 'Speaks clearly; prefers short sentences.', 'communication_aids' => 'Picture cards when tired.', 'best_times' => 'Mornings'],
            'medications' => ['items' => [
                ['medicine' => 'Sodium valproate', 'dose' => '500mg', 'when' => '8am and 8pm with food', 'given_by' => 'Support worker', 'notes' => 'Pharmacy: Local Chemist, Sydney'],
                ['medicine' => 'Vitamin D', 'dose' => '1000 IU', 'when' => 'Morning', 'given_by' => 'Self', 'notes' => null],
            ]],
            'emergency_contacts' => ['items' => [
                ['name' => 'Linda Smith', 'relationship' => 'Mother', 'phone' => '0400 111 222', 'other_phone' => '02 9000 1111'],
            ]],
            'allergies' => ['adrenaline_autoinjector' => true, 'items' => [
                ['allergen' => 'Penicillin', 'reaction' => 'Rash and swelling. Call 000 if breathing is affected.', 'severity' => 'Severe'],
            ]],
            'personal_care' => ['personal_care' => 'Prompting for showering.', 'mobility' => 'Independent', 'eating_drinking' => 'No restrictions', 'daily_routines' => 'Walk after lunch.', 'equipment' => null],
            'diagnosis' => ['clinical_diagnoses' => 'Epilepsy', 'behavioural_diagnoses' => null, 'behaviour_support' => null, 'triggers' => 'Loud, crowded places.', 'calming_strategies' => 'Music and quiet space.'],
            'red_alerts' => ['items' => [
                ['alert' => 'Seizure risk', 'what_to_do' => 'Time the seizure. Call 000 if longer than 5 minutes.'],
            ]],
            'high_risk' => ['blood_type' => 'O+', 'advance_care_directive' => false, 'items' => [
                ['condition' => 'Epilepsy', 'risk_plan' => 'Seizure management plan in Documents.'],
            ]],
        ];

        foreach ($data as $key => $values) {
            $section = $patient->section($key);
            if (empty($section->data)) {
                // Plain values of entry sections become an entry; entries get their id / added time.
                $section->update(['data' => SectionEntries::normalize($key, $values)]);
            }
        }
    }
}
