<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FormBuilderQuestion;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Profile 6567: the Line Dividers around a Text item did not show on the card. The scan page
 * printed every display item's question_text, and a divider (type 13) or blank space (14) has
 * none. Legacy (views/mobile/index.php) drew them as <hr> and <br><br>.
 */
class FormDisplayItemsTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->create(['url' => 'display-items-client']);
        $this->profile = Profile::factory()->create(['client_id' => $this->client->id, 'form_is_enable' => true]);
    }

    private function item(int $id, int $type, string $text = ''): void
    {
        FormBuilderQuestion::query()->create([
            'question_id' => $id,
            'profile_id' => $this->profile->id,
            'form_id' => 1,
            'question_type_id' => $type,
            'question_text' => $text,
            'is_mandatory' => false,
        ]);
    }

    #[Test]
    public function line_dividers_around_text_are_drawn(): void
    {
        $this->item(801, 13);
        $this->item(802, 2, 'Test');
        $this->item(803, 13);

        $html = $this->get("/{$this->client->url}/{$this->profile->id}")->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, '<hr class="sl-fb-divider">'));
        $this->assertStringContainsString('Test', $html);
    }

    #[Test]
    public function blank_space_is_drawn_as_two_line_breaks(): void
    {
        $this->item(811, 2, 'Above');
        $this->item(812, 14);
        $this->item(813, 2, 'Below');

        $html = $this->get("/{$this->client->url}/{$this->profile->id}")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/id="fb-q-812"[^>]*>\s*<br><br>/', $html);
    }
}
