<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * ScanLink as the first client, with an admin login and an API key. Safe to re-run: an
     * existing ScanLink client and admin are left alone and keep their key.
     */
    public function run(): void
    {
        $client = Client::query()->firstOrCreate(['name' => 'ScanLink']);

        $email = (string) env('SEED_ADMIN_EMAIL', 'scanlink-admin@yopmail.com');

        if (! User::query()->where('email', $email)->exists()) {
            $password = (string) env('SEED_ADMIN_PASSWORD', Str::password(16, symbols: false));

            User::query()->create([
                'client_id' => $client->id,
                'name' => 'ScanLink Admin',
                'email' => $email,
                'password' => $password,
            ]);

            $this->command?->info("Admin login: {$email} / {$password}");
        }

        if (! $client->api_key_prefix) {
            $this->command?->info('ScanLink API key (set as TINYURL_SERVICE_KEY in ScanLink): '.$client->issueApiKey());
        }
    }
}
