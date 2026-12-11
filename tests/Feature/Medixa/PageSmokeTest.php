<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Participant;
use App\Models\User;
use Database\Seeders\MedixaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Opens every website page as each demo account (owner, doctor, carer, family) and as a guest, with the demo data,
 * and fails on any server error or an unexpected status. Catches pages that break for one role only.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function envOverrides(): array
    {
        // The real site: ScanLink off, 2FA rule as shipped is not under test here.
        return ['MEDIXA_SCANLINK_SITE' => 'false'];
    }

    /** @return list<string> */
    private function carePages(Participant $p): array
    {
        return [
            '/care', '/care/patients', '/care/patients/create', '/care/care-notes', '/care/alerts',
            '/care/users', '/care/users/create', '/care/devices', '/care/orders', '/care/orders/new', '/care/reports',
            '/care/settings', '/care/settings/two-factor', '/care/notifications',
            "/care/patients/{$p->id}", "/care/patients/{$p->id}/notes", "/care/patients/{$p->id}/edit",
            "/care/patients/{$p->id}/settings", "/care/patients/{$p->id}/id-card",
            "/care/patients/{$p->id}/sections/details", "/care/patients/{$p->id}/sections/medications",
            "/care/patients/{$p->id}/sections/red_alerts", "/care/patients/{$p->id}/sections/high_risk",
        ];
    }

    public function test_every_care_page_works_for_every_account(): void
    {
        // Alerts page and Orders are switched off for now; smoke-test them too.
        config(['medixa.features.alerts_page' => true, 'medixa.features.orders' => true]);
        $this->seed(MedixaDemoSeeder::class);
        $alex = Participant::query()->where('first_name', 'Alex')->firstOrFail();

        $users = [
            'owner' => 'level4@yopmail.com',
            'doctor' => 'level3@yopmail.com',
            'carer' => 'level2@yopmail.com',
            'family' => 'level1@yopmail.com',
        ];

        $problems = [];
        foreach ($users as $role => $email) {
            $user = User::query()->where('email', $email)->firstOrFail();
            foreach ($this->carePages($alex) as $url) {
                $status = $this->actingAs($user)->get($url)->getStatusCode();
                // 200 page, 302 redirect, 403 not allowed for this account. Never 404/500.
                if (! in_array($status, [200, 302, 403], true)) {
                    $problems[] = "{$role} {$url} => {$status}";
                }
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    public function test_public_pages_work_for_guests(): void
    {
        $this->seed(MedixaDemoSeeder::class);
        $alex = Participant::query()->where('first_name', 'Alex')->firstOrFail();

        $problems = [];
        foreach (['/', '/how-it-works', '/ndis-providers', '/id-and-wristband', '/security', '/resources', '/privacy-policy', '/terms-of-use',
            '/contact-us', '/care/login', '/care/register', '/care/forgot-password', '/care/app', '/m/'.$alex->scan_token] as $url) {
            $status = $this->get($url)->getStatusCode();
            if ($status !== 200) {
                $problems[] = "{$url} => {$status}";
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    public function test_old_scanlink_pages_never_show_on_the_medixa_site(): void
    {
        $problems = [];
        foreach (['/pricing', '/faq', '/how-to', '/contact', '/enquiry', '/voclogin', '/portal-login', '/solutions/for-you',
            '/solutions/workplace', '/privacy', '/terms', '/portal', '/portal/login'] as $url) {
            $response = $this->get($url);
            $status = $response->getStatusCode();
            // Redirect to the Medixa equivalent, or not found. Never a ScanLink page.
            if (! ($response->isRedirect() || $status === 404) || str_contains((string) $response->getContent(), 'ScanLink')) {
                $problems[] = "{$url} => {$status}";
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }
}
