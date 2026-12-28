<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off step for databases created while the project was called Medixa: moves the medixa_* tables,
 * the migration records and the stored class names to their Mavira names. Run it before `migrate`
 * (with the queue worker stopped). Safe to re-run: does nothing on a database already upgraded.
 */
class MaviraUpgradeDatabase extends Command
{
    protected $signature = 'mavira:upgrade-database';

    protected $description = 'Move a database from the old Medixa table names to Mavira (run before migrate)';

    public function handle(): int
    {
        $tables = collect(Schema::getTables(Schema::getCurrentSchemaName()))->pluck('name');
        $rename = $tables->filter(fn (string $name): bool => str_starts_with($name, 'medixa_'))
            ->mapWithKeys(fn (string $name): array => [$name => 'mavira_'.substr($name, 7)]);

        // Both names present means `migrate` already made new tables; merging them is a human decision.
        $clash = $rename->filter(fn (string $to): bool => $tables->contains($to));
        if ($clash->isNotEmpty()) {
            $this->error('Nothing changed. These tables exist under both names: '.$clash->implode(', ').'. Check which copy holds the data first.');

            return self::FAILURE;
        }

        $rename->each(fn (string $to, string $from) => Schema::rename($from, $to));

        $migrations = $this->replaceIn('migrations', 'migration', 'medixa', 'mavira');
        $types = $this->replaceIn('notifications', 'type', '\\Medixa\\', '\\Mavira\\');

        $this->info("Renamed {$rename->count()} table(s), {$migrations} migration record(s) and {$types} notification type(s). Now run `php artisan migrate`.");

        return self::SUCCESS;
    }

    /** Replace text in each distinct value of a column; returns how many values changed. */
    private function replaceIn(string $table, string $column, string $from, string $to): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $values = DB::table($table)->distinct()->pluck($column)
            ->filter(fn (?string $value): bool => str_contains((string) $value, $from));
        $values->each(fn (string $value) => DB::table($table)->where($column, $value)
            ->update([$column => str_replace($from, $to, $value)]));

        return $values->count();
    }
}
