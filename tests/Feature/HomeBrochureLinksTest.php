<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The use-case cards linked to the old site's download_file.php, which is no longer reachable.
 * They now download our own copy of each brochure (public/images/brochure -> legacy files).
 */
class HomeBrochureLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_use_case_cards_download_our_own_brochures(): void
    {
        config(['mavira.home_page' => 'scanlink']); // Mavira Health serves its own home page by default

        $response = $this->get(route('marketing.home'))->assertOk()->assertDontSee('download_file.php', false);

        foreach ([
            'ScanLink-Hotel-Surveys.pdf', 'Museum-Flyer.pdf', 'ScanLink-Intercative-Memorials.pdf',
            'Business-mobile-brochure-HR.pdf', 'ScanLink-Mobile-Surveys-2.pdf',
            'ScanLink-for-product-packaging.pdf', 'Mobile-Interactive-Workplace.pdf',
        ] as $pdf) {
            $response->assertSee('href="'.asset('images/brochure/'.$pdf).'" download', false);
        }
    }
}
