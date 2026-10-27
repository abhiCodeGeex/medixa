<?php

namespace App\Console\Commands;

use App\Models\FormBuilderAnswer;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off: form submission times saved in UTC while the app ran in UTC are moved to Melbourne
 * time, the zone every legacy row (and every row from now on) is in.
 *
 * Only rows saved by the new app are touched: on or after --from (the switch-over, after the
 * last legacy row), and only up to --upto-id, the highest row id captured BEFORE the timezone
 * change went live - rows after that are already Melbourne time. Every changed value is copied
 * to a backup table first, and the run is recorded so it can never convert the same rows twice.
 */
class ConvertUtcSubmissionTimes extends Command
{
    protected $signature = 'scanlink:convert-utc-submission-times
                            {--upto-id= : Highest form_builder_answer_id saved in UTC (capture it before deploying the timezone change)}
                            {--from=2026-09-10 00:00:00 : Earliest date_time the new app wrote (legacy rows are before this)}
                            {--dry-run : Report what would change without writing}
                            {--force : Run even though a previous run was recorded}';

    protected $description = 'Move form submission times saved in UTC to Melbourne time (one-off)';

    public const MARKER = 'submission_times_utc_converted_upto_id';

    public const BACKUP_TABLE = 'form_builder_answers_utc_backup';

    public function handle(): int
    {
        $uptoId = (int) $this->option('upto-id');
        if ($uptoId <= 0) {
            $this->error('Pass --upto-id: the highest form_builder_answer_id saved before the timezone change.');

            return self::FAILURE;
        }

        if (Setting::query()->where('title', self::MARKER)->exists() && ! $this->option('force')) {
            $this->error('Already converted (up to id '.Setting::query()->where('title', self::MARKER)->value('values').'). Nothing done.');

            return self::FAILURE;
        }

        $from = (string) $this->option('from');
        $zone = (string) config('app.timezone');
        // Live (Kohana) schema: form_builder_answer_id; a migrated schema: id. The model knows.
        $key = (new FormBuilderAnswer)->getKeyName();

        $rows = DB::table('form_builder_answers')
            ->where($key, '<=', $uptoId)
            ->where('date_time', '>=', $from)
            ->orderBy($key)
            ->get([$key.' as answer_id', 'date_time']);

        $this->info($rows->count().' submission answer row(s) saved in UTC between '.$from.' and id '.$uptoId.' -> '.$zone.'.');

        if ($rows->isEmpty() || $this->option('dry-run')) {
            foreach ($rows->take(5) as $row) {
                $this->line('  #'.$row->answer_id.'  '.$row->date_time.' UTC  ->  '.$this->converted($row->date_time, $zone));
            }

            return self::SUCCESS;
        }

        if (! Schema::hasTable(self::BACKUP_TABLE)) {
            Schema::create(self::BACKUP_TABLE, function ($table): void {
                $table->unsignedBigInteger('form_builder_answer_id')->primary();
                $table->dateTime('date_time_utc')->nullable();
            });
        }

        foreach ($rows->chunk(500) as $chunk) {
            DB::table(self::BACKUP_TABLE)->insertOrIgnore($chunk->map(fn ($row): array => [
                'form_builder_answer_id' => $row->answer_id,
                'date_time_utc' => $row->date_time,
            ])->values()->all());

            foreach ($chunk as $row) {
                DB::table('form_builder_answers')
                    ->where($key, $row->answer_id)
                    ->where('date_time', $row->date_time)
                    ->update(['date_time' => $this->converted($row->date_time, $zone)]);
            }
        }

        Setting::setValue(self::MARKER, (string) $uptoId);

        $this->info('Done. Originals kept in '.self::BACKUP_TABLE.'.');

        return self::SUCCESS;
    }

    private function converted(string $utc, string $zone): string
    {
        return Carbon::parse($utc, 'UTC')->setTimezone($zone)->format('Y-m-d H:i:s');
    }
}
