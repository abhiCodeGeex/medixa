<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        // Never let Docker's environment override phpunit.xml. Every automated test
        // must boot against an isolated in-memory sqlite DB and an in-memory (array)
        // cache — the container sets CACHE_STORE=redis, and phpunit.xml's array value
        // is not forced, so persisted settings (e.g. label / form-builder prices) would
        // otherwise leak between test runs.
        // Overrides first: with + the left-hand key wins.
        foreach ($this->envOverrides() + [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            // The real TinyURL token lives in the container's .env. Opening a profile editor
            // calls ProfileQrService::ensureFor(), which shortens through the live API when a
            // token is set — so tests were minting real short links for fake localhost
            // profiles in the account, and URL assertions depended on the network.
            'SCANLINK_SHORT_URL_API_TOKEN' => '',
            // Same for the local TinyURL service: tests that need short links fake it themselves.
            'TINYURL_SERVICE_URL' => '',
            'TINYURL_SERVICE_KEY' => '',
            // Inherited ScanLink tests cover every template; MedixaSetupTest covers the filter.
            'MEDIXA_ENABLED_TEMPLATES' => '*',
            // Inherited ScanLink portal tests need the portal on; MedixaAccountRulesTest turns it off.
            'MEDIXA_SCANLINK_SITE' => 'true',
            // Feature tests act as level 3-4 users without an authenticator; MedixaAccountRulesTest
            // checks the requirement itself.
            'MEDIXA_2FA_REQUIRED_FROM_LEVEL' => '0',
            // The container's MAIL_MAILER=smtp (Mailpit) would otherwise win over phpunit.xml,
            // and every test email landed in the local Mailpit inbox.
            'MAIL_MAILER' => 'array',
            // Same for the container's QUEUE_CONNECTION=redis: queued jobs from tests went to the
            // real local queue, where the worker ran them against the dev database.
            'QUEUE_CONNECTION' => 'sync',
        ] as $key => $value) {
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        return parent::createApplication();
    }

    /**
     * Env values a test class needs before the app (and its Filament panels) boot,
     * e.g. ['MEDIXA_SCANLINK_SITE' => 'false']. They win over the defaults above.
     *
     * @return array<string, string>
     */
    protected function envOverrides(): array
    {
        return [];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase resets the DB but not the cache; flush so cached settings
        // (Setting::valueFor) never leak between tests.
        Cache::flush();
    }
}
