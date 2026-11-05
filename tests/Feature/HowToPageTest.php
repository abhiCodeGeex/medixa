<?php

namespace Tests\Feature;

use App\Models\HowToTutorial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * /how-to was a bare page whose links opened YouTube embed URLs in a new tab - YouTube does not
 * play those on their own. Legacy played each tutorial in a popup inside the site.
 */
class HowToPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_how_to_sits_in_the_site_layout_and_plays_every_tutorial_in_the_popup(): void
    {
        $response = $this->get(route('marketing.how-to'))
            ->assertOk()
            ->assertSee('class="mkt__header"', false)
            ->assertSee('class="mkt__footer"', false)
            ->assertSee('id="mkt-video"', false)
            ->assertDontSee('target="_blank"', false);

        foreach (HowToTutorial::catalog() as $tutorial) {
            $response->assertSee('data-video="'.e($tutorial['url']), false);
        }
    }

    public function test_the_testimonials_section_is_hidden(): void
    {
        DB::table('testimonial')->insert(['title' => 'A happy client', 'video' => 'abc123']);

        $this->get(route('marketing.home'))->assertOk()
            ->assertDontSee('What our clients say')
            ->assertDontSee('A happy client');

        config(['scanlink.show_testimonials' => true]);
        $this->get(route('marketing.home'))->assertOk()->assertSee('What our clients say');
    }
}
