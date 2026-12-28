<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Pages\Mavira\MaviraHome;
use App\Filament\Resources\Mavira\Owners\Pages\CreateOwner;
use App\Filament\Resources\Mavira\Owners\Pages\EditOwner;
use App\Filament\Resources\Mavira\Owners\Pages\ListOwners;
use App\Filament\Resources\Mavira\Owners\Pages\ViewOwner;
use App\Filament\Resources\Mavira\Owners\RelationManagers\PatientsRelationManager;
use App\Filament\Resources\Mavira\Owners\RelationManagers\UsersRelationManager;
use App\Filament\Resources\Mavira\Patients\Pages\ListPatients;
use App\Filament\Widgets\Mavira\MaviraStatsOverview;
use App\Mail\Mavira\InvitationMail;
use App\Models\Mavira\Invitation;
use App\Models\Mavira\Patient;
use App\Models\Mavira\PatientAccess;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** The admin panel with the ScanLink site switched off (Mavira Health's default): menu and Owners. */
class MaviraOnlyAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function envOverrides(): array
    {
        return ['MAVIRA_SCANLINK_SITE' => 'false'];
    }

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    public function test_the_admin_home_and_menu_are_mavira_only_in_the_agreed_order(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/dashboard')->assertSuccessful()
            ->assertSee('Mavira Health admin')
            ->assertSeeInOrder(['Owners', 'Patients', 'Template settings', 'Access log'])
            // Orders are hidden while the feature is off.
            ->assertDontSee('Card &amp; wristband orders', false)
            ->assertDontSee('/admin/mavira/orders', false)
            ->assertDontSee('Organisations')
            ->assertDontSee('Care users')
            ->assertDontSee('Add Client')
            ->assertDontSee('Reseller Codes')
            ->assertDontSee('Code Pricing');

        // ScanLink admin areas are not registered at all.
        $this->get('/admin/clients')->assertNotFound();
        $this->get('/admin/code-pricing')->assertNotFound();
        // Mavira Health areas still work.
        $this->get('/admin/mavira/owners')->assertSuccessful();
        $this->get('/admin/mavira/patients')->assertSuccessful();
        $this->get('/admin/mavira/template')->assertSuccessful();
        $this->get('/admin/mavira/orders')->assertForbidden();

        // The stats tiles are on the home page only, without the orders tile while orders are off.
        $this->assertSame([MaviraStatsOverview::class], Livewire::test(MaviraHome::class)->instance()->getVisibleHeaderWidgets());
        $this->assertSame([], Livewire::test(ListOwners::class)->instance()->getVisibleHeaderWidgets());
        $this->assertSame([], Livewire::test(ListPatients::class)->instance()->getVisibleHeaderWidgets());
        Livewire::test(MaviraStatsOverview::class)
            ->assertSee(['Owners', 'Users', 'Patients', 'Active IDs', 'Scans (7 days)'])
            ->assertDontSee('Open orders');
    }

    public function test_orders_come_back_in_the_menu_and_home_when_switched_on(): void
    {
        config(['mavira.features.orders' => true]);
        $this->actingAs($this->admin());

        $this->get('/admin/dashboard')->assertSuccessful()
            ->assertSeeInOrder(['Owners', 'Patients', 'Template settings', 'Access log', 'Orders'])
            ->assertSee('/admin/mavira/orders', false);
        Livewire::test(MaviraStatsOverview::class)->assertSee('Open orders');
        $this->get('/admin/mavira/orders')->assertSuccessful();
    }

    public function test_admin_creates_an_owner_who_gets_an_email_to_set_the_password(): void
    {
        Mail::fake();
        $this->actingAs($this->admin());

        Livewire::test(CreateOwner::class)
            ->fillForm([
                'name' => 'Sarah Mitchell',
                'email' => 'Sarah@Example.com',
                'business_name' => 'Sunrise Care',
                'abn' => '12 345 678 901',
                'phone' => '02 9000 0000',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $owner = User::query()->where('email', 'sarah@example.com')->firstOrFail();
        $this->assertTrue($owner->isCareOwner());
        $this->assertSame('Sunrise Care', $owner->business_name);
        $this->assertSame('12 345 678 901', $owner->abn);
        $this->assertNull($owner->email_verified_at);

        $invitation = Invitation::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame(Invitation::KIND_OWNER, $invitation->kind);
        $this->assertNull($invitation->accepted_at);
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo('sarah@example.com') && $mail->isOwner());

        $this->get('/admin/mavira/owners')->assertSuccessful()->assertSee('Sunrise Care')->assertSee('Invited');
        Livewire::test(ListOwners::class)->assertCanSeeTableRecords([$owner]);
    }

    public function test_an_email_that_is_a_user_cannot_become_an_owner(): void
    {
        Mail::fake();
        $owner = User::factory()->owner()->create();
        User::factory()->careUser($owner)->create(['email' => 'carer@example.com']);
        $this->actingAs($this->admin());

        Livewire::test(CreateOwner::class)
            ->fillForm(['name' => 'X', 'email' => 'carer@example.com'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'That email belongs to a user of another owner. An owner cannot also be a user.']);

        $this->assertSame(1, User::query()->where('care_account', User::CARE_OWNER)->count());
        Mail::assertNothingSent();
    }

    public function test_owner_page_lists_users_and_patients_and_edits_business_details(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Sarah Mitchell']);
        $patient = Patient::factory()->create(['owner_user_id' => $owner->id, 'first_name' => 'Alex']);
        $otherPatient = Patient::factory()->create();
        $doctor = User::factory()->careUser($owner, 'doctor', true)->create(['name' => 'Priya Patel']);
        $doctor->assignedPatients()->attach($patient->id);
        $this->actingAs($this->admin());

        $this->get('/admin/mavira/owners/'.$owner->id)->assertSuccessful()
            ->assertSee('Sarah Mitchell')
            ->assertSee('Users')
            ->assertSee('Patients');

        Livewire::test(UsersRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => ViewOwner::class])
            ->assertCanSeeTableRecords([$doctor])
            ->assertSee('Doctor');
        Livewire::test(PatientsRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => ViewOwner::class])
            ->assertCanSeeTableRecords([$patient])
            ->assertCanNotSeeTableRecords([$otherPatient]);

        Livewire::test(EditOwner::class, ['record' => $owner->getKey()])
            ->fillForm(['business_name' => 'Sunrise Care', 'abn' => '11 222 333 444'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Sunrise Care', $owner->fresh()->business_name);
        $this->assertTrue($owner->fresh()->isCareOwner());
    }

    public function test_admin_creates_edits_and_removes_a_user_of_an_owner(): void
    {
        Mail::fake();
        $owner = User::factory()->owner()->create();
        [$alex, $jane] = Patient::factory()->count(2)->create(['owner_user_id' => $owner->id])->all();
        $foreign = Patient::factory()->create();
        $this->actingAs($this->admin());

        $manager = fn () => Livewire::test(UsersRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => ViewOwner::class]);

        $manager()->callAction(TestAction::make('newUser')->table(), [
            'name' => 'Tom Nguyen',
            'email' => 'tom@example.com',
            'role' => 'carer',
            'can_edit' => false,
            'patients' => [$alex->id],
        ])->assertHasNoErrors()->assertNotified('Invitation sent to tom@example.com.');

        $tom = User::query()->where('email', 'tom@example.com')->firstOrFail();
        $this->assertTrue($tom->isCareUser());
        $this->assertSame($owner->id, (int) $tom->owner_id);
        $this->assertSame('carer', $tom->care_role);
        $this->assertFalse($tom->can_edit);
        $this->assertSame([$alex->id], $tom->assignedPatients()->pluck('mavira_patients.id')->all());
        $this->assertSame(Invitation::KIND_USER, Invitation::query()->where('user_id', $tom->id)->value('kind'));
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo('tom@example.com') && ! $mail->isOwner());

        // Another owner's patient cannot be picked.
        $manager()->callAction(TestAction::make('editUser')->table($tom), ['role' => 'carer', 'patients' => [$foreign->id]])
            ->assertHasActionErrors(['patients.0']);
        $this->assertSame([$alex->id], $tom->assignedPatients()->pluck('mavira_patients.id')->all());

        $manager()->callAction(TestAction::make('editUser')->table($tom), [
            'role' => 'doctor',
            'can_edit' => true,
            'patients' => [$alex->id, $jane->id],
        ])->assertHasNoErrors();
        $tom->refresh();
        $this->assertSame('doctor', $tom->care_role);
        $this->assertTrue($tom->can_edit);
        $this->assertEqualsCanonicalizing([$alex->id, $jane->id], $tom->assignedPatients()->pluck('mavira_patients.id')->all());

        $manager()->callAction(TestAction::make('removeUser')->table($tom));
        $this->assertNull(User::query()->whereKey($tom->id)->where('care_account', User::CARE_USER)->first());
        $this->assertSame(0, PatientAccess::query()->where('user_id', $tom->id)->count());
    }

    public function test_admin_disables_and_enables_an_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($this->admin());

        Livewire::test(ViewOwner::class, ['record' => $owner->getKey()])->callAction('disableOwner');
        $this->assertNotNull($owner->fresh()->care_disabled_at);

        Livewire::test(ViewOwner::class, ['record' => $owner->getKey()])->callAction('enableOwner');
        $this->assertNull($owner->fresh()->care_disabled_at);
    }
}
