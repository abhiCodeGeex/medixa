<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\FormBuilderQuestion;
use App\Models\Logo;
use App\Models\Profile;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Tests\TestCase;

/**
 * The recipient email for a form submission is the customer's document, not ScanLink's:
 * legacy's client_mail_for_formbuilder_answer() carried the customer's logo, the answers and
 * nothing else, and attached only files the visitor uploaded. A profile owner reported the
 * rebuild's version arriving with a ScanLink footer, the logo linking back to the site, and
 * the logo + signature PNGs listed as attachments.
 */
class FormSubmissionEmailTest extends TestCase
{
    use RefreshDatabase;

    private const ONE_PIXEL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected Client $client;

    protected Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        Storage::fake('public');

        // The Docker stack exports MAIL_MAILER=smtp into the container, which outranks the
        // array mailer phpunit.xml asks for - pin it here so the message can be inspected.
        Mail::setDefaultDriver('array');

        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);

        $this->client = Client::query()->where('url', 'acme-inspections')->firstOrFail();
        $this->profile = Profile::query()
            ->where('client_id', $this->client->id)
            ->where('code_profile_name', 'acme-forklift-a12')
            ->firstOrFail();

        $this->profile->update(['form_id' => 1, 'form_active' => true]);

        DB::table('form_builder_recipient')->insert([
            'recipient_id' => 1,
            'form_id' => 1,
            'recipient_email' => 'safety@yopmail.com',
        ]);

        // A real file on disk, so the old "embed every local image" path would have picked
        // the logo up too - the test has to tell the two behaviours apart.
        Storage::disk('public')->put('logos/acme.png', base64_decode(self::ONE_PIXEL_PNG));
        Logo::query()->create([
            'client_id' => $this->client->id,
            'profile_id' => $this->profile->id,
            'logo_name' => 'logos/acme.png',
            'is_temp' => false,
        ]);

        FormBuilderQuestion::query()->create([
            'question_id' => 7,
            'profile_id' => $this->profile->id,
            'form_id' => 1,
            'question_type_id' => 16,
            'question_text' => 'Sign here',
            'question_order' => 1,
        ]);
    }

    public function test_submission_email_carries_no_scanlink_footer_and_no_logo_link(): void
    {
        $email = $this->submitSignedForm();
        $html = (string) $email->getHtmlBody();

        $this->assertStringNotContainsString('division of', $html);
        $this->assertStringNotContainsString('>ScanLink</a>', $html);
        $this->assertStringNotContainsString('ABN 12 838 792 695', $html);

        $this->assertMatchesRegularExpression('/<p><img [^>]*alt="logo"/', $html, 'the logo is wrapped in a link');
        $this->assertStringContainsString('logos/acme.png', $html, 'the customer logo should be there, as a plain URL');
    }

    public function test_submission_email_attaches_only_the_signature_inline(): void
    {
        $email = $this->submitSignedForm();
        $html = (string) $email->getHtmlBody();

        $parts = $email->getAttachments();
        $this->assertCount(1, $parts, 'only the signature may travel as a MIME part');

        $signature = $parts[0];
        $this->assertInstanceOf(DataPart::class, $signature);
        $this->assertStringStartsWith('sig_', (string) $signature->getFilename());
        $this->assertSame(
            'inline',
            $signature->getPreparedHeaders()->get('Content-Disposition')?->getBody(),
            'the signature is drawn in the body, not offered as a download',
        );

        $this->assertMatchesRegularExpression('/<img src="cid:[^"]+" alt="Signature"/', $html);
        $this->assertStringNotContainsString('cid:logos', $html);
    }

    public function test_photos_are_drawn_in_the_body_and_documents_stay_attached(): void
    {
        FormBuilderQuestion::query()->create([
            'question_id' => 8,
            'profile_id' => $this->profile->id,
            'form_id' => 1,
            'question_type_id' => 17,
            'question_text' => 'Upload',
            'question_order' => 2,
        ]);

        $this->from("/{$this->client->url}/{$this->profile->id}")
            ->post("/{$this->client->url}/{$this->profile->id}/form", [
                'answers_file' => [
                    8 => [
                        UploadedFile::fake()->image('site-photo.jpg', 40, 30),
                        UploadedFile::fake()->create('method-statement.pdf', 12, 'application/pdf'),
                    ],
                ],
            ])->assertRedirect();

        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);

        $byDisposition = [];
        foreach ($email->getAttachments() as $part) {
            $disposition = (string) $part->getPreparedHeaders()->get('Content-Disposition')?->getBody();
            $byDisposition[str_starts_with($disposition, 'inline') ? 'inline' : 'attachment'][] = (string) $part->getFilename();
        }

        // The customer asked for no image attachments: the photo is in the body only.
        $this->assertCount(1, $byDisposition['inline'] ?? []);
        $this->assertMatchesRegularExpression('/\.jpe?g$/i', $byDisposition['inline'][0]);
        $this->assertSame(1, preg_match_all('/<img[^>]+src="cid:/i', (string) $email->getHtmlBody()));

        // A document is not a picture - it still arrives as a file to open.
        $this->assertCount(1, $byDisposition['attachment'] ?? []);
        $this->assertStringEndsWith('.pdf', $byDisposition['attachment'][0]);
    }

    private function submitSignedForm(): Email
    {
        $this->from("/{$this->client->url}/{$this->profile->id}")
            ->post("/{$this->client->url}/{$this->profile->id}/form", [
                'answers_meta' => [
                    7 => [
                        'name' => ['Jane Doe'],
                        'signature' => ['data:image/png;base64,'.self::ONE_PIXEL_PNG],
                    ],
                ],
            ])->assertRedirect();

        $sent = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent, 'exactly one recipient email expected');

        $email = $sent->last()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);

        return $email;
    }
}
