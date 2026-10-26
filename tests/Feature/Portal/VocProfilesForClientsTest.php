<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\User;
use App\Support\LoginEntrance;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A signed-in client opening /portal/voc-dashboard gets legacy's client VOCC page (dashboard/voc:
 * their VOC profiles, Export List, expiry icons) - titled "VOCC Profiles" so it never looks like a
 * card holder's session, and listing VOC profiles only, as legacy did (survey profiles were shown
 * too).
 */
class VocProfilesForClientsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_client_sees_its_vocc_profiles_page_with_voc_profiles_only(): void
    {
        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'voc-profiles-client@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $member->refresh();
        $user = User::query()->findOrFail($member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);

        $voc = (int) EquipmentType::query()->updateOrCreate(['slag' => 'voc'], ['name' => 'VOCC'])->id;
        $survey = (int) EquipmentType::query()->updateOrCreate(['slag' => 'survey'], ['name' => 'Form/Survey'])->id;
        foreach ([[$voc, 'A-VOCC-CARD'], [$survey, 'A-SURVEY-FORM']] as [$type, $name]) {
            Profile::factory()->create([
                'client_id' => $client->id, 'user_id' => $member->id, 'type_id' => $type,
                'code_profile_name' => $name, 'name' => $name, 'deleted' => 0, 'update_or_not' => true,
            ]);
        }

        Filament::setCurrentPanel('portal');
        $this->actingAs($user->fresh())->withSession([LoginEntrance::SESSION_KEY => LoginEntrance::CLIENT]);

        $this->get('/portal/voc-dashboard')
            ->assertSuccessful()
            ->assertSee('VOCC Profiles')
            ->assertSee('VOCC profiles for your organisation.')
            ->assertDontSee('VOC and survey profiles')
            ->assertSee('A-VOCC-CARD')
            ->assertDontSee('A-SURVEY-FORM');
    }
}
