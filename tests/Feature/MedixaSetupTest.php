<?php

namespace Tests\Feature;

use App\Models\EquipmentType;
use App\Support\LegacyEquipmentTypeLabels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Step 1 of Medixa: its own home page, and only the configured template is offered.
 */
class MedixaSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_the_medixa_page_with_the_portal_login(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Trusted information.')
            ->assertSee('/images/medixa/logo.svg', false)
            ->assertSee('action="'.route('medixa.login.submit').'"', false)
            ->assertDontSee('ScanLink');
    }

    public function test_only_enabled_templates_are_offered(): void
    {
        LegacyEquipmentTypeLabels::ensureLegacyTypesExist();
        config(['medixa.enabled_templates' => ['asset']]);

        $this->assertSame(['asset'], LegacyEquipmentTypeLabels::navTypes()->pluck('slag')->all());
        $this->assertTrue(LegacyEquipmentTypeLabels::isEnabled('asset'));
        $this->assertFalse(LegacyEquipmentTypeLabels::isEnabled('plant'));
        $this->assertGreaterThan(1, EquipmentType::query()->count(), 'Hidden templates stay in the database.');
    }

    public function test_an_empty_list_offers_every_template(): void
    {
        LegacyEquipmentTypeLabels::ensureLegacyTypesExist();
        config(['medixa.enabled_templates' => []]);

        $this->assertCount(count(LegacyEquipmentTypeLabels::TAB_ORDER), LegacyEquipmentTypeLabels::navTypes());
    }
}
