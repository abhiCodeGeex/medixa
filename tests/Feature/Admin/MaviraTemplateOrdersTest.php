<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Pages\Mavira\PatientTemplate;
use App\Filament\Resources\Mavira\Orders\OrderResource;
use App\Filament\Resources\Mavira\Orders\Pages\ListOrders;
use App\Filament\Resources\Mavira\Orders\Pages\ViewOrder;
use App\Models\Mavira\AccessLog;
use App\Models\Mavira\Order;
use App\Models\Mavira\OrderItem;
use App\Models\Mavira\Patient;
use App\Models\Mavira\TemplateSection;
use App\Models\User;
use App\Services\Mavira\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaviraTemplateOrdersTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    /** Orders are hidden by default (mavira.features.orders); the order tests switch them on. */
    private function enableOrders(): void
    {
        config(['mavira.features.orders' => true]);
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
            'patient_id' => Patient::factory()->create()->id,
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

        $this->get('/admin/mavira/template')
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

        Livewire::test(PatientTemplate::class)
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
        $this->assertDatabaseHas('mavira_access_logs', ['action' => 'template_changed', 'patient_id' => null]);

        // A patient without its own ticks follows the template.
        $patient = Patient::factory()->create();
        $this->assertTrue(app(SectionPermissions::class)->visibilityFor($patient, 'allergies')['public']);

        $this->assertFalse(method_exists(PatientTemplate::class, 'resetSection'));
    }

    public function test_support_and_portal_users_cannot_open_template_or_orders(): void
    {
        foreach ([User::factory()->create(['admin_role' => AdminRole::Support]), User::factory()->owner()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/mavira/template')->assertForbidden();
            $this->get('/admin/mavira/orders')->assertForbidden();
        }
    }

    public function test_orders_are_hidden_while_the_feature_is_off(): void
    {
        config(['mavira.features.orders' => false]);
        $order = $this->order();
        $this->actingAs($this->admin());

        $this->get('/admin/mavira/orders')->assertForbidden();
        $this->get('/admin/mavira/orders/'.$order->id)->assertForbidden();
        $this->assertFalse(OrderResource::shouldRegisterNavigation());

        $this->enableOrders();
        $this->assertTrue(OrderResource::shouldRegisterNavigation());
        $this->get('/admin/mavira/orders')->assertSuccessful();
    }

    public function test_admin_lists_orders_with_patients(): void
    {
        $this->enableOrders();
        $order = $this->order();
        $order->user->forceFill(['business_name' => 'Sunrise Care'])->save();

        $this->actingAs($this->admin());

        $this->get('/admin/mavira/orders')->assertSuccessful()->assertSee($order->reference)->assertSee('Sunrise Care');
        $this->get('/admin/mavira/orders/'.$order->id)->assertSuccessful()
            ->assertSee('Mavira Health NFC wristband')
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

        $this->assertSame(4, AccessLog::query()->where('action', 'order_status')->whereNull('patient_id')->count());
    }
}
