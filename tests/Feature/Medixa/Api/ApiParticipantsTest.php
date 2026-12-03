<?php

namespace Tests\Feature\Medixa\Api;

use App\Events\Medixa\CareNoteAdded;
use App\Events\Medixa\ParticipantScanned;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Notifications\Medixa\ParticipantAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ApiParticipantsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['medixa.two_factor_required_from_level' => 0]);
    }

    public function test_list_shows_only_accessible_participants_and_searches(): void
    {
        $mine = $this->participantFor(null, ['first_name' => 'Alice', 'last_name' => 'Nguyen']);
        $also = $this->participantFor(null, ['first_name' => 'Bob', 'last_name' => 'Smith']);
        $this->participantFor(null, ['first_name' => 'Hidden', 'last_name' => 'Person']);
        $user = $this->userWithLevel($mine, 2);
        $this->grant($user, $also, 1);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/participants')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alice Nguyen')
            ->assertJsonPath('data.0.level', 2)
            ->assertJsonPath('data.1.level', 1)
            ->assertJsonMissing(['name' => 'Hidden Person']);

        $this->getJson('/api/v1/participants?q=smi')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $also->id);
    }

    public function test_detail_shows_only_viewable_sections_and_logs_view(): void
    {
        $participant = $this->participantFor();
        $participant->section('allergies')->update(['data' => ['allergies' => 'Peanuts', 'adrenaline_autoinjector' => true]]);
        $participant->section('medical')->update(['permissions' => [1 => []]]);
        $family = $this->userWithLevel($participant, 1);

        Sanctum::actingAs($family);

        $response = $this->getJson("/api/v1/participants/{$participant->id}")->assertOk()
            ->assertJsonPath('data.id', $participant->id)
            ->assertJsonMissingPath('data.scan_token');

        $sections = collect($response->json('data.sections'))->keyBy('key');
        $this->assertFalse($sections->has('medical'));
        $this->assertSame(['view'], $sections['allergies']['actions']);
        $fields = collect($sections['allergies']['fields'])->keyBy('name');
        $this->assertSame('Peanuts', $fields['allergies']['value']);
        $this->assertSame('Yes', $fields['adrenaline_autoinjector']['display']);

        $this->assertTrue(AccessLog::query()->where('participant_id', $participant->id)->where('action', 'view')->where('method', 'app')->where('user_id', $family->id)->exists());
    }

    public function test_outsider_gets_403_on_detail(): void
    {
        $participant = $this->participantFor();
        Sanctum::actingAs($this->careUser());

        $this->getJson("/api/v1/participants/{$participant->id}")->assertForbidden();
        $this->getJson("/api/v1/participants/{$participant->id}/care-notes")->assertForbidden();
    }

    public function test_scan_by_url_and_token(): void
    {
        Event::fake([ParticipantScanned::class]);
        $participant = $this->participantFor();
        $worker = $this->userWithLevel($participant, 2);
        Sanctum::actingAs($worker);

        $this->postJson('/api/v1/scan', ['url' => $participant->scanUrl().'?t=nfc'])->assertOk()
            ->assertJsonPath('participant_id', $participant->id)
            ->assertJsonPath('source', 'nfc');

        $this->postJson('/api/v1/scan', ['token' => $participant->scan_token])->assertOk()->assertJsonPath('participant_id', $participant->id);

        $this->assertSame(2, AccessLog::query()->where('participant_id', $participant->id)->where('action', 'scan')->where('method', 'app')->count());
        Event::assertDispatched(ParticipantScanned::class, fn (ParticipantScanned $e) => $e->method === 'app' && $e->user->is($worker) && $e->participant->is($participant));
    }

    public function test_scan_by_short_link_from_a_qr_code_or_wristband(): void
    {
        Event::fake([ParticipantScanned::class]);
        $participant = $this->participantFor();
        $participant->forceFill(['qr_short_url' => 'https://s.test/QRCODE1', 'nfc_short_url' => 'https://s.test/NFCTAG1'])->saveQuietly();
        Sanctum::actingAs($this->userWithLevel($participant, 2));

        $this->postJson('/api/v1/scan', ['url' => 'https://s.test/QRCODE1'])->assertOk()
            ->assertJsonPath('participant_id', $participant->id)->assertJsonPath('source', 'qr');
        $this->postJson('/api/v1/scan', ['url' => 'https://s.test/NFCTAG1'])->assertOk()
            ->assertJsonPath('participant_id', $participant->id)->assertJsonPath('source', 'nfc');
        $this->postJson('/api/v1/scan', ['url' => 'https://s.test/UNKNOWN'])->assertNotFound()->assertJsonPath('error', 'unknown_id');
    }

    public function test_scan_unknown_inactive_and_no_access(): void
    {
        Event::fake([ParticipantScanned::class]);
        $participant = $this->participantFor();
        $inactive = $this->participantFor(null, ['id_active' => false]);
        $user = $this->userWithLevel($inactive, 2);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/scan', ['token' => 'doesnotexist123'])->assertNotFound()->assertJsonPath('error', 'unknown_id');
        $this->postJson('/api/v1/scan', ['token' => $inactive->scan_token])->assertNotFound()->assertJsonPath('error', 'id_inactive');
        $this->postJson('/api/v1/scan', ['url' => $participant->scanUrl()])->assertForbidden()->assertJsonPath('error', 'no_access');
        $this->postJson('/api/v1/scan', [])->assertStatus(422);

        Event::assertNotDispatched(ParticipantScanned::class);
        $this->assertSame(0, AccessLog::query()->where('action', 'scan')->count());
    }

    public function test_care_notes_view_and_create_permissions(): void
    {
        Event::fake([CareNoteAdded::class]);
        $participant = $this->participantFor();
        CareNote::query()->create(['participant_id' => $participant->id, 'user_id' => $participant->owner_user_id, 'category' => 'health', 'body' => 'Had lunch']);
        $family = $this->userWithLevel($participant, 1);
        $worker = $this->userWithLevel($participant, 2);

        Sanctum::actingAs($family);
        $this->getJson("/api/v1/participants/{$participant->id}/care-notes")->assertOk()
            ->assertJsonPath('data.0.body', 'Had lunch')
            ->assertJsonPath('can_create', false);
        $this->postJson("/api/v1/participants/{$participant->id}/care-notes", ['category' => 'general', 'body' => 'x'])->assertForbidden();

        Sanctum::actingAs($worker);
        $this->postJson("/api/v1/participants/{$participant->id}/care-notes", ['category' => 'nope', 'body' => 'x'])->assertStatus(422);
        $this->postJson("/api/v1/participants/{$participant->id}/care-notes", ['category' => 'incident', 'body' => 'Fell over'])
            ->assertCreated()->assertJsonPath('data.body', 'Fell over')->assertJsonPath('data.author.id', $worker->id);

        $this->assertSame(2, CareNote::query()->count());
        Event::assertDispatched(CareNoteAdded::class, fn (CareNoteAdded $e) => $e->note->body === 'Fell over');
    }

    public function test_alerts_list_and_mark_read(): void
    {
        $user = $this->careUser();
        $user->notify(new ParticipantAlert('scan', 'Alice was scanned', 'By Bob', 1, 'https://example.test/x'));
        Sanctum::actingAs($user);

        $id = $this->getJson('/api/v1/alerts')->assertOk()
            ->assertJsonPath('data.0.title', 'Alice was scanned')
            ->assertJsonPath('data.0.read', false)
            ->assertJsonPath('unread_count', 1)
            ->json('data.0.id');

        $this->postJson("/api/v1/alerts/{$id}/read")->assertOk()->assertJsonPath('data.read', true);
        $this->assertSame(0, $user->unreadNotifications()->count());

        Sanctum::actingAs(User::factory()->portal()->create());
        $this->postJson("/api/v1/alerts/{$id}/read")->assertNotFound();
    }

    public function test_photo_endpoint_requires_access(): void
    {
        $participant = $this->participantFor();
        Sanctum::actingAs($this->careUser());
        $this->getJson("/api/v1/participants/{$participant->id}/photo")->assertForbidden();

        Sanctum::actingAs(Participant::query()->find($participant->id)->owner);
        $this->getJson("/api/v1/participants/{$participant->id}/photo")->assertNotFound();
    }
}
