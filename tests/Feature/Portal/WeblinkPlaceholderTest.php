<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Filament\Portal\Resources\Profiles\Pages\EditProfile;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\User;
use App\Models\Weblink;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Profile 1933: clients add web link buttons as placeholders and fill the addresses in
 * later. Legacy drew every button with "Add Button" ticked, URL or not; the rebuild hid the
 * URL-less ones (and for a day refused to save them at all).
 */
class WeblinkPlaceholderTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private Profile $exhibit;

    private Profile $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->create(['url' => 'weblink-co']);
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $this->client->id,
            'email' => 'weblink-placeholder@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $member->refresh();

        $user = User::query()->findOrFail($member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);
        $this->actingAs($user);
        Filament::setCurrentPanel('portal');

        $exhibitType = EquipmentType::query()->updateOrCreate(['slag' => 'exhibit'], ['name' => 'Exhibit']);
        $locationType = EquipmentType::query()->updateOrCreate(['slag' => 'location'], ['name' => 'Location']);

        foreach (['exhibit' => $exhibitType, 'location' => $locationType] as $name => $type) {
            $this->{$name} = Profile::factory()->create([
                'client_id' => $this->client->id,
                'user_id' => $member->id,
                'type_id' => $type->id,
                'code_profile_name' => ucfirst($name).' links',
                'protect' => false,
            ]);

            foreach ([
                ['Site Induction', ''],
                ['Safety Docs', 'example.test/docs'],
                ['Full URL', 'https://example.test/full'],
            ] as [$text, $url]) {
                Weblink::query()->create([
                    'profile_id' => $this->{$name}->id,
                    'link_button' => 1,
                    'link_button_text' => $text,
                    'link_button_url' => $url,
                    'link_button_color' => '42aad6',
                    'link_button_align' => 'left',
                ]);
            }
        }
    }

    public function test_every_ticked_button_shows_on_both_kinds_of_scan_page(): void
    {
        foreach ([$this->exhibit, $this->location] as $profile) {
            $html = $this->get('/'.$this->client->url.'/'.$profile->id)->assertOk()->getContent();

            $this->assertStringContainsString('Site Induction', $html, $profile->code_profile_name);
            $this->assertStringContainsString('Safety Docs', $html, $profile->code_profile_name);
            $this->assertStringContainsString('Full URL', $html, $profile->code_profile_name);
        }
    }

    public function test_a_placeholder_is_not_a_link_and_a_bare_address_gets_https(): void
    {
        $html = $this->get('/'.$this->client->url.'/'.$this->location->id)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<span[^>]*sl-weblink-placeholder[^>]*>Site Induction<\/span>/', $html);
        $this->assertStringContainsString('href="https://example.test/docs"', $html);
        $this->assertStringContainsString('href="https://example.test/full"', $html);
    }

    public function test_the_editor_saves_a_button_without_a_url(): void
    {
        Livewire::test(EditProfile::class, ['record' => $this->exhibit->id])
            ->callAction(TestAction::make('add')->schemaComponent('weblinks'), [
                'link_button' => true,
                'link_button_text' => 'Incident Report',
                'link_button_url' => '',
                'link_button_align' => 'left',
                'link_button_color' => '#007A01',
            ])
            ->assertHasNoActionErrors();
    }

    public function test_href_leaves_real_schemes_alone(): void
    {
        $this->assertSame('mailto:a@yopmail.com', (new Weblink(['link_button_url' => 'mailto:a@yopmail.com']))->href());
        $this->assertSame('tel:1300000000', (new Weblink(['link_button_url' => 'tel:1300000000']))->href());
        $this->assertNull((new Weblink(['link_button_url' => '  ']))->href());
    }
}
