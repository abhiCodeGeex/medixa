<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Filament\Portal\Resources\Profiles\Pages\EditProfile;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Profile 1933: five web link buttons saved with no URL, so the scanned page (like legacy)
 * drew none of them and the client saw "web links not showing". The editor now refuses a
 * button without a URL instead of saving it silently.
 */
class WeblinkUrlRequiredTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'weblink-url@yopmail.com',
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
            'code_profile_name' => 'Weblink check',
        ]);
    }

    public function test_a_button_without_a_url_is_refused(): void
    {
        Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->callAction(TestAction::make('add')->schemaComponent('weblinks'), [
                'link_button' => true,
                'link_button_text' => 'Site Induction',
                'link_button_url' => '',
                'link_button_align' => 'left',
                'link_button_color' => '#007A01',
            ])
            ->assertHasActionErrors(['link_button_url' => 'required']);
    }

    public function test_a_button_with_a_url_is_added(): void
    {
        Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->callAction(TestAction::make('add')->schemaComponent('weblinks'), [
                'link_button' => true,
                'link_button_text' => 'Site Induction',
                'link_button_url' => 'https://example.test/induction',
                'link_button_align' => 'left',
                'link_button_color' => '#007A01',
            ])
            ->assertHasNoActionErrors();
    }
}
