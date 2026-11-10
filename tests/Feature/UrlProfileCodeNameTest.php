<?php

namespace Tests\Feature;

use App\Models\EquipmentType;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A URL profile's title is "Application" (name); it has no Code Profile Name field. The dashboard
 * sorts on code_profile_name, so a URL profile carries its title there too.
 */
class UrlProfileCodeNameTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_url_profile_takes_its_application_name_as_code_profile_name(): void
    {
        $url = EquipmentType::query()->firstOrCreate(['slag' => 'code'], ['name' => 'URL']);

        $profile = Profile::factory()->create(['type_id' => $url->id, 'name' => 'New URL Link Test', 'code_profile_name' => '']);
        $this->assertSame('New URL Link Test', $profile->fresh()->code_profile_name);

        $profile->update(['name' => 'Renamed link']);
        $this->assertSame('Renamed link', $profile->fresh()->code_profile_name);
    }

    #[Test]
    public function other_profile_types_keep_their_own_code_profile_name(): void
    {
        $plant = EquipmentType::query()->firstOrCreate(['slag' => 'plant'], ['name' => 'Plant']);

        $profile = Profile::factory()->create(['type_id' => $plant->id, 'name' => 'Excavator', 'code_profile_name' => 'Site 4 digger']);
        $profile->update(['name' => 'Big excavator']);

        $this->assertSame('Site 4 digger', $profile->fresh()->code_profile_name);
    }
}
