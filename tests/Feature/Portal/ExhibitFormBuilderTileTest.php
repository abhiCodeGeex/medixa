<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\FormBuilderQuestion;
use App\Models\Logo;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Legacy exhibit/edit.php: the Form Builder is tile 12 of the drag-ordered sections. Last
 * in the order (the default) it sits beside the phone; dragged in among the sections it is
 * one of them, and exhibit_mobile.php draws the form at that same position. The rebuild
 * had no tile 12 at all, so the panel was pinned beside the phone and the public form was
 * pinned after every section - a client's "the Form Builder should be movable" report.
 */
class ExhibitFormBuilderTileTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private ClientUser $member;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([VerifyCsrfToken::class, PreventRequestForgery::class]);

        $this->client = Client::factory()->create(['url' => 'tile-order-co']);

        $this->member = ClientUser::factory()->primary()->create([
            'client_id' => $this->client->id,
            'email' => 'tile-order@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $this->member->refresh();

        $type = EquipmentType::query()->updateOrCreate(['slag' => 'exhibit'], ['name' => 'Exhibit']);

        $this->profile = Profile::factory()->create([
            'client_id' => $this->client->id,
            'user_id' => $this->member->id,
            'type_id' => $type->id,
            'code_profile_name' => 'Stand 14',
            'update_or_not' => true,
            'form_id' => 1,
            'form_active' => true,
            'form_is_enable' => true,
            'tiles_order' => '',
        ]);

        Logo::query()->create([
            'client_id' => $this->client->id,
            'profile_id' => $this->profile->id,
            'logo_name' => 'profiles/logos/stand14.png',
            'is_temp' => false,
        ]);

        FormBuilderQuestion::query()->create([
            'question_id' => 1,
            'profile_id' => $this->profile->id,
            'form_id' => 1,
            'question_type_id' => 1,
            'question_text' => 'Any feedback?',
            'question_order' => 1,
        ]);
    }

    public function test_the_form_builder_is_an_exhibit_tile_that_defaults_to_last(): void
    {
        $order = $this->profile->mobileTileOrder();

        $this->assertContains(12, $order);
        $this->assertSame(12, end($order), 'legacy default order ends with the Form Builder');
    }

    public function test_the_movable_sections_are_exactly_legacys(): void
    {
        // exhibit/edit.php $tiles_order_ori and voc/edit.php: every `div.sortables`, in
        // legacy's default order. The phone preview was never one of them.
        $this->assertSame(
            [1, 2, 3, 4, 5, 6, 11, 17, 14, 15, 16, 7, 8, 9, 10, 12],
            array_keys(Profile::mobileTileLabels('exhibit')),
        );
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8], array_keys(Profile::mobileTileLabels('voc')));
        $this->assertSame([], Profile::mobileTileLabels('location'));

        $this->assertSame(12, Profile::formBuilderTileId('exhibit'));
        $this->assertSame(8, Profile::formBuilderTileId('voc'));
        $this->assertNull(Profile::formBuilderTileId('survey'));
    }

    public function test_the_editor_gives_handles_to_legacys_sections_and_never_the_phone(): void
    {
        $this->actingAsOwner();

        $html = $this->get('/portal/profiles/'.$this->profile->id.'/edit')->assertOk()->getContent();

        preg_match_all('/class="[^"]*\bsl-sortable-tile\b[^"]*"[^>]*data-tile-id="(\d+)"/', $html, $m);
        $ids = array_map('intval', $m[1]);
        sort($ids);

        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 14, 15, 16, 17], $ids);
        $this->assertDoesNotMatchRegularExpression('/sl-sortable-tile[^>]*>\s*<section class="iphone-preview/', $html);
    }

    public function test_an_order_saved_before_the_tile_existed_still_draws_the_form_last(): void
    {
        $this->profile->update(['tiles_order' => '4,1,2']);

        $order = $this->profile->fresh()->mobileTileOrder();

        $this->assertSame([4, 1, 2], array_slice($order, 0, 3), 'the saved order leads');
        $this->assertSame(12, end($order));
    }

    public function test_in_sections_means_present_and_not_last(): void
    {
        $this->assertFalse(Profile::formBuilderTileInSections(''));
        $this->assertFalse(Profile::formBuilderTileInSections('1,2,3,12'));
        $this->assertFalse(Profile::formBuilderTileInSections('1,2,3'));
        $this->assertTrue(Profile::formBuilderTileInSections('1,12,2,3'));
        $this->assertTrue(Profile::formBuilderTileInSections('12,1'));
    }

    public function test_the_scanned_page_draws_the_form_where_the_editor_put_it(): void
    {
        $url = '/'.$this->client->url.'/'.$this->profile->id;

        // Default: sections first, form after them (legacy's "12 last").
        $this->get($url)
            ->assertOk()
            ->assertSeeInOrder(['class="logo-row"', 'class="frm_builder"'], false);

        $this->profile->update(['tiles_order' => '12,1,2,3,4,5,6,11,17,14,15,16,7,8,9,10']);

        $this->get($url)
            ->assertOk()
            ->assertSeeInOrder(['class="frm_builder"', 'class="logo-row"'], false);
    }

    public function test_the_scanned_form_is_drawn_exactly_once(): void
    {
        $url = '/'.$this->client->url.'/'.$this->profile->id;

        foreach (['', '12,1,2', '1,2,12'] as $order) {
            $this->profile->update(['tiles_order' => $order]);

            $html = $this->get($url)->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, 'class="frm_builder"'), "order [$order]");
        }
    }

    public function test_the_editor_shows_the_panel_beside_the_phone_while_it_is_last(): void
    {
        $this->actingAsOwner();

        $html = $this->get('/portal/profiles/'.$this->profile->id.'/edit')->assertOk()->getContent();

        $this->assertStringContainsString(self::SIDEBAR_WRAPPER, $html);
        $this->assertSame(1, substr_count($html, 'data-tile-id="12"'), 'the panel is rendered once');
        $this->assertStringContainsString('sl-form-builder-panel', $html);
    }

    /** The wrapper the sidebar include renders; the drag script merely names it in a selector. */
    private const SIDEBAR_WRAPPER = 'class="sl-sortable-tile sl-form-builder-tile sl-form-builder-tile--sidebar"';

    public function test_the_editor_shows_the_panel_among_the_sections_once_it_is_not_last(): void
    {
        $this->actingAsOwner();
        $this->profile->update(['tiles_order' => '1,2,12,3,4,5,6,11,17,14,15,16,7,8,9,10']);

        $html = $this->get('/portal/profiles/'.$this->profile->id.'/edit')->assertOk()->getContent();

        $this->assertStringNotContainsString(self::SIDEBAR_WRAPPER, $html);
        $this->assertSame(1, substr_count($html, 'data-tile-id="12"'), 'the panel is rendered once');
        $this->assertStringContainsString('sl-form-builder-panel', $html);

        // Rendered inside the left column's grid of sections (the drag script orders them
        // visually from tiles_order; in the HTML the tile follows Pictures #2), not in the
        // right column beside the phone, which the page emits before the left one.
        $this->assertSeeInOrderOnHtml($html, [
            '<section class="add-form-right',
            '<section class="add-form-left',
            'data-tile-id="16"',
            'data-tile-id="12"',
        ]);
    }

    private function actingAsOwner(): void
    {
        $user = User::query()->findOrFail($this->member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);

        $this->actingAs($user);
    }

    /**
     * @param  list<string>  $needles
     */
    private function assertSeeInOrderOnHtml(string $html, array $needles): void
    {
        $offset = 0;

        foreach ($needles as $needle) {
            $at = strpos($html, $needle, $offset);

            $this->assertNotFalse($at, "[$needle] missing after offset $offset");

            $offset = $at + strlen($needle);
        }
    }
}
