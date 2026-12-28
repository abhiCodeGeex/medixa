<?php

namespace Tests\Feature\Mavira;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UpgradeDatabaseTest extends TestCase
{
    use MaviraTestHelpers;
    use RefreshDatabase;

    public function test_an_old_database_keeps_its_data_and_has_nothing_left_to_migrate(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $this->makeOld();
        DB::table('notifications')->insert([
            'id' => 'n1', 'type' => 'App\\Notifications\\Medixa\\PatientAlert', 'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $owner->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('mavira:upgrade-database')->assertSuccessful();

        $this->assertDatabaseHas('mavira_patients', ['id' => $patient->id]);
        $this->assertFalse(Schema::hasTable('medixa_patients'));
        $this->assertDatabaseHas('notifications', ['id' => 'n1', 'type' => 'App\\Notifications\\Mavira\\PatientAlert']);
        $this->artisan('migrate')->expectsOutputToContain('Nothing to migrate')->assertSuccessful();

        // Again: nothing to do, nothing lost.
        $this->artisan('mavira:upgrade-database')->assertSuccessful();
        $this->assertDatabaseHas('mavira_patients', ['id' => $patient->id]);
    }

    public function test_migrate_refuses_to_make_empty_tables_beside_old_data(): void
    {
        $this->makeOld();

        $this->expectExceptionMessage('mavira:upgrade-database');
        $this->artisan('migrate')->run();
    }

    public function test_it_stops_when_both_names_exist(): void
    {
        Schema::create('medixa_patients', fn ($table) => $table->id());

        $this->artisan('mavira:upgrade-database')->assertFailed();
        $this->assertTrue(Schema::hasTable('medixa_patients'));
        $this->assertTrue(Schema::hasTable('mavira_patients'));
    }

    private function makeOld(): void
    {
        $names = collect(Schema::getTables())->pluck('name')->filter(fn (string $name): bool => str_starts_with($name, 'mavira_'));
        foreach ($names as $name) {
            Schema::rename($name, 'medixa_'.substr($name, 7));
        }
        foreach (DB::table('migrations')->where('migration', 'like', '%mavira%')->pluck('migration') as $name) {
            DB::table('migrations')->where('migration', $name)->update(['migration' => str_replace('mavira', 'medixa', $name)]);
        }
    }
}
