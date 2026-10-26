<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FormBuilderAnswer;
use App\Models\FormBuilderQuestion;
use App\Models\FormBuilderQuestionOption;
use App\Models\Profile;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Mandatory answers the browser cannot enforce by itself (profile 4045): a checkbox group,
 * a document menu, every row of a grid, and drawn signatures. The page now checks them before
 * sending; these pin the server side, which must refuse them too.
 */
class MandatoryFormAnswersTest extends TestCase
{
    use RefreshDatabase;

    private const SIG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private Client $client;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([PreventRequestForgery::class]);
        Mail::fake();

        $this->client = Client::factory()->create(['url' => 'mandatory-test-client']);
        $this->profile = Profile::factory()->create(['client_id' => $this->client->id, 'form_is_enable' => true]);
    }

    private function question(int $id, int $type, array $extra = []): FormBuilderQuestion
    {
        return FormBuilderQuestion::query()->create(array_merge([
            'question_id' => $id,
            'profile_id' => $this->profile->id,
            'form_id' => 1,
            'question_type_id' => $type,
            'question_text' => 'Question '.$id,
            'is_mandatory' => true,
        ], $extra));
    }

    private function option(int $questionId, string $name, int $kind): void
    {
        FormBuilderQuestionOption::query()->create([
            'question_id' => $questionId,
            'option_name' => $name,
            'question_option_type_id' => $kind,
        ]);
    }

    private function submit(array $payload)
    {
        return $this->post("/{$this->client->url}/{$this->profile->id}/form", $payload);
    }

    #[Test]
    public function an_unticked_mandatory_checkbox_is_refused(): void
    {
        $q = $this->question(701, 4);
        $this->option(701, 'Yes', 0);

        $this->submit(['answers' => []])->assertSessionHasErrors('q_701');
        $this->assertSame(0, FormBuilderAnswer::query()->count());

        $this->submit(['answers' => [701 => ['Yes']]])->assertSessionHasNoErrors();
        $this->assertSame(1, FormBuilderAnswer::query()->where('question_id', $q->question_id)->count());
    }

    #[Test]
    public function a_mandatory_grid_needs_every_row_answered(): void
    {
        $this->question(702, 7);
        $this->option(702, 'Row A', 5);
        $this->option(702, 'Row B', 5);
        $this->option(702, 'Good', 6);
        $this->option(702, 'Bad', 6);

        $this->submit(['answers' => [702 => ['Row A' => 'Good']]])->assertSessionHasErrors('q_702');
        $this->assertSame(0, FormBuilderAnswer::query()->count());

        $this->submit(['answers' => [702 => ['Row A' => 'Good', 'Row B' => 'Bad']]])->assertSessionHasNoErrors();
    }

    #[Test]
    public function a_mandatory_signature_needs_the_drawing_not_just_a_name(): void
    {
        $this->question(703, 16, ['include_name' => true]);

        $this->submit(['answers_meta' => [703 => ['name' => ['Ann'], 'signature' => ['']]]])
            ->assertSessionHasErrors('q_703');
        $this->assertSame(0, FormBuilderAnswer::query()->count());

        // A second "Add another" entry left unsigned is refused as well.
        $this->submit(['answers_meta' => [703 => ['name' => ['Ann', 'Bob'], 'signature' => [self::SIG, '']]]])
            ->assertSessionHasErrors('q_703');

        $this->submit(['answers_meta' => [703 => ['name' => ['Ann'], 'signature' => [self::SIG]]]])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function a_mandatory_participant_with_a_signature_pad_needs_the_drawing(): void
    {
        $this->question(704, 18, ['participant_include_signature' => true]);

        $this->submit(['answers' => [704 => 'Ann'], 'answers_meta' => [704 => ['signature' => '']]])
            ->assertSessionHasErrors('q_704');

        $this->submit(['answers' => [704 => 'Ann'], 'answers_meta' => [704 => ['signature' => self::SIG]]])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function a_mandatory_signature_panel_needs_every_part_that_is_switched_on(): void
    {
        $this->question(707, 16, ['include_name' => true, 'include_employer' => true, 'include_email' => true, 'include_phone' => true]);
        $full = ['name' => ['Ann'], 'employer' => ['Acme'], 'email' => ['ann@yopmail.com'], 'phone' => ['0400000000'], 'signature' => [self::SIG]];

        foreach (['employer', 'email', 'phone'] as $part) {
            $this->submit(['answers_meta' => [707 => array_merge($full, [$part => ['']])]])->assertSessionHasErrors('q_707');
        }
        $this->assertSame(0, FormBuilderAnswer::query()->count());

        $this->submit(['answers_meta' => [707 => $full]])->assertSessionHasNoErrors();
    }

    #[Test]
    public function a_mandatory_participant_needs_the_employer_when_it_is_switched_on(): void
    {
        // With a signature pad (single participant).
        $this->question(708, 18, ['participant_include_signature' => true, 'participant_include_employer' => true]);

        $this->submit(['answers' => [708 => 'Ann'], 'answers_meta' => [708 => ['employer' => '', 'signature' => self::SIG]]])
            ->assertSessionHasErrors('q_708');

        $this->submit(['answers' => [708 => 'Ann'], 'answers_meta' => [708 => ['employer' => 'Acme', 'signature' => self::SIG]]])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function every_added_participant_needs_an_employer(): void
    {
        // Without a pad: "Add another" rows, each with its own employer.
        $this->question(709, 18, ['participant_include_employer' => true]);

        $this->submit(['answers' => [709 => ['Ann', 'Bob']], 'answers_meta' => [709 => ['employer' => ['Acme', '']]]])
            ->assertSessionHasErrors('q_709');

        $this->submit(['answers' => [709 => ['Ann', 'Bob']], 'answers_meta' => [709 => ['employer' => ['Acme', 'Beta']]]])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function the_page_stars_and_requires_every_part_of_a_mandatory_participant(): void
    {
        $this->question(710, 18, ['participant_include_signature' => true, 'participant_include_employer' => true]);

        $html = $this->get("/{$this->client->url}/{$this->profile->id}")->getContent();

        $this->assertMatchesRegularExpression('/Employer \/ company <span class="mandatory_field">\*<\/span><\/label>\s*<input type="text" name="answers_meta\[710\]\[employer\]"[^>]*required/', $html);
        $this->assertMatchesRegularExpression('/<label>Signature <span class="mandatory_field">\*<\/span><\/label>/', $html);
    }

    #[Test]
    public function the_page_marks_mandatory_questions_and_no_longer_requires_every_document(): void
    {
        $this->question(705, 4);
        $this->option(705, 'Yes', 0);
        $this->question(706, 23, ['question_text' => 'Read these']);

        $html = $this->get("/{$this->client->url}/{$this->profile->id}")->getContent();

        $this->assertStringContainsString('data-sl-mandatory="1" data-sl-type="4"', $html);
        $this->assertStringContainsString('window.slMissingMandatory', $html);
        $this->assertDoesNotMatchRegularExpression('/name="answers\[706\]\[\]"[^>]*required/', $html);
    }
}
