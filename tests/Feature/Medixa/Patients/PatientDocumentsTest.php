<?php

namespace Tests\Feature\Medixa\Patients;

use App\Models\Medixa\Patient;
use App\Models\User;
use App\Services\Medixa\PatientDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class PatientDocumentsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function upload(User $user, Patient $patient, array $data)
    {
        return $this->actingAs($user)
            ->from(route('medixa.patients.show', $patient))
            ->post(route('medixa.patients.documents.store', $patient), $data);
    }

    private function stored(Patient $patient): array
    {
        return (array) ($patient->fresh()->section('details')->data['documents'] ?? []);
    }

    private function documents(Patient $patient): array
    {
        return app(PatientDocuments::class)->list($patient->fresh());
    }

    public function test_owner_uploads_documents_listed_newest_first_and_downloadable(): void
    {
        $owner = $this->owner(['name' => 'Olivia Owner']);
        $patient = $this->patientFor($owner);

        $this->travelTo(now()->subDay());
        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'), 'name' => 'Care plan'])
            ->assertRedirect(route('medixa.patients.show', $patient).'#documents')
            ->assertSessionHas('status');
        $this->travelBack();

        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('letter.docx', 20), 'name' => 'GP letter'])
            ->assertRedirect(route('medixa.patients.show', $patient).'#documents');

        $docs = $this->documents($patient);
        $this->assertCount(2, $docs);
        $this->assertSame(['GP letter', 'Care plan'], array_column($docs, 'name'));
        $this->assertSame('letter.docx', $docs[0]['file_name']);
        $this->assertSame(1, $docs[0]['index']);
        $this->assertSame('Olivia Owner', $docs[0]['uploaded_by']);
        $this->assertNotNull($docs[0]['uploaded_at']);
        $this->assertTrue($docs[0]['uploaded_at']->isToday());
        $this->assertSame(100 * 1024, $docs[1]['size']);
        $this->assertSame('application/pdf', $docs[1]['mime']);

        $raw = $this->stored($patient)[0];
        $this->assertSame($owner->id, $raw['uploaded_by_id']);
        $this->assertSame('plan.pdf', $raw['name']);
        Storage::disk('local')->assertExists($raw['path']);

        $this->actingAs($owner)->get($docs[1]['url'])->assertOk()->assertDownload('plan.pdf');

        $this->assertDatabaseHas('medixa_access_logs', [
            'patient_id' => $patient->id, 'action' => 'edit_section', 'section_key' => 'details', 'detail' => 'Document added: Care plan',
        ]);

        // The section display / download keep working with the extra keys.
        $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertOk();
    }

    public function test_name_defaults_to_file_name_without_extension(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('discharge-summary.pdf', 10)])->assertRedirect();

        $this->assertSame('discharge-summary', $this->documents($patient)[0]['name']);
    }

    public function test_user_with_edit_profile_may_upload_and_delete(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $doctor = $this->userOf($owner, 'doctor', true, [$patient], ['name' => 'Dr Dee']);

        $this->upload($doctor, $patient, ['file' => UploadedFile::fake()->create('script.pdf', 5), 'name' => 'Script'])
            ->assertRedirect();
        $this->assertSame('Dr Dee', $this->documents($patient)[0]['uploaded_by']);

        $this->actingAs($doctor)->delete(route('medixa.patients.documents.destroy', [$patient, 0]))->assertRedirect();
        $this->assertSame([], $this->documents($patient));
    }

    public function test_users_without_edit_or_access_are_forbidden(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $carer = $this->userOf($owner, 'carer', false, [$patient]);
        $unassigned = $this->userOf($owner, 'doctor', true);
        $otherOwner = $this->owner();
        $file = fn () => ['file' => UploadedFile::fake()->create('x.pdf', 5)];

        $this->post(route('medixa.patients.documents.store', $patient), $file())->assertRedirect(route('medixa.login')); // guest
        $this->upload($carer, $patient, $file())->assertForbidden();
        $this->upload($unassigned, $patient, $file())->assertForbidden();
        $this->upload($otherOwner, $patient, $file())->assertForbidden();

        $this->upload($owner, $patient, $file())->assertRedirect();
        $this->actingAs($carer)->delete(route('medixa.patients.documents.destroy', [$patient, 0]))->assertForbidden();
        $this->actingAs($otherOwner)->delete(route('medixa.patients.documents.destroy', [$patient, 0]))->assertForbidden();
        $this->assertCount(1, $this->stored($patient));
    }

    public function test_delete_removes_file_and_entry(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('a.pdf', 5), 'name' => 'A']);
        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('b.pdf', 5), 'name' => 'B']);
        [$a, $b] = $this->stored($patient);

        $this->actingAs($owner)->from(route('medixa.patients.show', $patient))
            ->delete(route('medixa.patients.documents.destroy', [$patient, 0]))
            ->assertRedirect(route('medixa.patients.show', $patient).'#documents')
            ->assertSessionHas('status', 'Document deleted.');

        Storage::disk('local')->assertMissing($a['path']);
        Storage::disk('local')->assertExists($b['path']);
        $stored = $this->stored($patient);
        $this->assertCount(1, $stored);
        $this->assertSame('B', $stored[0]['title']);
        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'detail' => 'Document removed: A']);

        $this->actingAs($owner)->delete(route('medixa.patients.documents.destroy', [$patient, 5]))->assertNotFound();
    }

    public function test_validation_errors(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->upload($owner, $patient, [])->assertSessionHasErrors('file');
        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('virus.exe', 5)])->assertSessionHasErrors('file');
        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('huge.pdf', 20481)])->assertSessionHasErrors('file');
        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('ok.pdf', 5), 'name' => str_repeat('n', 121)])
            ->assertSessionHasErrors('name');

        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('sheet.xlsx', 5)])->assertSessionHasNoErrors();
        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('photo.webp', 5, 'image/webp')])->assertSessionHasNoErrors();
        $this->assertCount(2, $this->stored($patient));
    }

    public function test_legacy_entries_without_metadata_are_listed(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        Storage::disk('local')->put('medixa/patients/'.$patient->id.'/old.pdf', 'old');
        Storage::disk('local')->put('medixa/patients/'.$patient->id.'/older.png', 'older');
        $patient->section('details')->update(['data' => ['documents' => [
            ['name' => 'older.png', 'path' => 'medixa/patients/'.$patient->id.'/older.png', 'size' => 5],
            ['name' => 'old.pdf', 'path' => 'medixa/patients/'.$patient->id.'/old.pdf', 'size' => 3, 'uploaded_at' => now()->subWeek()->toIso8601String()],
        ]]]);

        $this->upload($owner, $patient, ['file' => UploadedFile::fake()->create('new.pdf', 5), 'name' => 'New']);

        $docs = $this->documents($patient);
        $this->assertSame(['New', 'old.pdf', 'older.png'], array_column($docs, 'name'));
        $this->assertNull($docs[1]['uploaded_by']);
        $this->assertNotNull($docs[1]['uploaded_at']);
        $this->assertNull($docs[2]['uploaded_at']);
        $this->assertNull($docs[2]['uploaded_by']);
        $this->assertSame('image/png', $docs[2]['mime']);
        $this->assertSame(0, $docs[2]['index']);

        $this->actingAs($owner)->get($docs[2]['url'])->assertOk()->assertDownload('older.png');

        // Deleting a legacy entry works too.
        $this->actingAs($owner)->delete(route('medixa.patients.documents.destroy', [$patient, 0]))->assertRedirect();
        Storage::disk('local')->assertMissing('medixa/patients/'.$patient->id.'/older.png');
        $this->assertSame(['New', 'old.pdf'], array_column($this->documents($patient), 'name'));
    }
}
