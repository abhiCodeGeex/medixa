<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Patient;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_default_ticks_follow_the_client_screenshot(): void
    {
        foreach (SectionPermissions::sectionKeys() as $key) {
            $this->assertSame(['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true], SectionPermissions::defaultsFor($key), $key);
        }
        $this->assertSame(['details', 'communication', 'medications', 'emergency_contacts', 'allergies', 'personal_care', 'diagnosis', 'red_alerts', 'high_risk'], SectionPermissions::sectionKeys());
    }

    public function test_roles_view_editors_edit_and_strangers_get_nothing(): void
    {
        $patient = $this->patientFor();
        $perms = app(SectionPermissions::class);

        $this->assertTrue($perms->canView($this->userWithLevel($patient, 1), $patient, 'allergies'));
        $this->assertFalse($perms->canEdit($this->userWithLevel($patient, 2), $patient, 'allergies'));
        $this->assertTrue($perms->canEdit($this->userWithLevel($patient, 3), $patient, 'allergies'));
        $this->assertFalse($perms->canView($this->owner(), $patient, 'allergies'));
        $this->assertTrue($perms->canEdit($patient->owner, $patient, 'allergies'));
        $this->assertTrue($perms->canManage($patient->owner, $patient));
        $this->assertFalse($perms->canManage($this->userWithLevel($patient, 3), $patient));
    }

    public function test_patient_override_and_hidden_section(): void
    {
        $patient = $this->patientFor();
        $family = $this->userWithLevel($patient, 1);
        $patient->section('allergies')->update(['visibility' => ['family' => false]]);

        $this->assertFalse(app(SectionPermissions::class)->canView($family, $patient->fresh(), 'allergies'));

        $patient->section('medications')->update(['visibility' => ['show' => false, 'public' => true]]);
        $fresh = $patient->fresh();
        $this->assertFalse(app(SectionPermissions::class)->canView($this->userWithLevel($fresh, 3), $fresh, 'medications'));
        $this->assertTrue(app(SectionPermissions::class)->canEdit($fresh->owner, $fresh, 'medications'));
        $this->assertNotContains('medications', app(SectionPermissions::class)->publicSections($fresh));
    }

    public function test_section_data_is_encrypted_at_rest(): void
    {
        $patient = $this->patientFor();
        $patient->section('allergies')->update(['data' => ['items' => [['allergen' => 'Penicillin']]]]);

        $raw = \DB::table('medixa_patient_sections')->where('patient_id', $patient->id)->value('data');
        $this->assertStringNotContainsString('Penicillin', (string) $raw);
        $this->assertSame('Penicillin', $patient->section('allergies')->data['items'][0]['allergen']);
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
        $this->assertTrue(Patient::query()->count() === 0);
        \Illuminate\Support\Facades\Route::middleware(['web', 'auth'])->get('/care/__probe', fn () => 'ok');
        $this->get('/care/__probe')->assertRedirect('/care/login');
    }
}
