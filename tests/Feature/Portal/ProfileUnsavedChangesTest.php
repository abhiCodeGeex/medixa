<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Filament\Portal\Resources\Profiles\Pages\EditProfile;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\FormBuilderQuestion;
use App\Models\Profile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The editor's SAVE button is driven by the server's answer to "does anything SAVE would
 * persist differ from what was last saved?" (TracksUnsavedProfileChanges). The client kept
 * reporting SAVE stuck disabled after Form Builder changes, because the old button only
 * listened for typing in the left column.
 */
class ProfileUnsavedChangesTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'unsaved-changes@yopmail.com',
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
            'code_profile_name' => 'Unsaved check',
            'form_id' => 7,
        ]);
    }

    public function test_opening_the_editor_is_clean_and_unrelated_requests_keep_it_clean(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->assertSet('profileIsDirty', false);

        // A round trip that changes nothing SAVE persists.
        $page->call('openExistingFormModal')->call('closeExistingFormModal');
        $this->assertFalse($page->instance()->profileHasUnsavedChanges());

        if (method_exists($page->instance(), 'pushPhonePreviewDraft')) {
            $page->call('pushPhonePreviewDraft');
            $this->assertFalse($page->instance()->profileHasUnsavedChanges(), 'the phone preview must not count as an edit');
        }
    }

    public function test_a_field_change_makes_it_dirty_and_saving_makes_it_clean(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->set('data.code_profile_name', 'Renamed stand');

        $this->assertTrue($page->instance()->profileHasUnsavedChanges());
        $page->assertSet('profileIsDirty', true);

        $page->call('save')->assertHasNoErrors();

        $this->assertFalse($page->instance()->profileHasUnsavedChanges(), 'SAVE goes back to disabled after saving');
        $page->assertSet('profileIsDirty', false);
    }

    public function test_form_builder_switches_count_as_changes(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->set('data.form_submission_format', 1);

        $this->assertTrue($page->instance()->profileHasUnsavedChanges());
    }

    public function test_questions_edited_in_the_form_builder_iframe_count_as_changes(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id]);

        // The iframe writes questions straight to the database, outside this component.
        FormBuilderQuestion::query()->create([
            'question_id' => 901,
            'profile_id' => $this->profile->id,
            'form_id' => 7,
            'question_type_id' => 1,
            'question_text' => 'Added in the iframe',
            'question_order' => 1,
        ]);

        $this->assertTrue($page->instance()->profileHasUnsavedChanges(), 'a draft question must arm SAVE, or it is lost on the next open');
    }

    public function test_reordering_sections_counts_as_a_change(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->set('data.tiles_order', '2,1,3,4,5,6,11,17,14,15,16,7,8,9,10,12');

        $this->assertTrue($page->instance()->profileHasUnsavedChanges());
    }

    /**
     * Profile 6582: picking new activation dates left SAVE disabled. Filament's pop-up calendar
     * fires no input/change event and kept the day client-side, so neither the page nor the
     * server heard of it. The two date fields are live now: a pick syncs at once.
     */
    public function test_the_activation_dates_sync_on_pick_and_arm_save(): void
    {
        $page = Livewire::test(EditProfile::class, ['record' => $this->profile->id]);

        $fields = $page->instance()->form->getFlatFields(withHidden: true);

        foreach (['activation_start_date', 'activation_end_date'] as $name) {
            $this->assertArrayHasKey($name, $fields, $name.' should be on the exhibit editor');
            $this->assertTrue($fields[$name]->isLive(), $name.' must be live, or a picked day never reaches the server');
        }

        $page->set('data.activation_start_date', now()->addDay()->toDateString())
            ->set('data.activation_end_date', now()->addDays(10)->toDateString());

        $this->assertTrue($page->instance()->profileHasUnsavedChanges());
        $page->assertSet('profileIsDirty', true);
    }
}
