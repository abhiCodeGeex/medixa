<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Filament\Portal\Resources\Profiles\Pages\EditProfile;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\FormBuilderLibrary;
use App\Models\Profile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Use an existing form" on a big account (safescan@hia.com.au: ~2,000 profiles with forms,
 * ~3,500 library forms). The modal used to load every row into public properties - carried
 * in every request the editor made afterwards - and render them all at once, so it was slow
 * to open and "My library" could time out. It now shows one searchable page at a time and
 * keeps nothing between requests.
 */
class ExistingFormModalPagingTest extends TestCase
{
    use RefreshDatabase;

    private const PROFILES = 60;

    private const LIBRARY = 40;

    private Profile $profile;

    private ClientUser $member;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->create();

        $this->member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'existing-forms@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $this->member->refresh();

        $user = User::query()->findOrFail($this->member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);
        $this->actingAs($user);
        Filament::setCurrentPanel('portal');

        $type = EquipmentType::query()->updateOrCreate(['slag' => 'location'], ['name' => 'Location']);

        $this->profile = Profile::factory()->create([
            'client_id' => $client->id,
            'user_id' => $this->member->id,
            'type_id' => $type->id,
            'code_profile_name' => 'Editing this one',
            'form_id' => 0,
        ]);

        for ($i = 1; $i <= self::PROFILES; $i++) {
            Profile::factory()->create([
                'client_id' => $client->id,
                'user_id' => $this->member->id,
                'type_id' => $type->id,
                'code_profile_name' => 'Site '.$i,
                'form_id' => 1000 + $i,
                'form_title' => sprintf('Induction %03d', $i),
            ]);
        }

        for ($i = 1; $i <= self::LIBRARY; $i++) {
            FormBuilderLibrary::query()->create([
                'form_builder_library_id' => $i,
                'user_id' => $this->member->id,
                'form_id' => 5000 + $i,
                'form_title' => sprintf('Checklist %03d', $i),
                'is_deleted' => false,
                'is_deleted_from_library' => false,
            ]);
        }
    }

    public function test_the_lists_are_not_kept_on_the_component(): void
    {
        $component = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->call('openExistingFormModal');

        foreach (['existingFormProfiles', 'existingLibraryForms', 'otherAccountLibraryForms'] as $gone) {
            $this->assertArrayNotHasKey($gone, $component->instance()->all(), "$gone must not ride in the snapshot");
        }

        $this->assertStringNotContainsString('Induction 001', json_encode($component->snapshot));
    }

    public function test_existing_profiles_show_one_page_of_25_with_a_pager(): void
    {
        $component = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->call('openExistingFormModal');

        $listing = $component->instance()->existingFormListing();

        $this->assertSame(self::PROFILES, $listing['total']);
        $this->assertCount(25, $listing['rows']);
        $this->assertSame(3, $listing['pages']);
        // Newest first, as before.
        $this->assertSame(sprintf('Induction %03d', self::PROFILES), $listing['rows'][0]['form_title']);

        $component->assertSee('1–25 of 60')->assertSee('Page 1 of 3');

        $component->call('goToExistingFormPage', 3);
        $last = $component->instance()->existingFormListing();
        $this->assertCount(10, $last['rows']);
        $this->assertSame(51, $last['from']);
        $component->assertSee('51–60 of 60');
    }

    public function test_search_narrows_the_list_and_resets_the_page(): void
    {
        $component = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->call('openExistingFormModal')
            ->call('goToExistingFormPage', 2)
            ->set('existingFormSearch', 'Induction 04');

        $this->assertSame(1, $component->get('existingFormPage'));

        $listing = $component->instance()->existingFormListing();
        $this->assertSame(10, $listing['total']);  // 040 .. 049
        $component->assertSee('Induction 045')->assertDontSee('Induction 012');

        // A profile number works too.
        $id = (int) Profile::query()->where('form_title', 'Induction 007')->value('id');
        $component->set('existingFormSearch', (string) $id);
        $this->assertContains($id, array_column($component->instance()->existingFormListing()['rows'], 'id'));
    }

    public function test_my_library_pages_and_searches_the_same_way(): void
    {
        $component = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->call('openExistingFormModal')
            ->set('existingFormSearch', 'leftover from the other tab')
            ->call('setExistingFormTab', 'library');

        $this->assertSame('', $component->get('existingFormSearch'), 'switching tab clears the search');

        $listing = $component->instance()->existingFormListing();
        $this->assertSame(self::LIBRARY, $listing['total']);
        $this->assertCount(25, $listing['rows']);
        $this->assertSame('Checklist 001', $listing['rows'][0]['form_title']);
        $component->assertSee('1–25 of 40');

        $component->set('existingFormSearch', 'Checklist 03');
        $this->assertSame(10, $component->instance()->existingFormListing()['total']);
    }

    public function test_a_deleted_library_form_drops_out_of_the_list(): void
    {
        $component = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->call('openExistingFormModal')
            ->call('setExistingFormTab', 'library')
            ->call('deleteExistingLibraryForm', 5001);

        $this->assertSame(self::LIBRARY - 1, $component->instance()->existingFormListing()['total']);
        $component->assertDontSee('Checklist 001');
    }

    public function test_a_page_past_the_end_lands_on_the_last_page(): void
    {
        $component = Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->call('openExistingFormModal')
            ->call('goToExistingFormPage', 99);

        $listing = $component->instance()->existingFormListing();
        $this->assertSame(3, $listing['page']);
        $this->assertCount(10, $listing['rows']);
    }
}
