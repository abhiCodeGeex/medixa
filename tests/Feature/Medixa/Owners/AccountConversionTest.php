<?php

namespace Tests\Feature\Medixa\Owners;

use App\Models\Medixa\Invitation;
use App\Models\Medixa\Patient;
use App\Models\Medixa\PatientSection;
use App\Models\User;
use App\Services\Medixa\AccountConversion;
use App\Services\Medixa\LegacySectionData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Spec sections 6 / 6c: levels and teams become owners, users and per-patient roles. */
class AccountConversionTest extends TestCase
{
    use RefreshDatabase;

    private function legacyUser(string $email): User
    {
        return User::factory()->portal()->create(['email' => $email]);
    }

    private function grant(User $user, Patient $p, int $level): void
    {
        DB::table('medixa_patient_user')->insert(['patient_id' => $p->id, 'user_id' => $user->id, 'level' => $level, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_levels_and_teams_are_converted(): void
    {
        $sarah = $this->legacyUser('sarah@example.com');
        $other = $this->legacyUser('other@example.com');
        $nurse = $this->legacyUser('nurse@example.com');
        $worker = $this->legacyUser('worker@example.com');
        $fam = $this->legacyUser('fam@example.com');
        $coordinator = $this->legacyUser('coord@example.com');

        $orgId = DB::table('medixa_organisations')->insertGetId(['name' => 'Sunrise Care', 'owner_user_id' => $sarah->id, 'abn' => '123', 'phone' => '02 1111', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('medixa_organisation_members')->insert(['organisation_id' => $orgId, 'user_id' => $worker->id, 'level' => 2, 'created_at' => now(), 'updated_at' => now()]);

        $alex = Patient::factory()->create(['owner_user_id' => $sarah->id]);
        $jane = Patient::factory()->create(['owner_user_id' => $sarah->id]);
        // Created by a team coordinator: belongs to the team owner after the move.
        $zara = Patient::factory()->create(['owner_user_id' => $coordinator->id]);
        DB::table('medixa_patients')->whereIn('id', [$alex->id, $jane->id, $zara->id])->update(['organisation_id' => $orgId]);
        $bob = Patient::factory()->create(['owner_user_id' => $other->id]);
        User::query()->whereIn('id', [$sarah->id, $other->id, $coordinator->id])->update(['care_account' => null]);

        $this->grant($sarah, $alex, 4);
        $this->grant($nurse, $alex, 3);
        $this->grant($nurse, $jane, 2);
        $this->grant($fam, $alex, 1);
        $this->grant($fam, $bob, 1);  // second owner, fewer patients: dropped
        $this->grant($sarah, $bob, 2); // an owner can't be a user: dropped

        $report = app(AccountConversion::class)->run();

        $this->assertSame($sarah->id, (int) $zara->fresh()->owner_user_id);
        $this->assertSame('owner', $sarah->fresh()->care_account);
        $this->assertSame('Sunrise Care', $sarah->fresh()->business_name);
        $this->assertSame('123', $sarah->fresh()->abn);
        $this->assertSame('owner', $other->fresh()->care_account);

        $nurse->refresh();
        $this->assertSame('user', $nurse->care_account);
        $this->assertSame($sarah->id, (int) $nurse->owner_id);
        $this->assertSame('doctor', $nurse->care_role); // highest level wins
        $this->assertTrue($nurse->can_edit);
        $this->assertSame(2, DB::table('medixa_patient_user')->where('user_id', $nurse->id)->count());

        // Team member: carer, every team patient.
        $this->assertSame('carer', $worker->fresh()->care_role);
        $this->assertSame(3, DB::table('medixa_patient_user')->where('user_id', $worker->id)->count());

        $fam->refresh();
        $this->assertSame($sarah->id, (int) $fam->owner_id);
        $this->assertFalse(DB::table('medixa_patient_user')->where('user_id', $fam->id)->where('patient_id', $bob->id)->exists());
        $this->assertFalse(DB::table('medixa_patient_user')->where('user_id', $sarah->id)->exists());
        $this->assertTrue(collect($report)->contains(fn ($line) => str_contains($line, 'Dropped') && str_contains($line, 'fam@example.com')));

        // The coordinator owns nothing after the move and had no grants: an (empty) owner account.
        $this->assertNotNull($coordinator->fresh()->care_account);
    }

    public function test_pending_invitations_become_user_invitations(): void
    {
        $sarah = $this->legacyUser('sarah@example.com');
        $alex = Patient::factory()->create(['owner_user_id' => $sarah->id]);
        DB::table('medixa_invitations')->insert(['patient_id' => $alex->id, 'email' => 'new@example.com', 'level' => 3, 'token' => str_repeat('a', 48), 'expires_at' => now()->addDays(3), 'created_at' => now(), 'updated_at' => now()]);

        app(AccountConversion::class)->run();

        $user = User::query()->where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('user', $user->care_account);
        $invitation = Invitation::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('user', $invitation->kind);
        $this->assertSame('doctor', $user->care_role);
        $this->assertTrue(DB::table('medixa_patient_user')->where('user_id', $user->id)->where('patient_id', $alex->id)->exists());
        $this->get('/care/invitations/'.$invitation->token)->assertOk();
    }

    public function test_old_sections_are_moved_into_the_new_ones(): void
    {
        $patient = Patient::factory()->create();
        foreach ([
            'personal' => ['preferred_name' => 'Al', 'phone' => '0400'],
            'ndis' => ['ndis_number' => '4300', 'goals' => 'Independence'],
            'healthcare_contacts' => ['gp_name' => 'Dr Lee'],
            'emergency' => ['contact_name' => 'Linda', 'contact_phone' => '0411', 'blood_type' => 'O+', 'notes' => 'Call mum'],
            'allergies' => ['allergies' => 'Penicillin', 'severity' => 'Severe'],
            'medications' => ['current' => "Med A 5mg\nMed B", 'schedule' => 'Daily'],
            'support_needs' => ['communication' => 'Short sentences', 'triggers' => 'Noise'],
            'documents' => ['files' => [['name' => 'plan.pdf', 'path' => 'x/plan.pdf', 'size' => 10]]],
        ] as $key => $data) {
            PatientSection::query()->create(['patient_id' => $patient->id, 'section_key' => $key, 'data' => $data]);
        }

        app(LegacySectionData::class)->convert($patient->id);
        $get = fn (string $key) => PatientSection::query()->where('patient_id', $patient->id)->where('section_key', $key)->first()?->data;

        $this->assertSame('Al', $get('details')['preferred_name']);
        $this->assertSame('4300', $get('details')['ndis_number']);
        $this->assertSame('Dr Lee', $get('details')['gp_name']);
        $this->assertSame('plan.pdf', $get('details')['documents'][0]['name']);
        $this->assertSame('Linda', $get('emergency_contacts')['items'][0]['name']);
        $this->assertSame('O+', $get('high_risk')['blood_type']);
        $this->assertSame('Penicillin', $get('allergies')['items'][0]['allergen']);
        $this->assertCount(2, $get('medications')['items']);
        // Communication and Diagnosis are lists of entries: the old values become their first entry.
        $this->assertSame('Short sentences', $get('communication')['items'][0]['how_they_communicate']);
        $this->assertSame('Noise', $get('diagnosis')['items'][0]['triggers']);
        $this->assertSame('Independence', $get('legacy_ndis')['goals']); // kept
    }
}
