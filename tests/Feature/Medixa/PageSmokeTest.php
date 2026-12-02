<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Participant;
use App\Models\User;
use Database\Seeders\MedixaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Opens every website page as each demo level (1-4) and as a guest, with the demo data,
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
            '/care', '/care/participants', '/care/participants/create', '/care/care-notes', '/care/alerts',
            '/care/team', '/care/access', '/care/devices', '/care/orders', '/care/orders/new', '/care/reports',
            '/care/settings', '/care/settings/two-factor',
            "/care/participants/{$p->id}", "/care/participants/{$p->id}/notes", "/care/participants/{$p->id}/edit",
            "/care/participants/{$p->id}/settings", "/care/participants/{$p->id}/access", "/care/participants/{$p->id}/id-card",
            "/care/participants/{$p->id}/sections/medical", "/care/participants/{$p->id}/sections/emergency",
        ];
    }

    public function test_every_care_page_works_for_every_level(): void
    {
        $this->seed(MedixaDemoSeeder::class);
        $alex = Participant::query()->where('first_name', 'Alex')->firstOrFail();

        $users = [
            'level 4' => 'level4@yopmail.com',
            'level 3' => 'level3@yopmail.com',
            'level 2' => 'level2@yopmail.com',
            'level 1' => 'level1@yopmail.com',
        ];

        $problems = [];
        foreach ($users as $role => $email) {
            $user = User::query()->where('email', $email)->firstOrFail();
            foreach ($this->carePages($alex) as $url) {
                $status = $this->actingAs($user)->get($url)->getStatusCode();
                // 200 page, 302 redirect (e.g. no organisation yet), 403 not allowed for this level. Never 404/500.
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
