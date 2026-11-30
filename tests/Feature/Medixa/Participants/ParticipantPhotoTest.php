<?php

namespace Tests\Feature\Medixa\Participants;

use App\Models\Medixa\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ParticipantPhotoTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function managedParticipant(): array
    {
        $owner = $this->careUser();
        $participant = $this->participantFor($owner, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);

        return [$owner, $participant];
    }

    private function upload(User $user, Participant $participant, ?UploadedFile $file = null)
    {
        return $this->actingAs($user)->post(route('medixa.participants.photo.update', $participant), [
            'photo' => $file ?? UploadedFile::fake()->image('me.jpg', 1200, 900),
        ]);
    }

    public function test_manager_uploads_and_replaces_photo(): void
    {
        [$owner, $participant] = $this->managedParticipant();

        $this->upload($owner, $participant)->assertRedirect(route('medixa.participants.edit', $participant));

        $first = $participant->fresh()->photo_path;
        $this->assertNotNull($first);
        $this->assertStringStartsWith('medixa/participants/'.$participant->id.'/photo-', $first);
        Storage::disk('local')->assertExists($first);
        Storage::disk('public')->assertMissing($first);

        // Resized to max 600px.
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($first));
        $this->assertLessThanOrEqual(600, max($width, $height));

        $this->assertDatabaseHas('medixa_access_logs', [
            'participant_id' => $participant->id, 'action' => 'participant_updated', 'detail' => 'Photo updated',
        ]);

        $this->upload($owner, $participant, UploadedFile::fake()->image('new.png', 300, 300))->assertRedirect();

        $second = $participant->fresh()->photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertExists($second);
        Storage::disk('local')->assertMissing($first);
    }

    public function test_non_manager_cannot_upload_or_remove(): void
    {
        [$owner, $participant] = $this->managedParticipant();
        $this->upload($owner, $participant);
        $path = $participant->fresh()->photo_path;

        $viewer = $this->userWithLevel($participant, 1);
        $outsider = $this->careUser();

        $this->upload($viewer, $participant)->assertForbidden();
        $this->upload($outsider, $participant)->assertForbidden();
        $this->actingAs($viewer)->delete(route('medixa.participants.photo.destroy', $participant))->assertForbidden();

        $this->assertSame($path, $participant->fresh()->photo_path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_photo_is_served_to_users_with_access_only(): void
    {
        [$owner, $participant] = $this->managedParticipant();
        $this->upload($owner, $participant);
        $url = route('medixa.participants.photo.show', $participant);

        $viewer = $this->userWithLevel($participant, 1);
        $response = $this->actingAs($viewer)->get($url);
        $response->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));

        $this->actingAs($this->careUser())->get($url)->assertForbidden();

        auth()->logout();
        $this->get($url)->assertRedirect();
        $this->assertGuest();
    }

    public function test_public_scan_photo_requires_active_id_and_public_view(): void
    {
        [$owner, $participant] = $this->managedParticipant();
        $this->upload($owner, $participant);
        auth()->logout();

        config(['medixa.public_emergency_view' => true]);
        $url = route('medixa.scan.photo', $participant->scan_token);

        $response = $this->get($url);
        $response->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));

        // Guest scan page shows the photo instead of the initial.
        $this->get('/m/'.$participant->scan_token)->assertOk()->assertSee($url, false);

        config(['medixa.public_emergency_view' => false]);
        $this->get($url)->assertNotFound();
        $this->get('/m/'.$participant->scan_token)->assertOk()->assertDontSee($url, false);

        config(['medixa.public_emergency_view' => true]);
        $participant->update(['id_active' => false]);
        $this->get($url)->assertNotFound();

        $this->get(route('medixa.scan.photo', str_repeat('x', 40)))->assertNotFound();
    }

    public function test_non_image_is_rejected(): void
    {
        [$owner, $participant] = $this->managedParticipant();

        $this->from(route('medixa.participants.edit', $participant))
            ->upload($owner, $participant, UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
            ->assertSessionHasErrors('photo');

        $this->upload($owner, $participant, UploadedFile::fake()->image('huge.jpg')->size(6000))
            ->assertSessionHasErrors('photo');

        $this->assertNull($participant->fresh()->photo_path);
    }

    public function test_remove_deletes_file_and_clears_column(): void
    {
        [$owner, $participant] = $this->managedParticipant();
        $this->upload($owner, $participant);
        $path = $participant->fresh()->photo_path;

        $this->actingAs($owner)->delete(route('medixa.participants.photo.destroy', $participant))
            ->assertRedirect(route('medixa.participants.edit', $participant));

        $this->assertNull($participant->fresh()->photo_path);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('medixa_access_logs', [
            'participant_id' => $participant->id, 'action' => 'participant_updated', 'detail' => 'Photo removed',
        ]);
    }

    public function test_pages_show_photo_or_initials(): void
    {
        [$owner, $participant] = $this->managedParticipant();

        $this->actingAs($owner)->get(route('medixa.participants.show', $participant))->assertOk()->assertSee('JN');

        $this->upload($owner, $participant);
        $photoUrl = $participant->fresh()->photoUrl();

        $this->get(route('medixa.participants.show', $participant))->assertOk()->assertSee($photoUrl, false);
        $this->get(route('medixa.participants.index'))->assertOk()->assertSee($photoUrl, false);
        $this->get(route('medixa.participants.edit', $participant))->assertOk()->assertSee('Remove photo');
        $this->get(route('medixa.devices.card', $participant))->assertOk()->assertSee($photoUrl, false);
    }
}
