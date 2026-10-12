<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Filament\Portal\Pages\CodeBalance;
use App\Filament\Portal\Resources\Profiles\Pages\EditProfile;
use App\Filament\Portal\Resources\Profiles\Pages\ListProfiles;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\CollectedContact;
use App\Models\Logo;
use App\Models\Profile;
use App\Models\User;
use App\Models\Weblink;
use App\Services\ProfileDraftSlotService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Legacy code/delete never destroyed a code the client had paid for: it emptied the
 * profile and put the code back on Code Balance with its expiry intact, so it could be
 * activated again. The rebuild flagged the row `deleted`, which made the code vanish from
 * every list - a client who deleted a profile with months of subscription left lost it.
 */
class DeleteCodeReturnsToBalanceTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private ClientUser $member;

    private Profile $profile;

    private Carbon $expiry;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->client = Client::factory()->create();

        $this->member = ClientUser::factory()->primary()->create([
            'client_id' => $this->client->id,
            'email' => 'delete-code@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $this->member->refresh();

        $user = User::query()->findOrFail($this->member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);
        $this->actingAs($user);
        Filament::setCurrentPanel('portal');

        $this->expiry = now()->addMonths(7)->startOfSecond();

        // A fully set-up, in-use code: content on the row, children in the tables, a file on disk.
        $this->profile = Profile::factory()->create([
            'client_id' => $this->client->id,
            'user_id' => $this->member->id,
            'code_profile_name' => 'Forklift bay 3',
            'name' => 'Forklift',
            'update_or_not' => true,
            'expired_at' => $this->expiry,
            'tiles_order' => '1,2,3',
            'analytic_key' => '',
        ]);

        Storage::disk('public')->put('profiles/logos/bay3.png', 'png');
        Logo::query()->create([
            'client_id' => $this->client->id,
            'profile_id' => $this->profile->id,
            'logo_name' => 'profiles/logos/bay3.png',
            'is_temp' => false,
        ]);
        Weblink::query()->create([
            'client_id' => $this->client->id,
            'profile_id' => $this->profile->id,
            'button_text' => 'Manual',
            'button_url' => 'https://example.test/manual',
        ]);
        CollectedContact::query()->create([
            'id_profile' => $this->profile->id,
            'name' => 'Visitor',
            'surname' => '',
            'mobile' => '',
            'email' => 'visitor@yopmail.com',
            'created_at' => now(),
        ]);
    }

    public function test_deleting_from_the_master_code_list_puts_the_code_back_on_code_balance(): void
    {
        Livewire::test(ListProfiles::class)
            ->callTableAction('delete', $this->profile)
            ->assertHasNoTableActionErrors();

        $this->assertCodeIsBlankAndOnBalance();
    }

    public function test_deleting_from_the_editor_does_the_same_and_returns_to_the_list(): void
    {
        Livewire::test(EditProfile::class, ['record' => $this->profile->id])
            ->callAction('delete')
            ->assertHasNoActionErrors()
            ->assertRedirect('/portal/profiles');

        $this->assertCodeIsBlankAndOnBalance();
    }

    public function test_an_expired_code_cannot_be_deleted(): void
    {
        $this->profile->update(['expired_at' => now()->subDay()]);

        Livewire::test(ListProfiles::class)
            ->callTableAction('delete', $this->profile);

        $fresh = $this->profile->fresh();

        $this->assertSame('Forklift bay 3', $fresh->code_profile_name);
        $this->assertTrue((bool) $fresh->update_or_not, 'an expired code must stay as it is');
        $this->assertDatabaseHas('weblink', ['profile_id' => $this->profile->id]);
    }

    public function test_the_next_new_profile_gets_the_replacement_code_never_the_deleted_number(): void
    {
        Livewire::test(ListProfiles::class)->callTableAction('delete', $this->profile);

        $slot = app(ProfileDraftSlotService::class)->availableSlotForClient((int) $this->client->id);

        $this->assertNotNull($slot);
        $this->assertNotSame((int) $this->profile->id, (int) $slot->id, 'a deleted number is never handed out again');
        $this->assertSame((int) $this->replacement()->id, (int) $slot->id);
    }

    public function test_the_deleted_codes_url_says_it_is_no_longer_active(): void
    {
        Livewire::test(ListProfiles::class)->callTableAction('delete', $this->profile);

        // Every sticker / TinyURL made for the deleted profile leads to this URL.
        $this->get('/'.$this->client->url.'/'.$this->profile->id)
            ->assertOk()
            ->assertSee('This code has expired and is no longer active.')
            ->assertDontSee('Forklift bay 3');
    }

    private function replacement(): Profile
    {
        return Profile::query()
            ->where('client_id', $this->client->id)
            ->where('id', '!=', $this->profile->id)
            ->active()
            ->openSlot()
            ->sole();
    }

    private function assertCodeIsBlankAndOnBalance(): void
    {
        // The deleted number is retired: kept (so its URL can answer), out of every list.
        $retired = Profile::query()->find($this->profile->id);
        $this->assertNotNull($retired);
        $this->assertTrue((bool) $retired->deleted, 'the deleted number is retired, never reused');

        // Its place on Code Balance is taken by a new, unused code.
        $fresh = $this->replacement();
        $this->assertFalse((bool) $fresh->deleted);
        $this->assertFalse((bool) $fresh->update_or_not, 'the replacement is an unused code');
        $this->assertSame((int) $this->profile->user_id, (int) $fresh->user_id);
        // Legacy writes type_id = 0; a schema with a foreign key on the column (this test
        // database, not live) keeps the old type instead. Either way nothing reads it.
        $typeConstrained = collect(Schema::getForeignKeys('profiles'))
            ->contains(fn (array $fk): bool => in_array('type_id', $fk['columns'] ?? [], true));
        $this->assertSame($typeConstrained ? (int) $this->profile->type_id : 0, (int) $fresh->type_id);
        $this->assertSame(0, (int) $fresh->code_purchase_id);
        $this->assertSame('', (string) $fresh->code_profile_name);
        $this->assertSame('', (string) $fresh->name);
        $this->assertSame('', (string) $fresh->tiles_order);
        $this->assertTrue(
            $this->expiry->equalTo($fresh->expired_at),
            'the expiry the client paid for must be untouched',
        );

        $this->assertDatabaseMissing('logo', ['profile_id' => $this->profile->id]);
        $this->assertDatabaseMissing('weblink', ['profile_id' => $this->profile->id]);
        $this->assertDatabaseMissing('contacts', ['id_profile' => $this->profile->id]);
        Storage::disk('public')->assertMissing('profiles/logos/bay3.png');

        // The Master Code List lists only activated profiles; Code Balance lists the rest.
        $this->assertSame(
            0,
            Profile::query()->where('client_id', $this->client->id)->claimedSlot()->count(),
        );

        Livewire::test(CodeBalance::class)
            ->assertSee((string) $fresh->id);

        // Exactly one usable code on the balance - the retired number does not count.
        $this->assertSame(
            1,
            (int) DB::table('profiles')->where('client_id', $this->client->id)->where('deleted', '0')->where('update_or_not', '0')->count(),
        );
        $this->assertSame(1, app(\App\Services\ProfileDraftSlotService::class)->slotCounts((int) $this->client->id)['open']);
    }
}
