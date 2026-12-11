<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Resources\Medixa\Owners\Pages\CreateOwner;
use App\Filament\Resources\Medixa\Owners\Pages\EditOwner;
use App\Filament\Resources\Medixa\Owners\Pages\ListOwners;
use App\Filament\Resources\Medixa\Owners\Pages\ViewOwner;
use App\Filament\Resources\Medixa\Owners\RelationManagers\PatientsRelationManager;
use App\Filament\Resources\Medixa\Owners\RelationManagers\UsersRelationManager;
use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\SectionPermissions;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Admin > Medixa > Owners: owners, their users and their patients (docs/owners-patients-spec.md, 6b). */
class MedixaOwnersAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    private function usersManager(User $owner)
    {
        return Livewire::test(UsersRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => ViewOwner::class]);
    }

    public function test_admin_creates_an_owner_and_the_owner_is_emailed(): void
    {
        Mail::fake();
        $this->actingAs($this->admin());

        Livewire::test(CreateOwner::class)
            ->fillForm([
                'name' => 'Sarah Mitchell',
                'email' => 'Sarah@Example.com',
                'business_name' => 'Sunrise Care',
                'abn' => '12 345 678 901',
                'phone' => '0400 000 000',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $owner = User::query()->where('email', 'sarah@example.com')->firstOrFail();
        $this->assertTrue($owner->isCareOwner());
        $this->assertSame('Sunrise Care', $owner->business_name);
        $this->assertSame('12 345 678 901', $owner->abn);
        $this->assertSame('0400 000 000', $owner->phone);
        $this->assertNull($owner->admin_role);
        $this->assertDatabaseHas('medixa_invitations', ['user_id' => $owner->id, 'kind' => Invitation::KIND_OWNER, 'accepted_at' => null]);
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail): bool => $mail->hasTo('sarah@example.com'));

        // Listed as invited until they set their password.
        Livewire::test(ListOwners::class)
            ->assertCanSeeTableRecords([$owner])
            ->assertTableColumnStateSet('status', 'Invited', $owner)
            ->assertTableColumnStateSet('business_name', 'Sunrise Care', $owner);
    }

    public function test_owner_email_of_a_user_or_admin_is_refused(): void
    {
        Mail::fake();
        $owner = User::factory()->owner()->create();
        $user = User::factory()->careUser($owner)->create();
        $this->actingAs($admin = $this->admin());

        foreach ([$user->email, $admin->email, $owner->email] as $email) {
            Livewire::test(CreateOwner::class)
                ->fillForm(['name' => 'X', 'email' => $email])
                ->call('create')
                ->assertHasFormErrors(['email']);
        }

        Mail::assertNothingSent();
        $this->assertSame(1, User::query()->where('care_account', User::CARE_OWNER)->count());
    }

    public function test_owner_list_shows_counts_and_status_and_can_disable(): void
    {
        $owner = User::factory()->owner()->create(['business_name' => 'Acme Care']);
        Participant::factory()->count(2)->create(['owner_user_id' => $owner->id]);
        User::factory()->careUser($owner)->count(3)->create();
        $other = User::factory()->portal()->create(); // not an owner: not listed

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/owners')->assertSuccessful()->assertSee('Acme Care');

        Livewire::test(ListOwners::class)
            ->assertCanSeeTableRecords([$owner])
            ->assertCanNotSeeTableRecords([$other])
            ->assertTableColumnStateSet('owned_patients_count', 2, $owner)
            ->assertTableColumnStateSet('care_users_count', 3, $owner)
            ->assertTableColumnStateSet('status', 'Active', $owner)
            ->callTableAction('disableOwner', $owner);

        $this->assertNotNull($owner->fresh()->care_disabled_at);

        Livewire::test(ListOwners::class)
            ->assertTableColumnStateSet('status', 'Disabled', $owner)
            ->filterTable('status', 'disabled')
            ->assertCanSeeTableRecords([$owner])
            ->callTableAction('enableOwner', $owner);

        $this->assertNull($owner->fresh()->care_disabled_at);
    }

    public function test_admin_edits_owner_details_and_resends_the_invite(): void
    {
        Mail::fake();
        $this->actingAs($admin = $this->admin());
        [$owner] = app(\App\Services\Medixa\CareAccounts::class)->createOwner('Olive', 'olive@example.com', $admin);
        $firstToken = Invitation::query()->where('user_id', $owner->id)->value('token');

        Livewire::test(EditOwner::class, ['record' => $owner->getKey()])
            ->fillForm(['business_name' => 'Olive Care', 'abn' => '98 765 432 109'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Olive Care', $owner->fresh()->business_name);
        $this->assertSame('98 765 432 109', $owner->fresh()->abn);

        Livewire::test(ViewOwner::class, ['record' => $owner->getKey()])
            ->callAction('resendInvite');

        $this->assertNotSame($firstToken, Invitation::query()->where('user_id', $owner->id)->value('token'));
        Mail::assertSent(InvitationMail::class, 2);
    }

    public function test_owner_page_lists_their_users_and_patients(): void
    {
        $owner = User::factory()->owner()->create();
        $patient = Participant::factory()->create(['owner_user_id' => $owner->id, 'first_name' => 'Alex']);
        $carer = User::factory()->careUser($owner, 'carer')->create(['name' => 'Casey Carer']);
        $carer->assignedPatients()->attach($patient->id, ['granted_by' => $owner->id]);

        $otherOwner = User::factory()->owner()->create();
        $otherPatient = Participant::factory()->create(['owner_user_id' => $otherOwner->id]);
        $otherUser = User::factory()->careUser($otherOwner)->create();

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/owners/'.$owner->id)->assertSuccessful()
            ->assertSee($owner->email)
            ->assertSee('Users')
            ->assertSee('Patients');

        $this->usersManager($owner)
            ->assertCanSeeTableRecords([$carer])
            ->assertCanNotSeeTableRecords([$otherUser])
            ->assertTableColumnStateSet('care_role', 'carer', $carer)
            ->assertTableColumnStateSet('patients', [$patient->full_name], $carer)
            ->assertTableColumnStateSet('status', 'Active', $carer);

        Livewire::test(PatientsRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => ViewOwner::class])
            ->assertCanSeeTableRecords([$patient])
            ->assertCanNotSeeTableRecords([$otherPatient])
            ->assertTableColumnStateSet('users_count', 1, $patient);
    }

    public function test_admin_creates_a_user_for_an_owner_with_role_edit_and_patients(): void
    {
        Mail::fake();
        $owner = User::factory()->owner()->create();
        [$p1, $p2] = Participant::factory()->count(2)->create(['owner_user_id' => $owner->id])->all();
        $foreign = Participant::factory()->create();

        $this->actingAs($this->admin());

        $this->usersManager($owner)
            ->callAction(TestAction::make('newUser')->table(), [
                'name' => 'Dana Doctor',
                'email' => 'dana@example.com',
                'role' => 'doctor',
                'can_edit' => true,
                'patients' => [$p1->id, $p2->id],
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Invitation sent to dana@example.com.');

        $user = User::query()->where('email', 'dana@example.com')->firstOrFail();
        $this->assertTrue($user->isCareUser());
        $this->assertSame($owner->id, (int) $user->owner_id);
        $this->assertSame('doctor', $user->care_role);
        $this->assertTrue($user->can_edit);
        $this->assertEqualsCanonicalizing([$p1->id, $p2->id], $user->assignedPatients()->pluck('medixa_participants.id')->all());
        $this->assertDatabaseHas('medixa_invitations', ['user_id' => $user->id, 'kind' => Invitation::KIND_USER, 'owner_id' => $owner->id]);
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail): bool => $mail->hasTo('dana@example.com'));

        $this->usersManager($owner)->assertTableColumnStateSet('status', 'Invited', $user);

        // Another owner's patient is not an option; a user of another owner is refused.
        $this->usersManager($owner)
            ->callAction(TestAction::make('newUser')->table(), [
                'name' => 'Eve', 'email' => 'eve@example.com', 'role' => 'family', 'patients' => [$foreign->id],
            ])
            ->assertHasFormErrors(['patients.0']);

        $otherOwner = User::factory()->owner()->create();
        $this->usersManager($otherOwner)
            ->callAction(TestAction::make('newUser')->table(), [
                'name' => 'Dana again', 'email' => 'dana@example.com', 'role' => 'carer',
            ])
            ->assertNotified('That email is already a user of another owner. A user belongs to one owner only.');
        $this->assertSame($owner->id, (int) $user->fresh()->owner_id);
    }

    public function test_admin_edits_a_users_role_and_patients_and_resends(): void
    {
        Mail::fake();
        $owner = User::factory()->owner()->create();
        $p1 = Participant::factory()->create(['owner_user_id' => $owner->id, 'last_name' => 'Adams']);
        $p2 = Participant::factory()->create(['owner_user_id' => $owner->id, 'last_name' => 'Brown']);
        $this->actingAs($admin = $this->admin());
        [$user] = app(\App\Services\Medixa\CareAccounts::class)->createUser($owner, [
            'name' => 'Fran', 'email' => 'fran@example.com', 'role' => 'family', 'patients' => [$p1->id],
        ], $admin);

        $foreign = Participant::factory()->create();

        $this->usersManager($owner)
            ->mountAction(TestAction::make('editUser')->table($user))
            ->assertSchemaStateSet(['role' => 'family', 'patients' => [(string) $p1->id]]);

        // One role for the user, on all their patients.
        $this->usersManager($owner)
            ->callAction(TestAction::make('editUser')->table($user), [
                'role' => 'doctor',
                'can_edit' => true,
                'patients' => [$p1->id, $p2->id],
            ])
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('doctor', $user->care_role);
        $this->assertTrue($user->can_edit);
        $this->assertEqualsCanonicalizing([$p1->id, $p2->id], $user->assignedPatients()->pluck('medixa_participants.id')->all());
        $perms = app(SectionPermissions::class);
        $perms->forget();
        foreach ([$p1, $p2] as $patient) {
            $this->assertSame('doctor', $perms->roleFor($user, $patient));
            $this->assertTrue($perms->canEditProfile($user, $patient));
        }
        $this->usersManager($owner)
            ->assertTableColumnStateSet('care_role', 'doctor', $user)
            ->assertTableColumnStateSet('patients', [$p1->full_name, $p2->full_name], $user);

        // Another owner's patient is refused.
        $this->usersManager($owner)
            ->mountAction(TestAction::make('editUser')->table($user))
            ->set('mountedActions.0.data.patients', [(string) $foreign->id])
            ->callMountedAction()
            ->assertHasErrors(['mountedActions.0.data.patients.0']);
        $this->assertDatabaseMissing('medixa_participant_user', ['participant_id' => $foreign->id]);

        // Changing the role again applies to all their patients.
        $this->usersManager($owner)
            ->callAction(TestAction::make('editUser')->table($user), ['role' => 'family', 'can_edit' => false])
            ->assertHasNoFormErrors();
        $user->refresh();
        $perms->forget();
        foreach ([$p1, $p2] as $patient) {
            $this->assertSame('family', $perms->roleFor($user, $patient));
            $this->assertFalse($perms->canEditProfile($user, $patient));
        }

        $this->usersManager($owner)
            ->mountAction(TestAction::make('editUser')->table($user))
            ->set('mountedActions.0.data.patients', [(string) $p2->id])
            ->callMountedAction()
            ->assertHasNoErrors();
        $this->assertSame([$p2->id], $user->assignedPatients()->pluck('medixa_participants.id')->all());

        $this->usersManager($owner)->callAction(TestAction::make('resendInvite')->table($user));
        Mail::assertSent(InvitationMail::class, 2);
    }

    public function test_admin_removes_a_user(): void
    {
        $owner = User::factory()->owner()->create();
        $patient = Participant::factory()->create(['owner_user_id' => $owner->id]);
        $user = User::factory()->careUser($owner, 'doctor', true)->create();
        $user->assignedPatients()->attach($patient->id, ['granted_by' => $owner->id]);
        CareNote::query()->create(['participant_id' => $patient->id, 'user_id' => $user->id, 'body' => 'Seen today']);

        $this->actingAs($this->admin());

        $this->usersManager($owner)->callAction(TestAction::make('removeUser')->table($user));

        // An active user keeps their login (their notes stay signed) but has no access any more.
        $user->refresh();
        $this->assertFalse($user->isCareUser());
        $this->assertNull($user->owner_id);
        $this->assertSame(0, $user->assignedPatients()->count());
        $this->usersManager($owner)->assertCanNotSeeTableRecords([$user]);
    }
}
