<?php

namespace Tests\Feature\Medixa\Owners;

use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** docs/owners-patients-spec.md 6c: the Access & Permissions panel (role and Edit Profile are on the user). */
class PerPatientAccessTest extends TestCase
{
    use MedixaTestHelpers;
    use RefreshDatabase;

    public function test_changing_role_in_the_panel_changes_it_for_every_patient(): void
    {
        $owner = $this->owner();
        $a = $this->participantFor($owner);
        $b = $this->participantFor($owner);
        $user = $this->userOf($owner, 'carer', false, [$a, $b]);
        foreach ([$a, $b] as $p) {
            $p->section('diagnosis')->update(['visibility' => ['family' => false, 'carer' => false]]);
        }

        $perms = app(SectionPermissions::class);
        $this->assertFalse($perms->canView($user, $a, 'diagnosis'));

        $this->actingAs($owner)->get("/care/patients/{$a->id}")->assertOk()
            ->assertSee('Role and Edit Profile apply to all of this user')->assertSee($user->email);

        $this->actingAs($owner)->put("/care/patients/{$a->id}/access/{$user->id}", ['role' => 'doctor', 'can_edit' => '1'])->assertRedirect();

        $user->refresh();
        $this->assertSame('doctor', $user->care_role);
        $this->assertTrue($user->can_edit);
        $perms->forget();
        foreach ([$a, $b] as $p) {
            $this->assertSame('doctor', $perms->roleFor($user, $p->fresh()));
            $this->assertTrue($perms->canView($user, $p->fresh(), 'diagnosis'));
            $this->assertTrue($perms->canEdit($user, $p->fresh(), 'medications'));
        }
        $this->actingAs($user)->put("/care/patients/{$b->id}/sections/communication", ['best_times' => 'Noon'])->assertRedirect();
    }

    public function test_panel_adds_and_removes_a_user(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $other = $this->participantFor($owner);
        $user = $this->userOf($owner, 'family', false, [$other], ['name' => 'Fran Family', 'email' => 'fran@example.com']);

        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee('Access &amp; Permissions', false)->assertSee('+ Add Authorised User')->assertSee('Fran Family');

        $this->actingAs($owner)->post("/care/patients/{$patient->id}/access", ['user_id' => $user->id, 'role' => 'family'])->assertRedirect();
        $this->assertTrue(ParticipantAccess::query()->where('participant_id', $patient->id)->where('user_id', $user->id)->exists());
        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertSee('fran@example.com');

        // Users can't use the panel.
        $this->actingAs($user)->put("/care/patients/{$patient->id}/access/{$user->id}", ['role' => 'doctor', 'can_edit' => '1'])->assertForbidden();

        // Remove from this patient only: the user and their other patient stay.
        $this->actingAs($owner)->delete("/care/patients/{$patient->id}/access/{$user->id}")->assertRedirect();
        $this->assertFalse(ParticipantAccess::query()->where('participant_id', $patient->id)->exists());
        $this->assertTrue(ParticipantAccess::query()->where('participant_id', $other->id)->where('user_id', $user->id)->exists());
        $this->assertTrue($user->fresh()->isCareUser());

        // Another owner's user can't be added.
        $stranger = $this->userOf($this->owner(), 'carer');
        $this->actingAs($owner)->post("/care/patients/{$patient->id}/access", ['user_id' => $stranger->id, 'role' => 'carer'])->assertNotFound();
    }

    public function test_panel_invites_a_new_user_to_this_patient(): void
    {
        Mail::fake();
        $owner = $this->owner();
        $patient = $this->participantFor($owner);

        $this->actingAs($owner)->post("/care/patients/{$patient->id}/access", [
            'name' => 'Nina Nurse', 'email' => 'nina@example.com', 'role' => 'doctor', 'can_edit' => '1',
        ])->assertRedirect();

        $user = User::query()->where('email', 'nina@example.com')->firstOrFail();
        $this->assertTrue($user->isCareUser());
        $this->assertSame($owner->id, (int) $user->owner_id);
        $this->assertSame('doctor', $user->care_role);
        $this->assertTrue($user->can_edit);
        $this->assertTrue(ParticipantAccess::query()->where('participant_id', $patient->id)->where('user_id', $user->id)->exists());
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $m) => $m->hasTo('nina@example.com'));

        // The one-owner rule applies here too.
        $this->actingAs($owner)->post("/care/patients/{$patient->id}/access", [
            'name' => 'X', 'email' => $owner->email, 'role' => 'carer',
        ])->assertSessionHasErrors('email');
    }

    public function test_users_page_lists_role_edit_profile_and_patients(): void
    {
        $owner = $this->owner();
        $a = $this->participantFor($owner, ['first_name' => 'Alpha']);
        $this->userOf($owner, 'doctor', true, [$a], ['name' => 'Dana Doctor']);

        $this->actingAs($owner)->get('/care/users')->assertOk()
            ->assertSee('Dana Doctor')->assertSee('Doctor')->assertSee('Alpha')->assertSee('Edit Profile');
    }
}
