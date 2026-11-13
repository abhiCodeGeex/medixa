<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies rows added to the live (Kohana) database since the last run into this database, converted
 * the way the import converted them (scanlink:adapt-live-import, the migrations, sync-all-users):
 *  - live `users` lands in `client_users`; columns that only exist here take their defaults;
 *  - every new admin / client user / VOCC card / registrant gets its Laravel login under the
 *    import's own password rules (inherited from SyncAllUsers), and the copy's password is cleared;
 *  - primary keys are kept, so every link between tables stays intact.
 *
 * Safe by construction:
 *  - the live connection is read-only and only ever SELECTed from;
 *  - insert-only: a row whose id already exists here is never overwritten - the table stops and
 *    the clash is reported (a row the new app created in the range live is about to use);
 *  - an existing login is only linked to, never renamed, retyped or given a new password;
 *  - rows still being written are left for the next run: the live high-water marks are noted,
 *    then --settle seconds pass before anything up to them is read;
 *  - a row whose parent is a new live row that has not arrived yet waits for the next run;
 *  - after each table, live and local row counts in the copied range must agree.
 *
 * Every run is recorded in live_sync_runs with the id ranges it inserted, so it can be undone.
 * VOCC photos are copied as-is into voc_profile_image (the card reads them there); run
 * scanlink:migrate-voc-profile-images once at go-live, as after the import - doing it here would
 * create picture ids that live is still going to use.
 */
class SyncNewFromLive extends SyncAllUsers
{
    protected $signature = 'scanlink:sync-new-from-live
                            {--dry-run : Report what would be copied without writing anything}
                            {--settle=120 : Seconds between noting the live high-water marks and reading up to them}
                            {--table=* : Only these tables (local names)}';

    protected $description = 'Copy rows added to the live database since the last run, converted the way the import converted them';

    /**
     * [primary key, first id after the 13 Nov 2026 live export] per local table, parents before
     * children. The ids are the AUTO_INCREMENT values in scanlink_20261113.sql (live galadb1`scanlink`),
     * which this database was reloaded from on 13 Nov 2026 (client_users = live `users`).
     */
    public const BASELINE = [
        'clients' => ['id', 518],
        'client_users' => ['id', 652],
        'admin' => ['id', 2],
        'user_register' => ['id', 606],
        'voc_users' => ['voc_user_id', 276],
        'profiles' => ['id', 6943],
        'qrimage' => ['id', 10679],
        'logo' => ['id', 6930],
        'logo_extra' => ['id', 160],
        'picture' => ['id', 1710],
        'picture_extra' => ['id', 91],
        'video' => ['id', 867],
        'documents' => ['id', 2345],
        'profile_contact' => ['id', 1640],
        'weblink' => ['id', 53583],
        'qr_codes' => ['id', 928],
        'checklist_item' => ['id', 4],
        'checklist_item_checked' => ['id', 3],
        'contacts' => ['id', 1005],
        'form_builder_question_types' => ['question_type_id', 26],
        'form_builder_library' => ['form_builder_library_id', 4612],
        'form_builder_question' => ['question_id', 230758],
        'form_builder_question_options' => ['question_option_id', 320303],
        'form_builder_recipient' => ['form_builder_recipient', 142085],
        'form_builder_orders' => ['id', 110],
        'form_builder_order_detail' => ['id', 110],
        'form_builder_answers' => ['form_builder_answer_id', 8270887],
        'participant' => ['participant_id', 9396],
        'participant_recipient' => ['participant_recipient_id', 130],
        'code_prising' => ['id', 10],
        'code_purchase' => ['id', 1178],
        'code_purchase_detail' => ['id', 11929],
        'orders' => ['id', 30],
        'reseller_pricing' => ['id', 5],
        'user_info' => ['id', 19],
        'user_renewal' => ['id', 1],
        'voc_documents' => ['voc_document_id', 29],
        'voc_profile_image' => ['voc_profile_image_id', 9],
        'voc_recipients' => ['voc_recipient_id', 315],
        'tiles_master' => ['id', 18],
        'tiles_master_voc' => ['id', 10],
        'equipment_types' => ['id', 13],
        'testimonial' => ['id', 6],
        'settings' => ['id', 11],
        'gallery' => ['id', 1],
        'cron_job' => ['cron_id', 13810],
        'testing_clients' => ['id', 325],
        'testing_profiles' => ['id', 4650],
        'testing_form_builder_question' => ['question_id', 54403],
        'testing_form_builder_answers' => ['form_builder_answer_id', 2916079],
        'ana_browsers' => ['id', 7],
        'ana_devices' => ['id', 13],
        'ana_platforms' => ['id', 4],
        'analytics_datafirst' => ['data_first_id', 51],
        'analytics_datafirstsecond' => ['second_data_id', 45],
        'ana_item_analytics' => ['id', 1917728],
    ];

    /** Local table => its name on live, where the import renamed it. */
    public const LIVE_NAMES = ['client_users' => 'users'];

    /** [child table, column, parent table, parent key]: a child waits for a new parent. */
    public const PARENTS = [
        ['client_users', 'client_id', 'clients', 'id'],
        ['profiles', 'client_id', 'clients', 'id'],
        ['qrimage', 'profile_id', 'profiles', 'id'],
        ['logo', 'profile_id', 'profiles', 'id'],
        ['logo_extra', 'profile_id', 'profiles', 'id'],
        ['picture', 'profile_id', 'profiles', 'id'],
        ['picture_extra', 'profile_id', 'profiles', 'id'],
        ['video', 'profile_id', 'profiles', 'id'],
        ['documents', 'profile_id', 'profiles', 'id'],
        ['profile_contact', 'profile_id', 'profiles', 'id'],
        ['weblink', 'profile_id', 'profiles', 'id'],
        ['form_builder_question', 'profile_id', 'profiles', 'id'],
        ['form_builder_question_options', 'question_id', 'form_builder_question', 'question_id'],
        ['form_builder_answers', 'profile_id', 'profiles', 'id'],
        ['form_builder_answers', 'question_id', 'form_builder_question', 'question_id'],
        ['code_purchase', 'client_id', 'clients', 'id'],
        ['code_purchase_detail', 'code_purchase_id', 'code_purchase', 'id'],
        ['voc_documents', 'profile_id', 'profiles', 'id'],
        ['voc_profile_image', 'profile_id', 'profiles', 'id'],
        ['voc_recipients', 'profile_id', 'profiles', 'id'],
    ];

    private const IDENTITY_TABLES = ['client_users', 'admin', 'user_register', 'voc_users'];

    private const BATCH = 500;

    private Connection $live;

    private bool $dry = false;

    /** @var array<string, array{last_id: int, held: list<int>}> */
    private array $state = [];

    /** Ids a dry run would have inserted, so children are not reported as waiting on them. */
    private array $virtual = [];

    public function handle(): int
    {
        $this->dry = (bool) $this->option('dry-run');

        if (! $this->connectLive()) {
            return self::FAILURE;
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            // The session mode the import's dump was loaded under (it accepts legacy zero dates).
            DB::statement("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");
        }

        if (! $this->dry) {
            $this->ensureStateTables();
        }
        $this->loadState();

        $only = array_filter((array) $this->option('table'));
        $tables = [];
        foreach (self::BASELINE as $table => [$pk]) {
            $liveName = self::LIVE_NAMES[$table] ?? $table;
            if (($only && ! in_array($table, $only, true))
                || ! Schema::hasTable($table)
                || ! $this->live->getSchemaBuilder()->hasTable($liveName)) {
                continue;
            }
            $tables[$table] = $pk;
        }

        // High-water marks first, then wait: anything still being written (a form submission
        // inserts one row per answer) is either complete by the time it is read or left out.
        $marks = [];
        foreach ($tables as $table => $pk) {
            $marks[$table] = (int) $this->live->table(self::LIVE_NAMES[$table] ?? $table)->max($pk);
        }

        $settle = max(0, (int) $this->option('settle'));
        if ($settle > 0) {
            $this->line("Live high-water marks noted; waiting {$settle}s for rows still being written ...");
            sleep($settle);
        }

        $runId = $this->dry ? null : DB::table('live_sync_runs')->insertGetId([
            'started_at' => now(), 'dry_run' => false, 'status' => 'running', 'report' => '{}',
        ]);

        $report = [];
        $failed = false;
        $this->line(($this->dry ? '[dry-run] ' : '').str_pad('table', 32).str_pad('new', 9).str_pad('copied', 9).str_pad('waiting', 9).'notes');

        foreach ($tables as $table => $pk) {
            if ($failed) {
                // Tables run parents first, so after a stop a child could attach to the wrong
                // parent (an id clash means that id is a different row here). Leave the rest.
                $this->line(str_pad($table, 32).'not run: an earlier table stopped');

                continue;
            }

            $result = $this->syncTable($table, $pk, $marks[$table]);
            $report[$table] = $result;
            $failed = $failed || $result['status'] !== 'ok';

            if ($result['new'] > 0 || $result['held'] || $result['status'] !== 'ok') {
                $this->line(str_pad($table, 32).str_pad((string) $result['new'], 9).str_pad((string) $result['copied'], 9)
                    .str_pad((string) count($result['held']), 9).implode('; ', $result['notes']));
            }
        }

        $copied = array_sum(array_column($report, 'copied'));
        $this->newLine();
        $this->line(($this->dry ? '[dry-run] would copy ' : 'Copied ').$copied.' row(s) from live; '
            .($failed ? 'SOME TABLES STOPPED - see notes above.' : 'all tables complete.'));

        if ($runId) {
            DB::table('live_sync_runs')->where('id', $runId)->update([
                'finished_at' => now(),
                'status' => $failed ? 'stopped' : 'ok',
                'report' => json_encode($report),
            ]);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array{status: string, new: int, copied: int, held: list<int>, ranges: list<array{int, int}>, notes: list<string>}
     */
    private function syncTable(string $table, string $pk, int $mark): array
    {
        $liveName = self::LIVE_NAMES[$table] ?? $table;
        $last = $this->state[$table]['last_id'];
        $columns = Schema::getColumnListing($table);
        $result = ['status' => 'ok', 'new' => 0, 'copied' => 0, 'held' => [], 'ranges' => [], 'notes' => [],
            'orphans' => 0, 'logins' => 0, 'linked' => 0];

        // Rows that waited for a parent last time (all at or below $last) come first.
        $retry = $this->state[$table]['held'];
        foreach (array_chunk($retry, self::BATCH) as $i => $ids) {
            $rows = $this->live->table($liveName)->whereIn($pk, $ids)->orderBy($pk)->get()->map(fn ($r) => (array) $r)->all();
            $copied = $this->copyBatch($table, $pk, $rows, $columns, $result);

            if ($result['status'] !== 'ok') {
                // Keep every retry row not copied yet for the next run.
                $notCopied = array_diff(array_merge(...array_slice(array_chunk($retry, self::BATCH), $i)), $copied);
                $result['held'] = array_merge($result['held'], $notCopied);

                return $this->finishTable($table, $pk, $last, $result, stoppedAt: $last);
            }
        }

        $cursor = $last;
        while ($cursor < $mark) {
            $rows = $this->live->table($liveName)->where($pk, '>', $cursor)->where($pk, '<=', $mark)
                ->orderBy($pk)->limit(self::BATCH)->get()->map(fn ($r) => (array) $r)->all();
            if ($rows === []) {
                break;
            }

            $copied = $this->copyBatch($table, $pk, $rows, $columns, $result);

            if ($result['status'] !== 'ok') {
                // Resume after the last row copied; everything above it is read again next run.
                return $this->finishTable($table, $pk, $last, $result, stoppedAt: max([$cursor, ...$copied]));
            }

            $cursor = (int) end($rows)[$pk];
        }

        return $this->finishTable($table, $pk, $last, $result, stoppedAt: $mark);
    }

    /**
     * Copies one batch of live rows. Returns the ids copied; on a clash or an insert error it sets
     * the result's status and copies nothing further.
     *
     * @return list<int>
     */
    private function copyBatch(string $table, string $pk, array $rows, array $columns, array &$result): array
    {
        if ($rows === []) {
            return [];
        }

        $result['new'] += count($rows);
        $ids = array_map(fn (array $r): int => (int) $r[$pk], $rows);

        // Insert-only: an id already here belongs to a row this app created itself. Never
        // overwrite it - stop the table so nothing is copied past the clash either.
        $clash = DB::table($table)->whereIn($pk, $ids)->pluck($pk)->map(fn ($id) => (int) $id)->all();
        if ($clash !== []) {
            $result['status'] = 'clash';
            $result['notes'][] = 'id(s) already used here, not overwritten: '.implode(',', array_slice($clash, 0, 10));

            return [];
        }

        [$ready, $waiting, $orphans] = $this->checkParents($table, $rows);
        $result['orphans'] += $orphans;
        $result['held'] = array_merge($result['held'], $waiting);

        if ($this->dry) {
            foreach ($ready as $r) {
                $this->virtual[$table][(int) $r[$pk]] = true;
            }
            $result['copied'] += count($ready);

            return array_map(fn (array $r): int => (int) $r[$pk], $ready);
        }

        $copied = [];
        foreach (array_chunk($ready, 100) as $chunk) {
            try {
                DB::table($table)->insert(array_map(fn (array $r): array => $this->convertRow($table, $r, $columns), $chunk));
            } catch (Throwable $e) {
                $result['status'] = 'error';
                $result['notes'][] = 'insert failed at id '.$chunk[0][$pk].': '.Str::limit($e->getMessage(), 160);

                return $copied;
            }

            $first = (int) $chunk[0][$pk];
            $lastId = (int) end($chunk)[$pk];
            $result['copied'] += count($chunk);
            $result['ranges'][] = [$first, $lastId];

            foreach ($chunk as $row) {
                $copied[] = (int) $row[$pk];

                if (in_array($table, self::IDENTITY_TABLES, true)) {
                    $outcome = $this->linkIdentity($table, $pk, $row);
                    $result['logins'] += $outcome === 'created' ? 1 : 0;
                    $result['linked'] += $outcome === 'linked' ? 1 : 0;
                }
            }
        }

        return $copied;
    }

    private function finishTable(string $table, string $pk, int $last, array $result, int $stoppedAt): array
    {
        $newLast = max($last, $stoppedAt);
        // Waiting rows above the new mark are read again by the range anyway - keep only the rest.
        $result['held'] = array_values(array_filter(
            array_unique(array_map('intval', $result['held'])),
            fn (int $id) => $id <= $newLast,
        ));

        if ($result['orphans']) {
            $result['notes'][] = "{$result['orphans']} row(s) point at a parent missing on live too (copied as they are)";
        }
        if ($result['logins'] || $result['linked']) {
            $result['notes'][] = "{$result['logins']} new login(s), {$result['linked']} linked to an existing login (left unchanged)";
        }

        if (! $this->dry && $result['status'] === 'ok') {
            // Every live row in the range must now be here, apart from the ones waiting.
            $liveCount = $this->live->table(self::LIVE_NAMES[$table] ?? $table)->where($pk, '>', $last)->where($pk, '<=', $newLast)->count();
            $here = DB::table($table)->where($pk, '>', $last)->where($pk, '<=', $newLast)->count();
            $waitingInRange = count(array_filter($result['held'], fn (int $id) => $id > $last && $id <= $newLast));
            if ($here !== $liveCount - $waitingInRange) {
                $result['status'] = 'mismatch';
                $result['notes'][] = "count check failed: live {$liveCount}, here {$here}, waiting {$waitingInRange}";
            }
        }

        if (! $this->dry) {
            DB::table('live_sync_state')->updateOrInsert(
                ['table_name' => $table],
                ['last_id' => $newLast, 'held' => json_encode($result['held']), 'updated_at' => now()],
            );
        }

        return $result;
    }

    /**
     * Splits rows into those ready to copy and those whose parent is a new live row that has not
     * been copied yet. A parent missing on live as well is legacy data as it is - copied, counted.
     *
     * @return array{0: list<array>, 1: list<int>, 2: int}
     */
    private function checkParents(string $table, array $rows): array
    {
        $pk = self::BASELINE[$table][0];
        $waiting = [];
        $orphans = 0;

        foreach (self::PARENTS as [$child, $column, $parent, $parentKey]) {
            if ($child !== $table || ! array_key_exists($column, $rows[0] ?? []) || ! Schema::hasTable($parent)) {
                continue;
            }

            $wanted = array_values(array_unique(array_filter(array_map(fn (array $r) => (int) $r[$column], $rows))));
            if ($wanted === []) {
                continue;
            }

            $here = array_map('intval', DB::table($parent)->whereIn($parentKey, $wanted)->pluck($parentKey)->all());
            $here = array_merge($here, array_keys($this->virtual[$parent] ?? []));
            $missing = array_values(array_diff($wanted, $here));
            if ($missing === []) {
                continue;
            }

            $onLive = array_map('intval', $this->live->table(self::LIVE_NAMES[$parent] ?? $parent)->whereIn($parentKey, $missing)->pluck($parentKey)->all());

            foreach ($rows as $r) {
                $value = (int) $r[$column];
                if (! in_array($value, $missing, true)) {
                    continue;
                }
                if (in_array($value, $onLive, true)) {
                    $waiting[] = (int) $r[$pk];
                } else {
                    $orphans++;
                }
            }
        }

        $waiting = array_values(array_unique($waiting));
        $ready = array_values(array_filter($rows, fn (array $r) => ! in_array((int) $r[$pk], $waiting, true)));

        return [$ready, $waiting, $orphans];
    }

    /** The row as the import left it: local columns only, import's value rules applied. */
    private function convertRow(string $table, array $row, array $columns): array
    {
        $out = array_intersect_key($row, array_flip($columns));

        // sync-all-users: a client_users expiry before 1970 (legacy zero date) means "none".
        if ($table === 'client_users' && isset($out['expire_at']) && (string) $out['expire_at'] < '1970-01-01') {
            $out['expire_at'] = null;
        }

        // sync-all-users clears every client's legacy password.
        if ($table === 'clients' && array_key_exists('password', $out)) {
            $out['password'] = '';
        }

        return $out;
    }

    /**
     * Gives a new identity row its Laravel login exactly as sync-all-users does for a new email.
     * An email that already has a login is only linked to it - the login is left as it is.
     */
    private function linkIdentity(string $table, string $pk, array $row): string
    {
        $email = match ($table) {
            'admin' => $this->normalizeEmail($row['email'] ?? null) ?? $this->usernameToEmail($row['username'] ?? null),
            'user_register' => $this->normalizeEmail($row['Email'] ?? $row['email'] ?? null),
            default => $this->normalizeEmail($row['email'] ?? null),
        };

        if (! $email) {
            return 'skipped';
        }

        $user = User::query()->where('email', $email)->first();
        $outcome = $user ? 'linked' : 'created';

        if (! $user) {
            $user = match ($table) {
                'client_users' => $this->upsertIdentity(
                    email: $email,
                    name: trim(implode(' ', array_filter([$row['first_name'] ?? null, $row['last_name'] ?? null]))) ?: ($row['company_name'] ?? $email),
                    rawPassword: $row['password'] ?? null, defaultPassword: null, type: UserType::Portal, adminRole: null,
                ),
                'admin' => $this->upsertIdentity(
                    email: $email, name: $row['username'] ?? $email,
                    rawPassword: $row['password'] ?? null, defaultPassword: null, type: UserType::Admin, adminRole: AdminRole::SuperAdmin,
                ),
                'user_register' => $this->upsertIdentity(
                    email: $email,
                    name: trim(implode(' ', array_filter([$row['FName'] ?? null, $row['LName'] ?? null, $row['BName'] ?? null]))) ?: $email,
                    rawPassword: $row['Pass'] ?? $row['password'] ?? null, defaultPassword: null, type: UserType::Registrant, adminRole: null,
                ),
                'voc_users' => $this->newVocLogin($email),
            };
        }

        $update = ['auth_user_id' => $user->id];

        // The import's clearDuplicatedCredentials(), for this row only.
        if (in_array($table, ['client_users', 'admin'], true) && array_key_exists('password', $row)) {
            $update['password'] = '';
        }
        if ($table === 'user_register' && array_key_exists('Pass', $row)) {
            $update['Pass'] = '';
        }
        if ($table === 'voc_users' && filled($row['password'] ?? null)
            && ! $this->isBcrypt($row['password']) && ! $this->isMd5($row['password'])) {
            $update['password'] = Hash::make((string) $row['password']);
        }

        if (Schema::hasColumn($table, 'auth_user_id')) {
            DB::table($table)->where($pk, $row[$pk])->update($update);
        }

        return $outcome;
    }

    /** sync-all-users' VOCC rule: the card keeps its own password; the login gets a random one. */
    private function newVocLogin(string $email): User
    {
        $user = new User(['email' => $email]);
        $user->name = $email;
        $user->user_type = UserType::Voc;
        $user->password = Str::random(40);
        $user->save();

        return $user;
    }

    private function connectLive(): bool
    {
        $connection = (string) config('scanlink.live_db.connection', '');

        if ($connection === '') {
            $cfg = (array) config('scanlink.live_db');
            if (blank($cfg['host'] ?? null) || blank($cfg['database'] ?? null)) {
                $this->error('Live database not configured: set LIVE_DB_HOST / LIVE_DB_DATABASE / LIVE_DB_USERNAME / LIVE_DB_PASSWORD.');

                return false;
            }

            $local = (array) config('database.connections.'.config('database.default'));
            if (($local['host'] ?? null) === $cfg['host'] && ($local['database'] ?? null) === $cfg['database']) {
                $this->error('The live database is this database - refusing to sync it into itself.');

                return false;
            }

            config(['database.connections.scanlink_live' => [
                'driver' => 'mysql', 'host' => $cfg['host'], 'port' => $cfg['port'] ?? 3306,
                'database' => $cfg['database'], 'username' => $cfg['username'], 'password' => $cfg['password'],
                'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => false,
                'options' => [\PDO::ATTR_TIMEOUT => 15],
            ]]);
            $connection = 'scanlink_live';
        }

        $this->live = DB::connection($connection);

        if ($this->live->getDriverName() === 'mysql') {
            // Belt and braces: this session cannot write to live even by mistake.
            $this->live->statement('SET SESSION TRANSACTION READ ONLY');
        }

        return true;
    }

    private function ensureStateTables(): void
    {
        if (! Schema::hasTable('live_sync_state')) {
            Schema::create('live_sync_state', function ($table): void {
                $table->string('table_name', 64)->primary();
                $table->unsignedBigInteger('last_id');
                $table->longText('held')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('live_sync_runs')) {
            Schema::create('live_sync_runs', function ($table): void {
                $table->id();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->boolean('dry_run')->default(false);
                $table->string('status', 16);
                $table->longText('report');
            });
        }
    }

    private function loadState(): void
    {
        $saved = Schema::hasTable('live_sync_state')
            ? DB::table('live_sync_state')->get()->keyBy('table_name')
            : collect();

        foreach (self::BASELINE as $table => [, $first]) {
            $row = $saved->get($table);
            $this->state[$table] = [
                'last_id' => $row ? (int) $row->last_id : $first - 1,
                'held' => $row ? array_map('intval', (array) json_decode((string) $row->held, true)) : [],
            ];
        }
    }
}
