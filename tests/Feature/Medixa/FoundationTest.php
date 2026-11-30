<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Participant;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_default_matrix_follows_the_allergies_example(): void
    {
        $this->assertSame([1 => ['view'], 2 => ['view'], 3 => ['view', 'create', 'edit'], 4 => ['view', 'create', 'edit', 'delete']], SectionPermissions::defaultsFor('allergies'));
    }

    public function test_levels_get_view_or_edit_and_strangers_get_nothing(): void
    {
        $participant = $this->participantFor();
        $perms = app(SectionPermissions::class);

        $this->assertTrue($perms->canView($this->userWithLevel($participant, 1), $participant, 'allergies'));
        $this->assertFalse($perms->canEdit($this->userWithLevel($participant, 2), $participant, 'allergies'));
        $this->assertTrue($perms->canEdit($this->userWithLevel($participant, 3), $participant, 'allergies'));
        $this->assertSame([], $perms->actionsFor($this->careUser(), $participant, 'allergies'));
        $this->assertFalse($perms->canDelete($this->userWithLevel($participant, 3), $participant, 'allergies'));
        $this->assertTrue($perms->canDelete($participant->owner, $participant, 'allergies'));
        $this->assertTrue($perms->canManage($participant->owner, $participant));
    }

    public function test_participant_override_and_hidden_section(): void
    {
        $participant = $this->participantFor();
        $family = $this->userWithLevel($participant, 1);
        $participant->section('allergies')->update(['permissions' => [1 => 'none']]);

        $this->assertSame([], app(SectionPermissions::class)->actionsFor($family, $participant->fresh(), 'allergies'));

        $participant->section('medications')->update(['is_visible' => false]);
        $fresh = $participant->fresh();
        $this->assertSame([], app(SectionPermissions::class)->actionsFor($this->userWithLevel($fresh, 3), $fresh, 'medications'));
        $this->assertSame(['view', 'create', 'edit', 'delete'], app(SectionPermissions::class)->actionsFor($fresh->owner, $fresh, 'medications'));
        $this->assertNotContains('medications', app(SectionPermissions::class)->emergencySections($fresh));
    }

    public function test_section_data_is_encrypted_at_rest(): void
    {
        $participant = $this->participantFor();
        $participant->section('allergies')->update(['data' => ['allergies' => 'Penicillin']]);

        $raw = \DB::table('medixa_participant_sections')->where('participant_id', $participant->id)->value('data');
        $this->assertStringNotContainsString('Penicillin', (string) $raw);
        $this->assertSame('Penicillin', $participant->section('allergies')->data['allergies']);
    }

    public function test_care_login_and_register(): void
    {
        $this->get('/care/login')->assertOk()->assertSee('Log in');

        $this->post('/care/register', [
            'name' => 'Sam Carer', 'email' => 'sam@example.test',
            'password' => 'secret123A', 'password_confirmation' => 'secret123A',
        ])->assertRedirect();
        $this->assertAuthenticated();

        $this->post('/care/logout')->assertRedirect();
        $this->assertGuest();

        $this->post('/care/login', ['email' => 'sam@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/care/login', ['email' => 'sam@example.test', 'password' => 'secret123A'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_guests_are_sent_to_the_care_login(): void
    {
        $this->assertTrue(Participant::query()->count() === 0);
        \Illuminate\Support\Facades\Route::middleware(['web', 'auth'])->get('/care/__probe', fn () => 'ok');
        $this->get('/care/__probe')->assertRedirect('/care/login');
    }
}
