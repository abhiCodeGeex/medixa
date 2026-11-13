<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * scanlink:sync-new-from-live against a second database standing in for live (legacy schema:
 * portal users in `users`). Ids start above the 13 Nov 2026 export's (clients 518, client_users 652,
 * profiles 6943, qrimage 10679).
 */
class SyncNewFromLiveTest extends TestCase
{
    use RefreshDatabase;

    private int $typeId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.live_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        config(['scanlink.live_db.connection' => 'live_test']);
        DB::purge('live_test');

        $live = Schema::connection('live_test');
        $live->create('clients', function (Blueprint $t): void {
            $t->integer('id')->primary();
            $t->string('client_name');
            $t->string('email');
            $t->string('password');
            $t->string('url');
        });
        $live->create('users', function (Blueprint $t): void {
            $t->integer('id')->primary();
            $t->integer('client_id');
            $t->string('email');
            $t->string('password');
            $t->string('first_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('expire_at')->nullable();
        });
        $live->create('profiles', function (Blueprint $t): void {
            $t->integer('id')->primary();
            $t->integer('client_id');
            $t->integer('type_id');
            $t->string('name');
        });
        $live->create('qrimage', function (Blueprint $t): void {
            $t->integer('id')->primary();
            $t->integer('profile_id');
            $t->string('qrimg_name');
        });

        $this->typeId = EquipmentType::factory()->create()->id;
    }

    private function live(): \Illuminate\Database\Connection
    {
        return DB::connection('live_test');
    }

    private function seedLiveCustomer(int $clientId = 600, int $userId = 700, int $profileId = 7000, string $email = 'new-owner@yopmail.com'): void
    {
        $this->live()->table('clients')->insert(['id' => $clientId, 'client_name' => 'Live Co', 'email' => $email, 'password' => 'legacy', 'url' => 'live-co-'.$clientId]);
        $this->live()->table('users')->insert(['id' => $userId, 'client_id' => $clientId, 'email' => strtoupper($email), 'password' => md5('secret'), 'first_name' => 'Ann', 'last_name' => 'Lee', 'expire_at' => '0000-00-00 00:00:00']);
        $this->live()->table('profiles')->insert(['id' => $profileId, 'client_id' => $clientId, 'type_id' => $this->typeId, 'name' => 'Live profile']);
        $this->live()->table('qrimage')->insert(['id' => $profileId + 4000, 'profile_id' => $profileId, 'qrimg_name' => 'images/qrcode/CSQRIMG'.$profileId.'.png']);
    }

    #[Test]
    public function new_live_rows_are_copied_with_their_ids_and_converted_as_the_import_did(): void
    {
        $this->seedLiveCustomer();
        // Below the import's first new id: already here since 11 Sep, never read again.
        $this->live()->table('clients')->insert(['id' => 10, 'client_name' => 'Old', 'email' => 'old@yopmail.com', 'password' => 'x', 'url' => 'old-one']);

        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0])->assertSuccessful();

        $client = DB::table('clients')->find(600);
        $this->assertSame('Live Co', $client->client_name);
        $this->assertSame('', $client->password, 'client passwords are cleared, as the import did');
        $this->assertNull(DB::table('clients')->find(10));

        // Live `users` lands in client_users, linked to a new Laravel login built by the import's rules.
        $member = DB::table('client_users')->find(700);
        $this->assertSame('', $member->password);
        $this->assertNull($member->expire_at, 'a legacy zero expiry means none');
        $login = User::query()->find($member->auth_user_id);
        $this->assertSame('new-owner@yopmail.com', $login->email);
        $this->assertSame('portal', $login->user_type->value);
        $this->assertSame('Ann Lee', $login->name);
        $this->assertSame(md5('secret'), $login->getRawOriginal('password'), 'legacy MD5 kept for sign-in upgrade');

        $this->assertSame(600, (int) DB::table('profiles')->find(7000)->client_id);
        $this->assertSame('images/qrcode/CSQRIMG7000.png', DB::table('qrimage')->find(11000)->qrimg_name);

        // A second run finds nothing new and changes nothing.
        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0])->assertSuccessful();
        $this->assertSame(1, DB::table('client_users')->where('id', 700)->count());
        $this->assertSame(1, User::query()->where('email', 'new-owner@yopmail.com')->count());
        $this->assertSame(7000, (int) DB::table('live_sync_state')->where('table_name', 'profiles')->value('last_id'));
    }

    #[Test]
    public function an_existing_login_is_only_linked_never_changed(): void
    {
        $existing = User::factory()->create(['email' => 'new-owner@yopmail.com', 'name' => 'Keep Me']);
        $hash = $existing->getRawOriginal('password');
        $this->seedLiveCustomer();

        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0])->assertSuccessful();

        $existing->refresh();
        $this->assertSame('Keep Me', $existing->name);
        $this->assertSame($hash, $existing->getRawOriginal('password'));
        $this->assertSame($existing->id, (int) DB::table('client_users')->find(700)->auth_user_id);
    }

    #[Test]
    public function an_id_already_used_here_is_never_overwritten_and_the_run_stops(): void
    {
        $this->seedLiveCustomer();
        // The new app created profile 7000 itself, in the range live is about to use.
        $client = Client::factory()->create(['id' => 599]);
        Profile::factory()->create(['id' => 7000, 'client_id' => $client->id, 'type_id' => $this->typeId, 'name' => 'Made here']);

        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0])->assertFailed();

        $this->assertSame('Made here', DB::table('profiles')->find(7000)->name);
        $this->assertSame(599, (int) DB::table('profiles')->find(7000)->client_id);
        // The QR image belongs to live's profile 7000, not this one - it is not attached to it.
        $this->assertNull(DB::table('qrimage')->find(11000));
        $this->assertSame('stopped', DB::table('live_sync_runs')->value('status'));
    }

    #[Test]
    public function a_child_waits_for_a_parent_that_has_not_arrived_then_follows_it(): void
    {
        $this->seedLiveCustomer();

        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0, '--table' => ['qrimage']])->assertSuccessful();
        $this->assertNull(DB::table('qrimage')->find(11000), 'its profile is a new live row not copied yet');
        $this->assertSame([11000], json_decode(DB::table('live_sync_state')->where('table_name', 'qrimage')->value('held'), true));

        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0])->assertSuccessful();
        $this->assertSame(7000, (int) DB::table('qrimage')->find(11000)->profile_id);
        $this->assertSame([], json_decode(DB::table('live_sync_state')->where('table_name', 'qrimage')->value('held'), true));
    }

    #[Test]
    public function the_nightly_run_is_paused_unless_switched_on(): void
    {
        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'scanlink:sync-new-from-live'));
        $this->assertNotNull($event, 'still scheduled, only gated');

        config(['scanlink.live_sync_enabled' => false]);
        $this->assertFalse($event->filtersPass($this->app));

        config(['scanlink.live_sync_enabled' => true]);
        $this->assertTrue($event->filtersPass($this->app));
    }

    #[Test]
    public function a_dry_run_writes_nothing(): void
    {
        $this->seedLiveCustomer();

        $this->artisan('scanlink:sync-new-from-live', ['--settle' => 0, '--dry-run' => true])
            ->expectsOutputToContain('would copy 4 row(s)')
            ->assertSuccessful();

        $this->assertNull(DB::table('clients')->find(600));
        $this->assertNull(DB::table('client_users')->find(700));
        $this->assertFalse(Schema::hasTable('live_sync_state'));
        $this->assertSame(0, User::query()->where('email', 'new-owner@yopmail.com')->count());
    }
}
