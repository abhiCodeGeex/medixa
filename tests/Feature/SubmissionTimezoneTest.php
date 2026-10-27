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
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Submission times are Melbourne time, as legacy (bootstrap.php: Australia/Victoria). The app ran
 * in UTC for a while, so new submissions showed 10-11 hours early beside correct legacy ones.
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
