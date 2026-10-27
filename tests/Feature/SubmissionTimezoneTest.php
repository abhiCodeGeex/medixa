<?php

namespace Tests\Feature;

use App\Console\Commands\ConvertUtcSubmissionTimes;
use App\Models\Client;
use App\Models\FormBuilderAnswer;
use App\Models\FormBuilderQuestion;
use App\Models\Profile;
use App\Models\Setting;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Submission times are the submitter's local time, as legacy (controller/mobile.php before() set
 * PHP's timezone from the visitor IP via ipgeolocation.io), with Melbourne as the fallback and
 * the app timezone. The app ran in UTC for a while, so submissions showed 10-11 hours early.
 */
class SubmissionTimezoneTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_app_runs_in_melbourne_time(): void
    {
        $this->assertSame('Australia/Melbourne', config('app.timezone'));
    }

    #[Test]
    public function a_new_submission_is_saved_in_melbourne_time(): void
    {
        $this->withoutMiddleware([PreventRequestForgery::class]);
        Mail::fake();

        // 27 Oct 2026 03:30 UTC is 14:30 in Melbourne (daylight saving, UTC+11).
        Carbon::setTestNow(Carbon::parse('2026-10-27 03:30:00', 'UTC'));

        $client = Client::factory()->create(['url' => 'tz-test-client']);
        $profile = Profile::factory()->create(['client_id' => $client->id]);
        FormBuilderQuestion::query()->create([
            'question_id' => 801, 'profile_id' => $profile->id, 'form_id' => 1,
            'question_type_id' => 1, 'question_text' => 'Name', 'is_mandatory' => false,
        ]);

        $this->post("/{$client->url}/{$profile->id}/form", ['answers' => [801 => 'Ann']])->assertSessionHasNoErrors();

        $this->assertSame('2026-10-27 14:30:00', (string) DB::table('form_builder_answers')->value('date_time'));

        Carbon::setTestNow();
    }

    #[Test]
    public function a_submission_is_saved_in_the_submitters_ip_timezone_via_ipgeolocation_io(): void
    {
        config(['scanlink.ipgeolocation_api_key' => 'test-key']);
        Http::fake(['api.ipgeolocation.io/*' => Http::response(['ip' => '49.180.1.1', 'time_zone' => ['name' => 'Australia/Perth']])]);

        // 27 Oct 2026 03:30 UTC is 11:30 in Perth (UTC+8, no daylight saving).
        $this->assertSame('2026-10-27 11:30:00', $this->submitFrom('49.180.1.1'));
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.ipgeolocation.io/ipgeo')
            && $request['apiKey'] === 'test-key' && $request['ip'] === '49.180.1.1');
    }

    #[Test]
    public function without_a_key_the_scan_analytics_lookup_supplies_the_timezone(): void
    {
        config(['scanlink.ipgeolocation_api_key' => '']);
        Http::fake(['ip-api.com/*' => Http::response(['status' => 'success', 'timezone' => 'Asia/Kolkata'])]);

        // 03:30 UTC is 09:00 in India (UTC+5:30) - the client's VPN test, other way round.
        $this->assertSame('2026-10-27 09:00:00', $this->submitFrom('49.180.1.1'));
    }

    #[Test]
    public function an_unresolvable_ip_falls_back_to_melbourne(): void
    {
        config(['scanlink.ipgeolocation_api_key' => 'test-key']);
        Http::fake(['*' => Http::response('down', 500)]);

        $this->assertSame('2026-10-27 14:30:00', $this->submitFrom('49.180.1.1'));
    }

    private function submitFrom(string $ip): string
    {
        $this->withoutMiddleware([PreventRequestForgery::class]);
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-10-27 03:30:00', 'UTC'));

        $client = Client::factory()->create(['url' => 'tz-ip-client']);
        $profile = Profile::factory()->create(['client_id' => $client->id]);
        FormBuilderQuestion::query()->create([
            'question_id' => 802, 'profile_id' => $profile->id, 'form_id' => 1,
            'question_type_id' => 1, 'question_text' => 'Name', 'is_mandatory' => false,
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post("/{$client->url}/{$profile->id}/form", ['answers' => [802 => 'Ann']])
            ->assertSessionHasNoErrors();

        Carbon::setTestNow();

        return (string) DB::table('form_builder_answers')->value('date_time');
    }

    #[Test]
    public function utc_rows_up_to_the_cutoff_are_moved_to_melbourne_time_once_with_a_backup(): void
    {
        $k = (new FormBuilderAnswer)->getKeyName();
        $profile = Profile::factory()->create(['client_id' => Client::factory()->create()->id]);
        $base = ['question_id' => 1, 'profile_id' => $profile->id, 'question_answer' => 'x', 'session_id' => 's'];
        DB::table('form_builder_answers')->insert([
            [$k => 10] + $base + ['date_time' => '2026-09-05 09:00:00'], // legacy, already Melbourne
            [$k => 11] + $base + ['date_time' => '2026-09-20 02:00:00'], // UTC, standard time (+10)
            [$k => 12] + $base + ['date_time' => '2026-10-26 22:15:00'], // UTC, daylight saving (+11)
            [$k => 13] + $base + ['date_time' => '2026-10-27 14:00:00'], // after the switch, Melbourne
        ]);

        $this->artisan('scanlink:convert-utc-submission-times', ['--upto-id' => 12])->assertSuccessful();

        $times = DB::table('form_builder_answers')->orderBy($k)->pluck('date_time', $k)->map(fn ($v) => (string) $v)->all();
        $this->assertSame('2026-09-05 09:00:00', $times[10], 'legacy row untouched');
        $this->assertSame('2026-09-20 12:00:00', $times[11]);
        $this->assertSame('2026-10-27 09:15:00', $times[12], 'crosses midnight into the right day');
        $this->assertSame('2026-10-27 14:00:00', $times[13], 'rows after the cutoff untouched');

        $this->assertSame('2026-09-20 02:00:00', (string) DB::table(ConvertUtcSubmissionTimes::BACKUP_TABLE)->where('form_builder_answer_id', 11)->value('date_time_utc'));
        $this->assertSame('12', Setting::query()->where('title', ConvertUtcSubmissionTimes::MARKER)->value('values'));

        // A second run must never shift the same rows again.
        $this->artisan('scanlink:convert-utc-submission-times', ['--upto-id' => 12])->assertFailed();
        $this->assertSame('2026-09-20 12:00:00', (string) DB::table('form_builder_answers')->where($k, 11)->value('date_time'));
    }

    #[Test]
    public function a_dry_run_changes_nothing(): void
    {
        $profile = Profile::factory()->create(['client_id' => Client::factory()->create()->id]);
        DB::table('form_builder_answers')->insert([(new FormBuilderAnswer)->getKeyName() => 20, 'question_id' => 1, 'profile_id' => $profile->id, 'question_answer' => 'x', 'session_id' => 's', 'date_time' => '2026-09-20 02:00:00']);

        $this->artisan('scanlink:convert-utc-submission-times', ['--upto-id' => 20, '--dry-run' => true])->assertSuccessful();

        $this->assertSame('2026-09-20 02:00:00', (string) DB::table('form_builder_answers')->value('date_time'));
        $this->assertFalse(Setting::query()->where('title', ConvertUtcSubmissionTimes::MARKER)->exists());
    }
}
