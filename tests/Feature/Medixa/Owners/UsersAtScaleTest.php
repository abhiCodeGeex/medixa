<?php

namespace Tests\Feature\Medixa\Owners;

use App\Models\Medixa\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Users page and user form with many patients and users: filters, pages, patient picker. */
class UsersAtScaleTest extends TestCase
{
    use MedixaTestHelpers;
    use RefreshDatabase;

    public function test_user_form_lists_only_the_selected_patients_not_all_of_them(): void
    {
        $owner = $this->owner();
        $a = $this->patientFor($owner, ['first_name' => 'Ava', 'last_name' => 'Assigned']);
        $b = $this->patientFor($owner, ['first_name' => 'Ben', 'last_name' => 'Other']);
        $user = $this->userOf($owner, 'carer', false, [$a]);

        $this->actingAs($owner)->get("/care/users/{$user->id}/edit")->assertOk()
            ->assertSee('Ava Assigned')
            ->assertDontSee('Ben Other')
            ->assertSee('name="patient_ids" value="'.$a->id.'"', false)
            ->assertSee('1 of 2 selected');

        // From a patient's Access panel: ?patients[]=id preselects that patient.
        $this->actingAs($owner)->get('/care/users/create?patients[]='.$b->id)->assertOk()
            ->assertSee('Ben Other')->assertDontSee('Ava Assigned');
    }

    public function test_patient_options_search_pages_and_select_all(): void
    {
        $owner = $this->owner();
        foreach (range(1, 30) as $i) {
            $this->patientFor($owner, ['first_name' => 'Pat'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'last_name' => 'Smith']);
        }
        $jane = $this->patientFor($owner, ['first_name' => 'Jane', 'last_name' => 'Brown']);
        $this->patientFor($this->owner(), ['first_name' => 'Jane', 'last_name' => 'Elsewhere']);

        $first = $this->actingAs($owner)->getJson('/care/users/patient-options')->assertOk();
        $first->assertJsonCount(25, 'data')->assertJsonPath('total', 31)->assertJsonPath('next_page', 2);

        $this->actingAs($owner)->getJson('/care/users/patient-options?page=2')
            ->assertJsonCount(6, 'data')->assertJsonPath('next_page', null);

        $this->actingAs($owner)->getJson('/care/users/patient-options?q=jane%20br')
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $jane->id)->assertJsonPath('data.0.name', 'Jane Brown');

        $all = $this->actingAs($owner)->getJson('/care/users/patient-options?all=1&q=smith')->assertOk();
        $this->assertCount(30, $all->json('data'));
    }

    public function test_patient_options_and_users_page_are_owner_only(): void
    {
        $owner = $this->owner();
        $user = $this->userOf($owner);

        $this->actingAs($user)->getJson('/care/users/patient-options')->assertForbidden();
        $this->actingAs($user)->get('/care/users')->assertForbidden();
    }

    public function test_patient_ids_field_assigns_many_patients_and_ignores_other_owners(): void
    {
        Mail::fake();
        $owner = $this->owner();
        $mine = collect(range(1, 40))->map(fn () => $this->patientFor($owner));
        $theirs = $this->patientFor($this->owner());
        $ids = $mine->pluck('id')->push($theirs->id)->push($mine[0]->id)->implode(',');

        $this->actingAs($owner)->post('/care/users', [
            'name' => 'Many', 'email' => 'many@example.com', 'role' => 'carer', 'patient_ids' => $ids,
        ])->assertRedirect('/care/users');

        $user = User::query()->where('email', 'many@example.com')->firstOrFail();
        $this->assertEqualsCanonicalizing($mine->pluck('id')->all(), $user->assignedPatients()->pluck('medixa_patients.id')->all());

        // Saving with an empty selection removes every patient.
        $this->actingAs($owner)->put("/care/users/{$user->id}", ['role' => 'carer', 'patient_ids' => ''])->assertRedirect('/care/users');
        $this->assertSame(0, $user->assignedPatients()->count());

        $this->actingAs($owner)->put("/care/users/{$user->id}", ['role' => 'carer', 'patient_ids' => '1;drop'])
            ->assertSessionHasErrors('patient_ids');
    }

    public function test_users_page_filters_and_pages(): void
    {
        $owner = $this->owner();
        $alex = $this->patientFor($owner, ['first_name' => 'Alex', 'last_name' => 'Smith']);
        $many = collect(range(1, 5))->map(fn () => $this->patientFor($owner));

        $linda = $this->userOf($owner, 'family', false, [$alex], ['name' => 'Linda Family', 'email' => 'linda@example.com']);
        $priya = $this->userOf($owner, 'doctor', true, $many->all(), ['name' => 'Priya Doctor', 'email' => 'priya@example.com']);
        $tom = $this->userOf($owner, 'carer', false, [], ['name' => 'Tom Carer', 'email' => 'tom@example.com']);
        Invitation::query()->create([
            'user_id' => $tom->id, 'owner_id' => $owner->id, 'email' => $tom->email, 'kind' => 'user',
            'token' => str_repeat('t', 64), 'expires_at' => now()->addDays(14),
        ]);
        $this->userOf($this->owner(), 'family', false, [], ['name' => 'Not Mine']);

        $this->actingAs($owner)->get('/care/users')->assertOk()
            ->assertSee('Linda Family')->assertSee('Priya Doctor')->assertSee('Tom Carer')->assertDontSee('Not Mine')
            ->assertSee('+ 2 more'); // 5 patients: 3 names + "2 more"

        $this->actingAs($owner)->get('/care/users?q=priya')->assertOk()
            ->assertSee('Priya Doctor')->assertDontSee('Linda Family')->assertSee('1 of 3 users match');
        $this->actingAs($owner)->get('/care/users?role=family')->assertSee('Linda Family')->assertDontSee('Priya Doctor');
        $this->actingAs($owner)->get('/care/users?edit=yes')->assertSee('Priya Doctor')->assertDontSee('Linda Family');
        $this->actingAs($owner)->get('/care/users?status=pending')->assertSee('Tom Carer')->assertDontSee('Linda Family');
        $this->actingAs($owner)->get('/care/users?status=active')->assertDontSee('Tom Carer')->assertSee('Linda Family');
        $this->actingAs($owner)->get('/care/users?patient=alex%20sm')->assertSee('Linda Family')->assertDontSee('Priya Doctor');
        $this->actingAs($owner)->get('/care/users?q=nobody')->assertSee('No users match these filters.');

        foreach (range(1, 26) as $i) {
            $this->userOf($owner, 'carer', false, [], ['name' => 'Zed '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }
        $this->actingAs($owner)->get('/care/users')->assertSee('Showing 1–25')->assertDontSee('Zed 26');
        $this->actingAs($owner)->get('/care/users?page=2')->assertSee('Zed 26');
    }
}
