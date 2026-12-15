<?php

namespace Tests\Feature\Medixa\Dashboard;

use App\Models\Medixa\AccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ReportsSettingsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function logFor(int $patientId, string $action, ?int $userId = null, string $ip = '10.0.0.1'): AccessLog
    {
        return AccessLog::query()->create(['patient_id' => $patientId, 'user_id' => $userId, 'action' => $action, 'method' => 'qr', 'ip' => $ip]);
    }

    public function test_reports_only_show_managed_patients_and_export_csv(): void
    {
        $manager = $this->careUser();
        $mine = $this->patientFor($manager, ['first_name' => 'Mia', 'last_name' => 'Managed']);
        $other = $this->patientFor(null, ['first_name' => 'Ola', 'last_name' => 'Other']);
        $this->grant($manager, $other, 2); // access but not manager

        $this->logFor($mine->id, 'scan', null, '10.1.1.1');
        $this->logFor($mine->id, 'emergency_view', null, '10.1.1.2');
        $this->logFor($mine->id, 'edit_section', $manager->id, '10.1.1.3');
        $this->logFor($other->id, 'scan', null, '10.9.9.9');

        $response = $this->actingAs($manager)->get('/care/reports')->assertOk()
            ->assertSee('10.1.1.1')->assertSee('Public scan')
            ->assertDontSee('10.9.9.9');
        $this->assertSame(['scans' => 1, 'emergency' => 1, 'edits' => 1], $response->viewData('summary'));

        $this->actingAs($manager)->get('/care/reports?action=scan')->assertOk()
            ->assertSee('10.1.1.1')->assertDontSee('10.1.1.3');

        $csv = $this->actingAs($manager)->get('/care/reports/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Mia Managed', $csv);
        $this->assertStringContainsString('10.1.1.3', $csv);
        $this->assertStringNotContainsString('10.9.9.9', $csv);

        // Filter for an unmanaged patient is ignored rather than leaking its rows.
        $csv = $this->actingAs($manager)->get('/care/reports/export?patient='.$other->id)->streamedContent();
        $this->assertStringNotContainsString('10.9.9.9', $csv);
    }

    public function test_non_manager_sees_no_logs(): void
    {
        $patient = $this->patientFor();
        $this->logFor($patient->id, 'scan', null, '10.5.5.5');
        $worker = $this->userWithLevel($patient, 3);

        $this->actingAs($worker)->get('/care/reports')->assertOk()->assertDontSee('10.5.5.5');
        $csv = $this->actingAs($worker)->get('/care/reports/export')->streamedContent();
        $this->assertStringNotContainsString('10.5.5.5', $csv);
    }

    public function test_settings_shows_access_and_updates_profile(): void
    {
        $user = $this->careUser(['name' => 'Old Name']);
        $patient = $this->patientFor(null, ['first_name' => 'Pat', 'last_name' => 'Person']);
        $this->grant($user, $patient, 2);
        $taken = $this->careUser(['email' => 'taken@example.com']);

        $this->actingAs($user)->get('/care/settings')->assertOk()
            ->assertSee('Pat Person')->assertSee('Carer');

        $this->actingAs($user)->put('/care/settings/profile', ['name' => 'New Name', 'email' => 'new@example.com'])
            ->assertRedirect('/care/settings');
        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertSame('new@example.com', $user->fresh()->email);

        $this->actingAs($user)->put('/care/settings/profile', ['name' => 'X', 'email' => $taken->email])
            ->assertSessionHasErrors('email');
    }

    public function test_account_card_shows_owners_ids_and_user_counts_and_users_their_role(): void
    {
        $owner = $this->owner();
        $alex = $this->patientFor($owner, ['first_name' => 'Alex', 'last_name' => 'Smith']);
        $jane = $this->patientFor($owner, ['first_name' => 'Jane', 'last_name' => 'Brown']);
        $carer = $this->userOf($owner, 'carer', true, [$alex]);
        $this->userOf($owner, 'doctor', false, [$alex]);

        // Owner: every patient is theirs, so no repeated "Owner" role column.
        $page = $this->actingAs($owner)->get('/care/settings')->assertOk()
            ->assertSee('Authorised users')->assertDontSee('Your role')
            ->assertSee('MX-'.str_pad((string) $alex->id, 5, '0', STR_PAD_LEFT))
            ->assertSeeInOrder(['Alex Smith', '2 users', 'Jane Brown', '0 users']);
        $this->assertSame(1, substr_count($page->getContent(), '>Owner</span>'), 'Owner shows once, in the heading');

        // User: their role and Edit Profile per patient.
        $this->actingAs($carer)->get('/care/settings')->assertOk()
            ->assertSee('Your role')->assertSee('Carer')->assertSee('Edit Profile')
            ->assertSee('Alex Smith')->assertDontSee('Jane Brown')->assertDontSee('Authorised users');
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = $this->careUser(); // factory password: "password"

        $this->actingAs($user)->put('/care/settings/password', [
            'current_password' => 'wrong-password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->actingAs($user)->put('/care/settings/password', [
            'current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put('/care/settings/password', [
            'current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertRedirect('/care/settings');
        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
    }
}
