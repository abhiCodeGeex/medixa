<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\EmailSubmissionLog;
use App\Models\Client;
use App\Models\CollectedContact;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\User;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailSubmissionLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'admin@scanlink.com',
            'name' => 'ScanLink Admin',
        ]);
    }

    public function test_guests_are_redirected_from_email_submission_log(): void
    {
        $this->get('/admin/email-submission-log')
            ->assertRedirect('/admin/login');
    }

    public function test_admin_can_open_email_submission_log_page(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/email-submission-log')
            ->assertOk()
            ->assertSee('Export email submissions')
            ->assertSee('Download CSV');
    }

    /**
     * The page is only ever as good as the file it hands back, and until now nothing checked
     * that a submission inside the chosen range actually reaches the CSV.
     */
    public function test_download_csv_contains_submissions_in_the_range(): void
    {
        $this->actingAs($this->admin());

        $contact = $this->contactOn('2026-06-15', 'inside@yopmail.com');

        $csv = $this->downloadCsv('2026-06-01', '2026-06-30');

        $this->assertStringContainsString('inside@yopmail.com', $csv);
        $this->assertStringContainsString('ID,Date,Client,Profile,Name,Surname,Mobile,Email', $csv);
        $this->assertStringContainsString((string) $contact->id_profile, $csv);
    }

    public function test_download_csv_leaves_out_submissions_outside_the_range(): void
    {
        $this->actingAs($this->admin());

        $this->contactOn('2026-06-15', 'inside@yopmail.com');
        $this->contactOn('2026-09-15', 'outside@yopmail.com');

        $csv = $this->downloadCsv('2026-06-01', '2026-06-30');

        $this->assertStringContainsString('inside@yopmail.com', $csv);
        $this->assertStringNotContainsString('outside@yopmail.com', $csv);
    }

    /** The boundary dates are inclusive, which is what the helper text on the page promises. */
    public function test_the_range_includes_both_end_dates(): void
    {
        $this->actingAs($this->admin());

        $this->contactOn('2026-06-01', 'first-day@yopmail.com');
        $this->contactOn('2026-06-30', 'last-day@yopmail.com');

        $csv = $this->downloadCsv('2026-06-01', '2026-06-30');

        $this->assertStringContainsString('first-day@yopmail.com', $csv);
        $this->assertStringContainsString('last-day@yopmail.com', $csv);
    }

    private function downloadCsv(string $from, string $to): string
    {
        $response = Livewire::test(EmailSubmissionLog::class)
            ->set('data.dateFrom', $from)
            ->set('data.dateTo', $to)
            ->call('getCsv')
            ->assertHasNoErrors();

        $content = $response->effects['download']['content'] ?? null;

        // Asserted rather than defaulted to an empty string: a download that stopped happening
        // would otherwise read as a CSV that simply had nothing in it.
        $this->assertNotNull($content, 'the page handed back no file at all');

        return (string) base64_decode((string) $content, true);
    }

    private function contactOn(string $date, string $email): CollectedContact
    {
        $client = Client::factory()->create(['client_name' => 'Export Co']);
        $typeId = (int) EquipmentType::query()->updateOrCreate(['slag' => 'location'], ['name' => 'Location'])->id;

        $profile = Profile::factory()->create([
            'client_id' => $client->id,
            'type_id' => $typeId,
            'name' => 'Export Profile',
            'code_profile_name' => 'Export Profile',
            'deleted' => 0,
            'update_or_not' => true,
        ]);

        return CollectedContact::query()->create([
            'id_profile' => $profile->id,
            'name' => 'Pat',
            'surname' => 'Visitor',
            'mobile' => '0400000000',
            'email' => $email,
            'created_at' => $date.' 10:00:00',
        ]);
    }
}
