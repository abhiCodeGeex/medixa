<?php

namespace Tests\Feature\Medixa\Owners;

use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantSection;
use App\Models\User;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** docs/owners-patients-spec.md: owners, users, roles, section ticks, invites. */
class OwnersUsersPatientsTest extends TestCase
{
    use MedixaTestHelpers;
    use RefreshDatabase;

    public function test_sign_up_creates_an_owner_account(): void
    {
        $this->get('/care/register')->assertOk()->assertSee('Create an owner account');

        $this->post('/care/register', [
            'name' => 'Olivia Owner', 'email' => 'olivia@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect();

        $user = User::query()->where('email', 'olivia@example.com')->firstOrFail();
        $this->assertTrue($user->isCareOwner());
    }

    public function test_owner_menu_and_user_menu(): void
    {
        config(['medixa.features.orders' => true]); // Orders is hidden while the flag is off
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $user = $this->userOf($owner, 'family', false, [$patient]);

        $this->actingAs($owner)->get('/care')->assertOk()
            ->assertSee('href="'.route('medixa.users.index').'"', false)
            ->assertSee('href="'.route('medixa.orders.index').'"', false)
            ->assertSee('href="'.route('medixa.reports.index').'"', false);

        $this->actingAs($user)->get('/care')->assertOk()
            ->assertDontSee('href="'.route('medixa.users.index').'"', false)
            ->assertDontSee('href="'.route('medixa.orders.index').'"', false)
            ->assertSee('href="'.route('medixa.care-notes.index').'"', false);
    }

    public function test_owner_creates_a_user_who_accepts_the_invitation(): void
    {
        Mail::fake();
        $owner = $this->owner(['name' => 'Sarah Owner']);
        $a = $this->participantFor($owner);
        $b = $this->participantFor($owner);

        $this->actingAs($owner)->get('/care/users/create')->assertOk()->assertSee($a->full_name);

        $this->actingAs($owner)->post('/care/users', [
            'name' => 'Dr Dee', 'email' => 'Dee@Example.com', 'role' => 'doctor', 'can_edit' => '1',
            'patients' => [$a->id, $b->id],
        ])->assertRedirect('/care/users');

        $user = User::query()->where('email', 'dee@example.com')->firstOrFail();
        $this->assertTrue($user->isCareUser());
        $this->assertSame($owner->id, (int) $user->owner_id);
        $this->assertSame('doctor', $user->care_role);
        $this->assertTrue($user->can_edit);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $user->assignedPatients()->pluck('medixa_participants.id')->all());

        $invitation = Invitation::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('user', $invitation->kind);
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $m) => $m->hasTo('dee@example.com'));

        // Users page: pending, with the patient count.
        $this->actingAs($owner)->get('/care/users')->assertOk()->assertSee('Dr Dee')->assertSee('Pending')->assertSee('Doctor');

        // Resend gives a new link.
        $old = $invitation->token;
        $this->actingAs($owner)->post("/care/users/{$user->id}/resend")->assertRedirect();
        $this->assertNotSame($old, $invitation->fresh()->token);

        // Accept: set name and password, then see the assigned patients.
        auth()->logout();
        $token = $invitation->fresh()->token;
        $this->get("/care/invitations/{$token}")->assertOk()->assertSee('Set password');
        $this->post("/care/invitations/{$token}/accept", [
            'name' => 'Dr Dee Smith', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('medixa.participants.index'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame('Dr Dee Smith', $user->fresh()->name);
        $this->get('/care/patients')->assertOk()->assertSee($a->full_name)->assertSee($b->full_name);
        $this->actingAs($owner)->get('/care/users')->assertSee('Active');
    }

    public function test_owner_edits_and_removes_a_user(): void
    {
        $owner = $this->owner();
        $a = $this->participantFor($owner);
        $b = $this->participantFor($owner);
        $user = $this->userOf($owner, 'carer', false, [$a]);

        $this->actingAs($owner)->get("/care/users/{$user->id}/edit")->assertOk();
        $this->actingAs($owner)->put("/care/users/{$user->id}", ['role' => 'family', 'can_edit' => '1', 'patients' => [$b->id]])
            ->assertRedirect('/care/users');

        $user->refresh();
        $this->assertSame('family', $user->care_role);
        $this->assertTrue($user->can_edit);
        $this->assertSame([$b->id], $user->assignedPatients()->pluck('medixa_participants.id')->all());

        // Another owner can't touch this user.
        $this->actingAs($this->owner())->get("/care/users/{$user->id}/edit")->assertNotFound();

        $this->actingAs($owner)->delete("/care/users/{$user->id}")->assertRedirect('/care/users');
        $user->refresh();
        $this->assertNull($user->care_account);
        $this->assertSame(0, $user->assignedPatients()->count());
        $this->actingAs($user)->get("/care/patients/{$b->id}")->assertForbidden();
    }

    public function test_users_cannot_open_the_users_page_or_create_patients(): void
    {
        $owner = $this->owner();
        $user = $this->userOf($owner, 'doctor', true);

        $this->actingAs($user)->get('/care/users')->assertForbidden();
        $this->actingAs($user)->get('/care/patients/create')->assertForbidden();
        $this->actingAs($user)->post('/care/patients', ['first_name' => 'X', 'last_name' => 'Y', 'status' => 'active', 'id_type' => 'qr'])->assertForbidden();
    }

    public function test_one_owner_only_rule(): void
    {
        Mail::fake();
        $owner = $this->owner();
        $other = $this->owner(['email' => 'other-owner@example.com']);
        $this->userOf($other, 'carer', false, [], ['email' => 'taken@example.com']);

        $this->actingAs($owner)->post('/care/users', ['name' => 'X', 'email' => 'taken@example.com', 'role' => 'carer'])
            ->assertSessionHasErrors('email');
        $this->actingAs($owner)->post('/care/users', ['name' => 'X', 'email' => 'other-owner@example.com', 'role' => 'carer'])
            ->assertSessionHasErrors('email');
        $this->actingAs($owner)->post('/care/users', ['name' => 'X', 'email' => $owner->email, 'role' => 'carer'])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, $owner->careUsers()->count());
    }

    public function test_owner_creates_a_patient_with_several_users_and_edits_them(): void
    {
        $owner = $this->owner();
        $u1 = $this->userOf($owner, 'family');
        $u2 = $this->userOf($owner, 'doctor', true);
        $stranger = $this->userOf($this->owner(), 'carer');

        $this->actingAs($owner)->get('/care/patients/create')->assertOk()->assertSee($u1->name)->assertSee($u1->email)->assertDontSee($stranger->email);

        $this->actingAs($owner)->post('/care/patients', [
            'first_name' => 'Pat', 'last_name' => 'Ient', 'status' => 'active', 'id_type' => 'qr',
            'users' => [$u1->id, $u2->id, $stranger->id],
        ])->assertRedirect();

        $patient = Participant::query()->where('first_name', 'Pat')->firstOrFail();
        $this->assertSame($owner->id, (int) $patient->owner_user_id);
        $this->assertEqualsCanonicalizing([$u1->id, $u2->id], $patient->users()->pluck('users.id')->all());

        $this->actingAs($u1)->get("/care/patients/{$patient->id}")->assertOk();
        $this->actingAs($stranger)->get("/care/patients/{$patient->id}")->assertForbidden();

        $this->actingAs($owner)->put("/care/patients/{$patient->id}", [
            'first_name' => 'Pat', 'last_name' => 'Ient', 'status' => 'active', 'id_type' => 'qr', 'users' => [$u2->id],
        ])->assertRedirect();
        $this->assertSame([$u2->id], $patient->users()->pluck('users.id')->all());
        $this->actingAs($u1)->get("/care/patients/{$patient->id}")->assertForbidden();

        // Users cannot edit patient details.
        $this->actingAs($u2)->get("/care/patients/{$patient->id}/edit")->assertForbidden();
    }

    public function test_each_role_sees_only_the_sections_ticked_for_it(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $family = $this->userOf($owner, 'family', false, [$patient]);
        $carer = $this->userOf($owner, 'carer', false, [$patient]);
        $doctor = $this->userOf($owner, 'doctor', false, [$patient]);

        // Diagnosis: doctors only. Red Alerts: carers only.
        $this->actingAs($owner)->put("/care/patients/{$patient->id}/settings", [
            'rows' => ['diagnosis' => 1, 'red_alerts' => 1],
            'ticks' => [
                'diagnosis' => ['show' => 1, 'doctor' => 1],
                'red_alerts' => ['show' => 1, 'carer' => 1],
            ],
        ])->assertRedirect();

        $perms = app(SectionPermissions::class);
        $this->assertFalse($perms->canView($family, $patient, 'diagnosis'));
        $this->assertFalse($perms->canView($carer, $patient, 'diagnosis'));
        $this->assertTrue($perms->canView($doctor, $patient, 'diagnosis'));
        $this->assertTrue($perms->canView($carer, $patient, 'red_alerts'));
        $this->assertFalse($perms->canView($doctor, $patient, 'red_alerts'));
        $this->assertTrue($perms->canView($family, $patient, 'medications'));

        $this->actingAs($family)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee('Medications')->assertDontSee('Clinical and behavioural diagnoses')->assertDontSee('Critical alerts and safety information');
        $this->actingAs($doctor)->get("/care/patients/{$patient->id}")->assertOk()->assertSee('Clinical and behavioural diagnoses');

        // The owner's settings page shows the grid.
        $this->actingAs($owner)->get("/care/patients/{$patient->id}/settings")->assertOk()
            ->assertSee('Public')->assertSee('Family')->assertSee('Carer')->assertSee('Doctor')->assertSee('Custom for this patient');
        $this->actingAs($doctor)->get("/care/patients/{$patient->id}/settings")->assertForbidden();
    }

    public function test_show_off_hides_a_section_from_users_but_not_the_owner(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $doctor = $this->userOf($owner, 'doctor', true, [$patient]);

        $this->actingAs($owner)->post("/care/patients/{$patient->id}/sections/allergies/toggle")->assertRedirect();

        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()->assertSee('Known allergies and reactions')->assertSee('Hidden');
        $this->actingAs($doctor)->get("/care/patients/{$patient->id}")->assertOk()->assertDontSee('Known allergies and reactions');
        $this->actingAs($doctor)->get("/care/patients/{$patient->id}/sections/allergies")->assertForbidden();
    }

    public function test_edit_profile_lets_a_user_edit_the_sections_they_see(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $editor = $this->userOf($owner, 'carer', true, [$patient]);
        $viewer = $this->userOf($owner, 'carer', false, [$patient]);

        $this->actingAs($viewer)->get("/care/patients/{$patient->id}/sections/communication")->assertForbidden();
        $this->actingAs($viewer)->put("/care/patients/{$patient->id}/sections/communication", ['best_times' => 'Never'])->assertForbidden();

        $this->actingAs($editor)->get("/care/patients/{$patient->id}/sections/communication")->assertOk();
        $this->actingAs($editor)->put("/care/patients/{$patient->id}/sections/communication", ['best_times' => 'Mornings', 'contact_method' => 'SMS'])
            ->assertRedirect("/care/patients/{$patient->id}");
        $this->assertSame('Mornings', $patient->section('communication')->data['best_times']);

        // Not for sections their role can't see.
        $this->actingAs($owner)->put("/care/patients/{$patient->id}/settings", ['rows' => ['diagnosis' => 1], 'ticks' => ['diagnosis' => ['show' => 1, 'doctor' => 1]]]);
        $this->actingAs($editor)->get("/care/patients/{$patient->id}/sections/diagnosis")->assertForbidden();
    }

    public function test_list_sections_store_and_show_items(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);

        $this->actingAs($owner)->get("/care/patients/{$patient->id}/sections/medications")->assertOk()->assertSee('Add medication');

        $this->actingAs($owner)->put("/care/patients/{$patient->id}/sections/medications", [
            'items' => [
                ['medicine' => 'Paracetamol', 'dose' => '500mg', 'when' => 'As needed', 'given_by' => 'Self', 'notes' => ''],
                ['medicine' => '', 'dose' => '', 'when' => '', 'given_by' => '', 'notes' => ''], // empty row dropped
                ['medicine' => 'Insulin', 'dose' => '10 units', 'when' => 'Breakfast', 'given_by' => 'Nurse', 'notes' => 'Check sugar'],
            ],
        ])->assertRedirect();

        $items = $patient->section('medications')->data['items'];
        $this->assertCount(2, $items);
        $this->assertSame('Insulin', $items[1]['medicine']);

        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee('Medications')->assertSee('(2)', false)->assertSee('Paracetamol')->assertSee('Check sugar');

        // A row needs its required field.
        $this->actingAs($owner)->put("/care/patients/{$patient->id}/sections/medications", [
            'items' => [['medicine' => '', 'dose' => '5mg']],
        ])->assertSessionHasErrors();
    }

    public function test_public_tick_shows_a_section_on_the_scan_page(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $patient->section('allergies')->update(['data' => ['items' => [['allergen' => 'Peanuts', 'severity' => 'Severe']]]]);
        $patient->section('medications')->update(['data' => ['items' => [['medicine' => 'SecretMed']]]]);

        $this->get('/m/'.$patient->scan_token)->assertOk()->assertDontSee('Peanuts');

        $this->actingAs($owner)->put("/care/patients/{$patient->id}/settings", [
            'rows' => ['allergies' => 1], 'ticks' => ['allergies' => ['show' => 1, 'public' => 1, 'family' => 1, 'carer' => 1, 'doctor' => 1]],
        ]);
        auth()->logout();

        $this->get('/m/'.$patient->scan_token)->assertOk()->assertSee('Peanuts')->assertDontSee('SecretMed');

        // Public but hidden (Show off): not on the scan page.
        $section = $patient->section('allergies');
        $section->update(['visibility' => ['show' => false, 'public' => true]]);
        $this->get('/m/'.$patient->scan_token)->assertOk()->assertDontSee('Peanuts');
    }

    public function test_care_notes_rules(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $family = $this->userOf($owner, 'family', false, [$patient]);
        $carer = $this->userOf($owner, 'carer', false, [$patient]);

        $this->actingAs($family)->post("/care/patients/{$patient->id}/notes", ['category' => 'general', 'body' => 'Family note'])->assertRedirect();
        $note = $patient->careNotes()->firstOrFail();

        $this->actingAs($carer)->get("/care/patients/{$patient->id}/notes")->assertOk()->assertSee('Family note');
        $this->actingAs($carer)->get("/care/patients/{$patient->id}/notes/{$note->id}/edit")->assertForbidden();
        $this->actingAs($family)->get("/care/patients/{$patient->id}/notes/{$note->id}/edit")->assertOk();
        $this->actingAs($owner)->delete("/care/patients/{$patient->id}/notes/{$note->id}")->assertRedirect();
        $this->assertSame(0, $patient->careNotes()->count());
    }

    public function test_old_participant_urls_redirect_permanently(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);

        $this->actingAs($owner)->get('/care/participants')->assertStatus(301)->assertRedirect('/care/patients');
        $this->actingAs($owner)->get("/care/participants/{$patient->id}?via=qr")->assertStatus(301)->assertRedirect("/care/patients/{$patient->id}?via=qr");
        $this->actingAs($owner)->get("/care/participants/{$patient->id}/settings")->assertStatus(301)->assertRedirect("/care/patients/{$patient->id}/settings");
        $this->actingAs($owner)->get('/care/team')->assertStatus(301)->assertRedirect('/care/users');
        $this->assertStringEndsWith("/care/patients/{$patient->id}", route('medixa.participants.show', $patient));
    }

    public function test_two_factor_is_required_for_owners_and_editing_users(): void
    {
        config(['medixa.two_factor_required_for' => ['owner', 'edit']]);
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $editor = $this->userOf($owner, 'doctor', true, [$patient]);
        $viewer = $this->userOf($owner, 'doctor', false, [$patient]);

        $this->actingAs($owner)->get('/care')->assertRedirect(route('medixa.settings.two-factor'));
        $this->actingAs($editor)->get('/care')->assertRedirect(route('medixa.settings.two-factor'));
        $this->actingAs($viewer)->get('/care')->assertOk();
    }

    public function test_disabled_owner_and_their_users_are_logged_out(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $user = $this->userOf($owner, 'carer', false, [$patient]);
        $owner->forceFill(['care_disabled_at' => now()])->save();

        $this->actingAs($user)->get('/care')->assertRedirect(route('medixa.login'));
        $this->actingAs($owner->fresh())->get('/care')->assertRedirect(route('medixa.login'));
    }

    public function test_owner_sees_hidden_section_and_users_card_on_patient_page(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $user = $this->userOf($owner, 'carer', false, [$patient], ['name' => 'Casey Carer']);
        ParticipantSection::query()->create(['participant_id' => $patient->id, 'section_key' => 'details', 'visibility' => ['show' => false]]);

        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee('Casey Carer')->assertSee('Core patient information')->assertSee('Hidden');
        $this->actingAs($user)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertDontSee('Core patient information')->assertDontSee('Your role')->assertSee('Casey Carer');
    }
}
