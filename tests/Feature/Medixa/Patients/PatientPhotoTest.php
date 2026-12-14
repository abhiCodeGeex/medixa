<?php

namespace Tests\Feature\Medixa\Patients;

use App\Models\Medixa\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class PatientPhotoTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function managedPatient(): array
    {
        $owner = $this->careUser();
        $patient = $this->patientFor($owner, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);

        return [$owner, $patient];
    }

    private function upload(User $user, Patient $patient, ?UploadedFile $file = null)
    {
        return $this->actingAs($user)->post(route('medixa.patients.photo.update', $patient), [
            'photo' => $file ?? UploadedFile::fake()->image('me.jpg', 1200, 900),
        ]);
    }

    public function test_manager_uploads_and_replaces_photo(): void
    {
        [$owner, $patient] = $this->managedPatient();

        $this->upload($owner, $patient)->assertRedirect(route('medixa.patients.edit', $patient));

        $first = $patient->fresh()->photo_path;
        $this->assertNotNull($first);
        $this->assertStringStartsWith('medixa/patients/'.$patient->id.'/photo-', $first);
        Storage::disk('local')->assertExists($first);
        Storage::disk('public')->assertMissing($first);

        // Resized to max 600px.
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($first));
        $this->assertLessThanOrEqual(600, max($width, $height));

        $this->assertDatabaseHas('medixa_access_logs', [
            'patient_id' => $patient->id, 'action' => 'patient_updated', 'detail' => 'Photo updated',
        ]);

        $this->upload($owner, $patient, UploadedFile::fake()->image('new.png', 300, 300))->assertRedirect();

        $second = $patient->fresh()->photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertExists($second);
        Storage::disk('local')->assertMissing($first);
    }

    public function test_non_manager_cannot_upload_or_remove(): void
    {
        [$owner, $patient] = $this->managedPatient();
        $this->upload($owner, $patient);
        $path = $patient->fresh()->photo_path;

        $viewer = $this->userWithLevel($patient, 1);
        $outsider = $this->careUser();

        $this->upload($viewer, $patient)->assertForbidden();
        $this->upload($outsider, $patient)->assertForbidden();
        $this->actingAs($viewer)->delete(route('medixa.patients.photo.destroy', $patient))->assertForbidden();

        $this->assertSame($path, $patient->fresh()->photo_path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_photo_is_served_to_users_with_access_only(): void
    {
        [$owner, $patient] = $this->managedPatient();
        $this->upload($owner, $patient);
        $url = route('medixa.patients.photo.show', $patient);

        $viewer = $this->userWithLevel($patient, 1);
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
        [$owner, $patient] = $this->managedPatient();
        $this->upload($owner, $patient);
        auth()->logout();

        config(['medixa.public_emergency_view' => true]);
        $url = route('medixa.scan.photo', $patient->scan_token);

        $response = $this->get($url);
        $response->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));

        // Guest scan page shows the photo instead of the initial.
        $this->get('/m/'.$patient->scan_token)->assertOk()->assertSee($url, false);

        config(['medixa.public_emergency_view' => false]);
        $this->get($url)->assertNotFound();
        $this->get('/m/'.$patient->scan_token)->assertOk()->assertDontSee($url, false);

        config(['medixa.public_emergency_view' => true]);
        $patient->update(['id_active' => false]);
        $this->get($url)->assertNotFound();

        $this->get(route('medixa.scan.photo', str_repeat('x', 40)))->assertNotFound();
    }

    public function test_non_image_is_rejected(): void
    {
        [$owner, $patient] = $this->managedPatient();

        $this->from(route('medixa.patients.edit', $patient))
            ->upload($owner, $patient, UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
            ->assertSessionHasErrors('photo');

        $this->upload($owner, $patient, UploadedFile::fake()->image('huge.jpg')->size(6000))
            ->assertSessionHasErrors('photo');

        $this->assertNull($patient->fresh()->photo_path);
    }

    public function test_remove_deletes_file_and_clears_column(): void
    {
        [$owner, $patient] = $this->managedPatient();
        $this->upload($owner, $patient);
        $path = $patient->fresh()->photo_path;

        $this->actingAs($owner)->delete(route('medixa.patients.photo.destroy', $patient))
            ->assertRedirect(route('medixa.patients.edit', $patient));

        $this->assertNull($patient->fresh()->photo_path);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('medixa_access_logs', [
            'patient_id' => $patient->id, 'action' => 'patient_updated', 'detail' => 'Photo removed',
        ]);
    }

    public function test_pages_show_photo_or_initials(): void
    {
        [$owner, $patient] = $this->managedPatient();

        $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertOk()->assertSee('JN');

        $this->upload($owner, $patient);
        $photoUrl = $patient->fresh()->photoUrl();

        $this->get(route('medixa.patients.show', $patient))->assertOk()->assertSee($photoUrl, false);
        $this->get(route('medixa.patients.index'))->assertOk()->assertSee($photoUrl, false);
        $this->get(route('medixa.patients.edit', $patient))->assertOk()->assertSee('Remove photo');
        $this->get(route('medixa.devices.card', $patient))->assertOk()->assertSee($photoUrl, false);
    }
}
