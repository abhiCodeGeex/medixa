<?php

namespace Tests\Feature\Medixa\Patients;

use App\Models\Medixa\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class PatientPinAndPhotoExpiryTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function savePin(Patient $patient, array $data)
    {
        return $this->actingAs($patient->owner)->put(route('medixa.patients.pin.update', $patient), $data);
    }

    private function pinOn(Patient $patient, string $pin = '1234'): void
    {
        $patient->forceFill(['scan_pin' => Hash::make($pin), 'scan_pin_enabled' => true])->save();
    }

    // ------------------------------------------------------------ owner settings

    public function test_owner_sets_changes_and_disables_pin(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie']);

        $this->actingAs($patient->owner)->get(route('medixa.patients.pin.edit', $patient))
            ->assertOk()->assertSee('Ask for a PIN on the scan page');

        $this->savePin($patient, ['enabled' => '1', 'pin' => '1234', 'pin_confirmation' => '1234'])
            ->assertRedirect(route('medixa.patients.pin.edit', $patient))
            ->assertSessionHas('status');
        $patient->refresh();
        $this->assertTrue($patient->scan_pin_enabled);
        $this->assertTrue(Hash::check('1234', $patient->scan_pin));
        $this->assertArrayNotHasKey('scan_pin', $patient->toArray());

        $this->savePin($patient, ['enabled' => '1', 'pin' => '98765432', 'pin_confirmation' => '98765432'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('98765432', $patient->fresh()->scan_pin));

        // Turning on again without a new PIN keeps the stored one.
        $this->savePin($patient, ['enabled' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($patient->fresh()->scan_pin_enabled);
        $this->savePin($patient, ['enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($patient->fresh()->scan_pin_enabled);
        $this->assertTrue(Hash::check('98765432', $patient->fresh()->scan_pin));
    }

    public function test_pin_validation(): void
    {
        $patient = $this->patientFor();

        $this->savePin($patient, ['enabled' => '1'])->assertSessionHasErrors('pin');
        $this->savePin($patient, ['enabled' => '1', 'pin' => '123', 'pin_confirmation' => '123'])->assertSessionHasErrors('pin');
        $this->savePin($patient, ['enabled' => '1', 'pin' => '123456789', 'pin_confirmation' => '123456789'])->assertSessionHasErrors('pin');
        $this->savePin($patient, ['enabled' => '1', 'pin' => '12ab', 'pin_confirmation' => '12ab'])->assertSessionHasErrors('pin');
        $this->savePin($patient, ['enabled' => '1', 'pin' => '1234', 'pin_confirmation' => '4321'])->assertSessionHasErrors('pin');

        $patient->refresh();
        $this->assertFalse($patient->scan_pin_enabled);
        $this->assertNull($patient->scan_pin);
    }

    public function test_users_and_other_owners_cannot_change_pin(): void
    {
        $patient = $this->patientFor();
        $editor = $this->userOf($patient->owner, 'doctor', true, [$patient]);
        $other = $this->owner();
        $data = ['enabled' => '1', 'pin' => '1234', 'pin_confirmation' => '1234'];

        foreach ([$editor, $other] as $user) {
            $this->actingAs($user)->get(route('medixa.patients.pin.edit', $patient))->assertForbidden();
            $this->actingAs($user)->put(route('medixa.patients.pin.update', $patient), $data)->assertForbidden();
        }
        $this->put(route('medixa.patients.pin.update', $patient), $data);

        $this->assertNull($patient->fresh()->scan_pin);
    }

    // ------------------------------------------------------------ scan page

    public function test_scan_page_without_pin_shows_information(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie']);
        // A stored PIN that is turned off is not asked for.
        $patient->forceFill(['scan_pin' => Hash::make('1234'), 'scan_pin_enabled' => false])->save();

        $this->get(route('medixa.scan.show', $patient->scan_token))
            ->assertOk()->assertSee('Jamie')->assertDontSee('Enter the PIN');
    }

    public function test_scan_page_asks_for_pin_and_right_pin_shows_information(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);
        $this->pinOn($patient);
        $url = route('medixa.scan.show', $patient->scan_token);

        $this->get($url)->assertOk()->assertSee('Enter the PIN')->assertDontSee('Jamie');
        $this->assertDatabaseMissing('medixa_access_logs', ['patient_id' => $patient->id, 'action' => 'emergency_view']);

        // Photo and "alert carers" stay locked too.
        $this->get(route('medixa.scan.photo', $patient->scan_token))->assertNotFound();
        $this->post(route('medixa.scan.alert', $patient->scan_token))->assertRedirect($url);
        $this->assertDatabaseMissing('medixa_access_logs', ['patient_id' => $patient->id, 'action' => 'emergency_alert']);

        $this->from($url)->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '0000'])
            ->assertRedirect($url);
        $this->get($url)->assertSee('Enter the PIN')->assertSee('That PIN is not right.');

        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '1234'])
            ->assertRedirect($url)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('Jamie')->assertDontSee('Enter the PIN');
    }

    public function test_unlock_expires_after_twelve_hours(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie']);
        $this->pinOn($patient);
        $url = route('medixa.scan.show', $patient->scan_token);

        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '1234']);
        $this->travel(11)->hours();
        $this->get($url)->assertSee('Jamie');
        $this->travel(2)->hours();
        $this->get($url)->assertSee('Enter the PIN');
    }

    public function test_pin_attempts_are_throttled(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie']);
        $this->pinOn($patient);
        $url = route('medixa.scan.show', $patient->scan_token);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '0000'])
                ->assertSessionHasErrors(['pin' => 'That PIN is not right.']);
        }

        // Sixth attempt in the minute: refused even with the right PIN.
        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '1234'])
            ->assertRedirect($url)->assertSessionHasErrors('pin');
        $this->assertStringContainsString('Too many attempts', session('errors')->first('pin'));
        $this->get($url)->assertSee('Enter the PIN');

        // Another patient's token is counted separately.
        $other = $this->patientFor(null, ['first_name' => 'Robin']);
        $this->pinOn($other, '5555');
        $this->post(route('medixa.scan.pin', $other->scan_token), ['pin' => '5555'])->assertSessionHasNoErrors();

        $this->travel(61)->seconds();
        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '1234'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Jamie');
    }

    public function test_changing_the_pin_ends_earlier_unlocks(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie']);
        $this->pinOn($patient);
        $url = route('medixa.scan.show', $patient->scan_token);

        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '1234']);
        $this->get($url)->assertSee('Jamie');

        $patient->forceFill(['scan_pin' => Hash::make('4321')])->save();

        $this->get($url)->assertSee('Enter the PIN')->assertDontSee('Jamie');
        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '1234'])->assertSessionHasErrors('pin');
        $this->post(route('medixa.scan.pin', $patient->scan_token), ['pin' => '4321'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Jamie');
    }

    public function test_users_with_access_skip_the_pin(): void
    {
        $patient = $this->patientFor();
        $this->pinOn($patient);

        $this->actingAs($patient->owner)->get(route('medixa.scan.show', $patient->scan_token))
            ->assertRedirect(route('medixa.patients.show', ['patient' => $patient->id, 'via' => 'qr']));
    }

    // ------------------------------------------------------------ photo expiry

    public function test_upload_sets_photo_expiry_and_delete_clears_it(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 14)->startOfDay());
        $patient = $this->patientFor();

        $this->actingAs($patient->owner)->post(route('medixa.patients.photo.update', $patient), [
            'photo' => UploadedFile::fake()->image('me.jpg', 300, 300),
        ])->assertRedirect();

        $this->assertSame('2027-03-14', $patient->fresh()->photo_expires_at->format('Y-m-d'));

        $this->actingAs($patient->owner)->delete(route('medixa.patients.photo.destroy', $patient))->assertRedirect();
        $patient->refresh();
        $this->assertNull($patient->photo_path);
        $this->assertNull($patient->photo_expires_at);
    }

    public function test_owner_overrides_photo_expiry_in_edit_form(): void
    {
        $patient = $this->patientFor(null, ['photo_expires_at' => '2027-01-01']);

        $this->actingAs($patient->owner)->get(route('medixa.patients.edit', $patient))
            ->assertOk()->assertSee('Photo expiry')->assertSee('2027-01-01');

        $base = [
            'first_name' => $patient->first_name, 'last_name' => $patient->last_name,
            'status' => $patient->status, 'id_type' => $patient->id_type,
        ];

        $this->actingAs($patient->owner)->put(route('medixa.patients.update', $patient), $base + ['photo_expires_at' => '2028-06-30'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2028-06-30', $patient->fresh()->photo_expires_at->format('Y-m-d'));

        $this->actingAs($patient->owner)->put(route('medixa.patients.update', $patient), $base + ['photo_expires_at' => 'not-a-date'])
            ->assertSessionHasErrors('photo_expires_at');

        // Left out: unchanged. Sent empty: cleared.
        $this->actingAs($patient->owner)->put(route('medixa.patients.update', $patient), $base)->assertSessionHasNoErrors();
        $this->assertSame('2028-06-30', $patient->fresh()->photo_expires_at->format('Y-m-d'));
        $this->actingAs($patient->owner)->put(route('medixa.patients.update', $patient), $base + ['photo_expires_at' => ''])->assertSessionHasNoErrors();
        $this->assertNull($patient->fresh()->photo_expires_at);
    }

    public function test_photo_expiry_helpers(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14)->startOfDay());
        $patient = new Patient;

        $this->assertFalse($patient->photoExpired());
        $this->assertFalse($patient->photoExpiresSoon());

        $patient->photo_expires_at = '2026-12-13';
        $this->assertTrue($patient->photoExpired());
        $this->assertFalse($patient->photoExpiresSoon());

        $patient->photo_expires_at = '2026-12-14';
        $this->assertFalse($patient->photoExpired());
        $this->assertTrue($patient->photoExpiresSoon());

        $patient->photo_expires_at = '2027-01-13';
        $this->assertTrue($patient->photoExpiresSoon());
        $this->assertFalse($patient->photoExpiresSoon(7));

        $patient->photo_expires_at = '2027-06-01';
        $this->assertFalse($patient->photoExpired());
        $this->assertFalse($patient->photoExpiresSoon());
    }
}
