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

    private function logFor(int $participantId, string $action, ?int $userId = null, string $ip = '10.0.0.1'): AccessLog
    {
        return AccessLog::query()->create(['participant_id' => $participantId, 'user_id' => $userId, 'action' => $action, 'method' => 'qr', 'ip' => $ip]);
    }

    public function test_reports_only_show_managed_participants_and_export_csv(): void
    {
        $manager = $this->careUser();
        $mine = $this->participantFor($manager, ['first_name' => 'Mia', 'last_name' => 'Managed']);
        $other = $this->participantFor(null, ['first_name' => 'Ola', 'last_name' => 'Other']);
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

        // Filter for an unmanaged participant is ignored rather than leaking its rows.
        $csv = $this->actingAs($manager)->get('/care/reports/export?participant='.$other->id)->streamedContent();
        $this->assertStringNotContainsString('10.9.9.9', $csv);
    }

    public function test_non_manager_sees_no_logs(): void
    {
        $participant = $this->participantFor();
        $this->logFor($participant->id, 'scan', null, '10.5.5.5');
        $worker = $this->userWithLevel($participant, 3);

        $this->actingAs($worker)->get('/care/reports')->assertOk()->assertDontSee('10.5.5.5');
        $csv = $this->actingAs($worker)->get('/care/reports/export')->streamedContent();
        $this->assertStringNotContainsString('10.5.5.5', $csv);
    }

    public function test_settings_shows_access_and_updates_profile(): void
    {
        $user = $this->careUser(['name' => 'Old Name']);
        $participant = $this->participantFor(null, ['first_name' => 'Pat', 'last_name' => 'Person']);
        $this->grant($user, $participant, 2);
        $taken = $this->careUser(['email' => 'taken@example.com']);

        $this->actingAs($user)->get('/care/settings')->assertOk()
            ->assertSee('Pat Person')->assertSee('Support worker');

        $this->actingAs($user)->put('/care/settings/profile', ['name' => 'New Name', 'email' => 'new@example.com'])
            ->assertRedirect('/care/settings');
        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertSame('new@example.com', $user->fresh()->email);

        $this->actingAs($user)->put('/care/settings/profile', ['name' => 'X', 'email' => $taken->email])
            ->assertSessionHasErrors('email');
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
