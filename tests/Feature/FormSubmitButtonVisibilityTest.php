<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FormBuilderQuestion;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Profile 6568: a form made only of buttons showed a Submit button, so visitors pressed it and
 * customers received empty submissions. Legacy (views/mobile/index.php) printed Submit only when
 * the form had at least one field to fill in; text, headings, images, dividers, spacers and
 * web-link / document buttons do not count.
 */
class FormSubmitButtonVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private const SUBMIT = 'class="submit-btn" type="submit" value="Submit"';

    private Client $client;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->create(['url' => 'submit-button-client']);
        $this->profile = Profile::factory()->create(['client_id' => $this->client->id, 'form_is_enable' => true]);
    }

    private function question(int $id, int $type): void
    {
        FormBuilderQuestion::query()->create([
            'question_id' => $id,
            'profile_id' => $this->profile->id,
            'form_id' => 1,
            'question_type_id' => $type,
            'question_text' => 'Item '.$id,
            'is_mandatory' => false,
        ]);
    }

    private function page()
    {
        return $this->get("/{$this->client->url}/{$this->profile->id}")->assertOk();
    }

    #[Test]
    public function a_form_of_only_buttons_and_display_items_has_no_submit_button(): void
    {
        // web link button, document button, text, heading, sub heading, divider, blank space
        foreach ([20, 21, 2, 10, 12, 13, 14] as $i => $type) {
            $this->question(900 + $i, $type);
        }

        $this->page()->assertDontSee(self::SUBMIT, false);
    }

    #[Test]
    public function one_field_to_fill_in_brings_the_submit_button_back(): void
    {
        $this->question(910, 20);   // web link button
        $this->question(911, 21);   // document button
        $this->question(912, 1);    // text field

        $this->page()->assertSee(self::SUBMIT, false);
    }

    #[Test]
    public function every_answerable_type_counts_as_an_input(): void
    {
        foreach ([1, 3, 4, 5, 6, 7, 8, 9, 15, 16, 17, 18, 19, 22, 23, 24, 25] as $type) {
            FormBuilderQuestion::query()->where('profile_id', $this->profile->id)->delete();
            $this->question(920 + $type, $type);

            $this->page()->assertSee(self::SUBMIT, false);
        }
    }
}
