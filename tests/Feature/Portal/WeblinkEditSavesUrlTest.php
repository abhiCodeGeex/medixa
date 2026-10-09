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
 * Profile 1933: "If you add a website address and select save, the address is not saved."
 * The client's exact flow: an existing placeholder button (no URL) -> Edit web link -> type
 * the address -> Save changes -> SAVE the profile.
 */
class WeblinkEditSavesUrlTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    private Weblink $link;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'weblink-edit@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $member->refresh();

        $user = User::query()->findOrFail($member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);
        $this->actingAs($user);
        Filament::setCurrentPanel('portal');

        $type = EquipmentType::query()->updateOrCreate(['slag' => 'exhibit'], ['name' => 'Exhibit']);

        $this->profile = Profile::factory()->create([
            'client_id' => $client->id,
            'user_id' => $member->id,
            'type_id' => $type->id,
            'code_profile_name' => 'Weblink edit',
        ]);

        $this->link = Weblink::query()->create([
            'profile_id' => $this->profile->id,
            'link_button' => 1,
            'link_button_text' => 'Site Sign-in/Sign-out',
            'link_button_url' => '',
            'link_button_color' => 'fa285a',
            'link_button_align' => 'center',
        ]);
    }

    public function test_an_address_added_through_edit_web_link_is_saved(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id]);

        $key = array_key_first($page->get('data.weblinks'));
        $this->assertNotNull($key, 'the existing web link is in the form');

        $page->callAction(TestAction::make('editWeblink')->schemaComponent('weblinks')->arguments(['item' => $key]), [
            'link_button' => true,
            'link_button_text' => 'Site Sign-in/Sign-out',
            'link_button_url' => 'https://example.test/sign-in',
            'link_button_align' => 'center',
            'link_button_color' => '#fa285a',
        ])->assertHasNoActionErrors();

        $this->assertSame('https://example.test/sign-in', $page->get("data.weblinks.$key.link_button_url"), 'the form holds the new address');

        $page->call('save')->assertHasNoErrors();

        $this->assertSame('https://example.test/sign-in', (string) $this->link->fresh()->link_button_url, 'the address reached the database');
    }

    /**
     * The actual cause on 1933: ticking Form Builder "Enable" was written to the database on
     * the spot. With it on, SAVE requires a form name and a recipient, so one stray tick
     * locked every later save of the profile - and a reload did not undo it.
     */
    public function test_ticking_form_builder_enable_is_not_stored_until_save(): void
    {
        $this->profile->update(['form_is_enable' => false]);

        Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->set('data.form_is_enable', true);

        $this->assertFalse((bool) $this->profile->fresh()->form_is_enable, 'a tick alone must not reach the database');

        // Reopening the editor shows the saved state again, as legacy did.
        Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->assertSet('data.form_is_enable', false);
    }

    public function test_save_stores_form_builder_enable(): void
    {
        $this->profile->update(['form_is_enable' => false]);

        Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->set('data.form_is_enable', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue((bool) $this->profile->fresh()->form_is_enable);
    }
}
