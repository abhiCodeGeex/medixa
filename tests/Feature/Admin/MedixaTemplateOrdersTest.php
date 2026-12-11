<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Pages\Medixa\ParticipantTemplate;
use App\Filament\Resources\Medixa\Orders\OrderResource;
use App\Filament\Resources\Medixa\Orders\Pages\ListOrders;
use App\Filament\Resources\Medixa\Orders\Pages\ViewOrder;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Order;
use App\Models\Medixa\OrderItem;
use App\Models\Medixa\Participant;
use App\Models\Medixa\TemplateSection;
use App\Models\User;
use App\Services\Medixa\SectionPermissions;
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

    /** Orders are hidden by default (medixa.features.orders); the order tests switch them on. */
    private function enableOrders(): void
    {
        config(['medixa.features.orders' => true]);
    }

    private function order(array $attributes = []): Order
    {
        $order = Order::query()->create([
            'user_id' => User::factory()->owner()->create()->id,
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

    public function test_admin_can_open_and_save_template_ticks_without_touching_the_order(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/medixa/template')
            ->assertSuccessful()
            ->assertSee('Template settings')
            ->assertSee('Owners see every section')
            ->assertSee('Allergies')
            ->assertSee('Known allergies and reactions')
            ->assertSeeInOrder(['Show', 'Public', 'Family', 'Carer', 'Doctor'])
            // Kept simple: no sort order field and no reset action.
            ->assertDontSee('Sort order')
            ->assertDontSee('Reset to defaults');

        // A custom order set elsewhere must survive a save.
        TemplateSection::query()->updateOrCreate(['section_key' => 'high_risk'], ['sort' => 1]);
        TemplateSection::query()->updateOrCreate(['section_key' => 'details'], ['sort' => 2]);
        SectionPermissions::flushTemplateCache();
        $orderBefore = SectionPermissions::sectionKeys();
        $sortsBefore = TemplateSection::query()->pluck('sort', 'section_key')->all();
        $this->assertSame('high_risk', $orderBefore[0]);

        Livewire::test(ParticipantTemplate::class)
            ->assertSet('data.sections.allergies.visibility.show', true)
            ->assertSet('data.sections.allergies.visibility.public', false)
            ->assertSet('data.sections.allergies.visibility.doctor', true)
            ->assertNotSet('data.sections.details.sort', 1)
            ->set('data.sections.allergies.visibility.public', true)
            ->set('data.sections.diagnosis.visibility.family', false)
            ->set('data.sections.red_alerts.visibility.show', false)
            ->call('save')
            ->assertHasNoErrors();

        SectionPermissions::flushTemplateCache();
        $this->assertTrue(SectionPermissions::defaultsFor('allergies')['public']);
        $this->assertFalse(SectionPermissions::defaultsFor('diagnosis')['family']);
        $this->assertTrue(SectionPermissions::defaultsFor('diagnosis')['carer']);
        $this->assertFalse(SectionPermissions::defaultsFor('red_alerts')['show']);
        $this->assertSame($orderBefore, SectionPermissions::sectionKeys());
        foreach ($sortsBefore as $key => $sort) {
            $this->assertSame($sort, TemplateSection::query()->where('section_key', $key)->value('sort'), "sort of {$key} changed");
        }

        $row = TemplateSection::query()->where('section_key', 'allergies')->firstOrFail();
        $this->assertTrue($row->visibility['public']);
        $this->assertNotNull($row->updated_by);
        // Untouched sections keep the config defaults (nothing stored).
        $this->assertNull(TemplateSection::query()->where('section_key', 'medications')->value('visibility'));
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'template_changed', 'participant_id' => null]);

        // A patient without its own ticks follows the template.
        $patient = Participant::factory()->create();
        $this->assertTrue(app(SectionPermissions::class)->visibilityFor($patient, 'allergies')['public']);

        $this->assertFalse(method_exists(ParticipantTemplate::class, 'resetSection'));
    }

    public function test_support_and_portal_users_cannot_open_template_or_orders(): void
    {
        foreach ([User::factory()->create(['admin_role' => AdminRole::Support]), User::factory()->owner()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/medixa/template')->assertForbidden();
            $this->get('/admin/medixa/orders')->assertForbidden();
        }
    }

    public function test_orders_are_hidden_while_the_feature_is_off(): void
    {
        config(['medixa.features.orders' => false]);
        $order = $this->order();
        $this->actingAs($this->admin());

        $this->get('/admin/medixa/orders')->assertForbidden();
        $this->get('/admin/medixa/orders/'.$order->id)->assertForbidden();
        $this->assertFalse(OrderResource::shouldRegisterNavigation());

        $this->enableOrders();
        $this->assertTrue(OrderResource::shouldRegisterNavigation());
        $this->get('/admin/medixa/orders')->assertSuccessful();
    }

    public function test_admin_lists_orders_with_patients(): void
    {
        $this->enableOrders();
        $order = $this->order();
        $order->user->forceFill(['business_name' => 'Sunrise Care'])->save();

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/orders')->assertSuccessful()->assertSee($order->reference)->assertSee('Sunrise Care');
        $this->get('/admin/medixa/orders/'.$order->id)->assertSuccessful()
            ->assertSee('Medixa NFC wristband')
            ->assertSee('Patient')
            ->assertSee('$38.95');

        Livewire::test(ListOrders::class)
            ->filterTable('status', 'shipped')
            ->assertCanNotSeeTableRecords([$order]);
    }

    public function test_order_actions_change_status_and_log(): void
    {
        $this->enableOrders();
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
