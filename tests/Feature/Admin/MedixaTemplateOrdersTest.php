<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Pages\Medixa\ParticipantTemplate;
use App\Filament\Resources\Medixa\Orders\Pages\ListOrders;
use App\Filament\Resources\Medixa\Orders\Pages\ViewOrder;
use App\Filament\Resources\Medixa\Organisations\Pages\EditOrganisation;
use App\Filament\Resources\Medixa\Organisations\Pages\ListOrganisations;
use App\Filament\Resources\Medixa\Organisations\RelationManagers\MembersRelationManager;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Order;
use App\Models\Medixa\OrderItem;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\Medixa\TemplateSection;
use App\Models\User;
use App\Services\Medixa\SectionPermissions;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MedixaTemplateOrdersTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    private function order(array $attributes = []): Order
    {
        $order = Order::query()->create([
            'user_id' => User::factory()->portal()->create()->id,
            'status' => 'awaiting_invoice',
            'payment_method' => 'invoice',
            'subtotal_cents' => 2900,
            'shipping_cents' => 995,
            'gst_cents' => 354,
            'total_cents' => 3895,
            'ship_name' => 'Ada Lovelace',
            'ship_address' => '1 Test St',
            ...$attributes,
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'participant_id' => Participant::factory()->create()->id,
            'product' => 'nfc_wristband',
            'quantity' => 1,
            'unit_cents' => 2900,
            'line_cents' => 2900,
        ]);

        return $order;
    }

    public function test_admin_can_open_and_save_template(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/medixa/template')
            ->assertSuccessful()
            ->assertSee('Managers can still override per participant')
            ->assertSee('Allergies');

        Livewire::test(ParticipantTemplate::class)
            ->assertSet('data.sections.allergies.is_enabled', true)
            ->assertSet('data.sections.allergies.permissions.3', ['view', 'create', 'edit'])
            ->set('data.sections.ndis.is_enabled', false)
            // "edit" without "view" is stored with view added (normalised).
            ->set('data.sections.allergies.permissions.2', ['edit'])
            ->set('data.sections.allergies.permissions.1', [])
            ->call('save')
            ->assertHasNoErrors();

        SectionPermissions::flushTemplateCache();
        $this->assertFalse(SectionPermissions::isEnabledInTemplate('ndis'));
        $this->assertTrue(SectionPermissions::isEnabledInTemplate('allergies'));
        $this->assertNotContains('ndis', SectionPermissions::sectionKeys());

        $row = TemplateSection::query()->where('section_key', 'allergies')->firstOrFail();
        $this->assertSame(['view', 'edit'], $row->permissions['2']);
        $this->assertSame([], $row->permissions['1']);
        $this->assertSame(['view', 'edit'], SectionPermissions::defaultsFor('allergies')[2]);
        $this->assertNotNull($row->updated_by);
        // Untouched sections keep the config defaults (nothing stored).
        $this->assertNull(TemplateSection::query()->where('section_key', 'personal')->value('permissions'));
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'template_changed', 'participant_id' => null]);

        // Reset to defaults clears the stored matrix.
        Livewire::test(ParticipantTemplate::class)
            ->callAction(TestAction::make('reset_allergies')->schemaComponent('section-allergies'))
            ->assertSet('data.sections.allergies.permissions.2', ['view']);
        $this->assertNull($row->fresh()->permissions);
        $this->assertSame(config('medixa.default_permissions')[2], SectionPermissions::defaultsFor('allergies')[2]);
    }

    public function test_support_and_portal_users_cannot_open_template_orders_or_organisations(): void
    {
        foreach ([User::factory()->create(['admin_role' => AdminRole::Support]), User::factory()->portal()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/medixa/template')->assertForbidden();
            $this->get('/admin/medixa/orders')->assertForbidden();
            $this->get('/admin/medixa/organisations')->assertForbidden();
        }
    }

    public function test_admin_lists_organisations_and_orders(): void
    {
        $owner = User::factory()->portal()->create();
        $organisation = Organisation::createFor($owner, 'Sunrise Care');
        $order = $this->order(['organisation_id' => $organisation->id]);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/organisations')->assertSuccessful()->assertSee('Sunrise Care');
        $this->get('/admin/medixa/organisations/'.$organisation->id)->assertSuccessful();
        $this->get('/admin/medixa/organisations/'.$organisation->id.'/edit')->assertSuccessful();

        // Changing the owner makes the new owner a level-4 member.
        $newOwner = User::factory()->portal()->create();
        Livewire::test(EditOrganisation::class, ['record' => $organisation->getKey()])
            ->fillForm(['owner_user_id' => $newOwner->id, 'abn' => '12 345 678 901'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(4, $organisation->levelOf($newOwner));
        $this->assertSame('12 345 678 901', $organisation->fresh()->abn);
        $this->get('/admin/medixa/orders')->assertSuccessful()->assertSee($order->reference);
        $this->get('/admin/medixa/orders/'.$order->id)->assertSuccessful()
            ->assertSee('Medixa NFC wristband')
            ->assertSee('$38.95');

        Livewire::test(ListOrganisations::class)->assertCanSeeTableRecords([$organisation]);
        Livewire::test(ListOrders::class)
            ->filterTable('status', 'shipped')
            ->assertCanNotSeeTableRecords([$order]);
    }

    public function test_members_relation_blocks_removing_owner_and_last_manager(): void
    {
        $owner = User::factory()->portal()->create();
        $organisation = Organisation::createFor($owner, 'Sunrise Care');
        $ownerMember = $organisation->members()->firstOrFail();

        $this->actingAs($this->admin());

        $manager = fn () => Livewire::test(MembersRelationManager::class, [
            'ownerRecord' => $organisation,
            'pageClass' => EditOrganisation::class,
        ]);

        $manager()
            ->callAction(TestAction::make(DeleteAction::class)->table($ownerMember))
            ->assertNotified('The owner cannot be removed.');
        $this->assertDatabaseHas('medixa_organisation_members', ['id' => $ownerMember->id]);

        $manager()
            ->callAction(TestAction::make(EditAction::class)->table($ownerMember), ['level' => 2])
            ->assertNotified('The owner must stay level 4.');
        $this->assertSame(4, $ownerMember->fresh()->level);

        // A non-owner who is the only other level 4 can be removed while the owner stays.
        $other = User::factory()->portal()->create();
        $otherMember = OrganisationMember::query()->create(['organisation_id' => $organisation->id, 'user_id' => $other->id, 'level' => 4]);
        $manager()->callAction(TestAction::make(DeleteAction::class)->table($otherMember));
        $this->assertDatabaseMissing('medixa_organisation_members', ['id' => $otherMember->id]);

        // Last level 4 (owner moved away so only the rule applies).
        $organisation->forceFill(['owner_user_id' => $other->id])->save();
        $manager()
            ->callAction(TestAction::make(DeleteAction::class)->table($ownerMember))
            ->assertNotified('This is the last level 4 member.');
        $this->assertDatabaseHas('medixa_organisation_members', ['id' => $ownerMember->id]);
    }

    public function test_order_actions_change_status_and_log(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin());

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])->callAction('markPaid');
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])->callAction('markInProduction');
        $this->assertSame('in_production', $order->fresh()->status);

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])
            ->callAction('markShipped', ['tracking_number' => 'AP123456'])
            ->assertHasNoActionErrors();
        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertNotNull($order->shipped_at);
        $this->assertSame('AP123456', $order->tracking_number);

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])->assertActionHidden('cancelOrder');

        $other = $this->order();
        Livewire::test(ListOrders::class)->callTableAction('cancelOrder', $other);
        $this->assertSame('cancelled', $other->fresh()->status);

        $this->assertSame(4, AccessLog::query()->where('action', 'order_status')->whereNull('participant_id')->count());
    }
}
