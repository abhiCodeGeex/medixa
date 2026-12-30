<?php

namespace Tests\Feature;

use App\Models\EquipmentType;
use App\Support\LegacyEquipmentTypeLabels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Step 1 of Mavira Health: its own home page, and only the configured template is offered.
 */
class MaviraSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_the_mavira_page_with_a_login_link(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('A simpler way to share and manage participant information')
            ->assertSee('/images/mavira/logo.svg', false)
            ->assertSee('href="'.route('mavira.login').'"', false)
            ->assertDontSee('ScanLink');
    }

    public function test_pages_show_the_configured_web_address(): void
    {
        config(['mavira.website' => 'https://care.example.test']);

        foreach (['/', route('mavira.site.contact'), route('mavira.site.terms')] as $url) {
            $this->get($url)->assertOk()->assertSee('care.example.test')->assertDontSee('mavirahealth.com.au');
        }
    }

    public function test_only_enabled_templates_are_offered(): void
    {
        LegacyEquipmentTypeLabels::ensureLegacyTypesExist();
        config(['mavira.enabled_templates' => ['asset']]);

        $this->assertSame(['asset'], LegacyEquipmentTypeLabels::navTypes()->pluck('slag')->all());
        $this->assertTrue(LegacyEquipmentTypeLabels::isEnabled('asset'));
        $this->assertFalse(LegacyEquipmentTypeLabels::isEnabled('plant'));
        $this->assertGreaterThan(1, EquipmentType::query()->count(), 'Hidden templates stay in the database.');
    }

    public function test_an_empty_list_offers_every_template(): void
    {
        LegacyEquipmentTypeLabels::ensureLegacyTypesExist();
        config(['mavira.enabled_templates' => []]);

        $this->assertCount(count(LegacyEquipmentTypeLabels::TAB_ORDER), LegacyEquipmentTypeLabels::navTypes());
    }
}
