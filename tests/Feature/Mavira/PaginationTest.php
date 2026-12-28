<?php

namespace Tests\Feature\Mavira;

use App\Models\Mavira\AccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Care pages use the Mavira Health pagination, not Laravel's Tailwind one (huge unstyled arrows). */
class PaginationTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

    public function test_reports_use_the_mavira_pagination(): void
    {
        $patient = $this->patientFor();
        for ($i = 0; $i < 30; $i++) {
            AccessLog::query()->create(['patient_id' => $patient->id, 'action' => 'scan', 'method' => 'qr', 'ip' => '10.0.0.1']);
        }

        $page = $this->actingAs($patient->owner)->get(route('mavira.reports.index'))->assertOk();
        $page->assertSee('class="mx-pager"', false)
            ->assertSee('Showing 1–25 of', false)
            ->assertSee('Next ›', false)
            ->assertDontSee('relative inline-flex', false); // Laravel's Tailwind markup

        $this->actingAs($patient->owner)->get(route('mavira.reports.index', ['page' => 2]))
            ->assertOk()->assertSee('‹ Previous', false)->assertSee('aria-current="page">2<', false);
    }

    public function test_no_care_view_uses_the_default_pagination(): void
    {
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views/mavira'))) as $file) {
            if ($file->isFile() && str_contains((string) file_get_contents($file->getPathname()), '->links()')) {
                $offenders[] = $file->getPathname();
            }
        }

        $this->assertSame([], $offenders, 'Use ->links(\'mavira.partials.pagination\') in: '.implode(', ', $offenders));
    }
}
