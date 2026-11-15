<?php

namespace Tests\Feature;

use App\Mail\EnquiryMessage;
use App\Services\ContactCaptchaService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The solutions enquiry (/enquiry) had no captcha at all, so junk came straight through. It now
 * has the same guard as the contact form: invisible reCAPTCHA v3 with the keys set, the picture
 * captcha without them, and nothing is mailed until it passes.
 */
class EnquiryRecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY = 'https://www.google.com/recaptcha/api/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([PreventRequestForgery::class]);
    }

    private function withKeys(): void
    {
        config([
            'captcha.recaptcha.site_key' => 'test-site-key',
            'captcha.recaptcha.secret_key' => 'test-secret-key',
            'captcha.recaptcha.min_score' => 0.5,
            'captcha.recaptcha.verify_url' => self::VERIFY,
            'captcha.recaptcha.action' => 'contact',
        ]);
    }

    private function withoutKeys(): void
    {
        config(['captcha.recaptcha.site_key' => null, 'captcha.recaptcha.secret_key' => null]);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function googleSays(array $body): void
    {
        Http::fake([self::VERIFY => Http::response($body)]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function enquiry(array $overrides = []): array
    {
        return array_merge([
            'companyName' => 'Test Co',
            'contactName' => 'Pat Sender',
            'email' => 'pat@yopmail.com',
            'comments' => 'Interested in forms',
            'allOfAbove' => '1',
        ], $overrides);
    }

    #[Test]
    public function the_enquiry_page_loads_the_v3_script_for_its_form(): void
    {
        $this->withKeys();

        $page = $this->get('/enquiry')->assertOk();

        $page->assertSee('recaptcha/api.js?render=test-site-key', false);
        $page->assertSee('id="frmenquiry"', false);
        $page->assertSee('name="g-recaptcha-response"', false);
        $page->assertSee('"frmenquiry"', false);
        $page->assertDontSee('/captcha/default', false);
    }

    #[Test]
    public function without_keys_the_enquiry_page_shows_the_picture_captcha(): void
    {
        $this->withoutKeys();

        $this->get('/enquiry')
            ->assertOk()
            ->assertSee('/captcha/default', false)
            ->assertDontSee('recaptcha/api.js', false);
    }

    #[Test]
    public function a_good_score_sends_the_enquiry(): void
    {
        Mail::fake();
        $this->withKeys();
        $this->googleSays(['success' => true, 'score' => 0.9, 'action' => 'contact']);

        $this->post('/enquiry', $this->enquiry(['g-recaptcha-response' => 'a-token']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('marketing.enquiry'));

        Mail::assertSent(EnquiryMessage::class);
    }

    #[Test]
    public function a_bot_without_a_token_is_turned_away_and_nothing_is_mailed(): void
    {
        Mail::fake();
        $this->withKeys();
        Http::fake();

        $this->post('/enquiry', $this->enquiry())
            ->assertSessionHasErrors('captcha');

        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    #[Test]
    public function a_low_score_or_refused_token_is_turned_away(): void
    {
        Mail::fake();
        $this->withKeys();

        $this->googleSays(['success' => true, 'score' => 0.1, 'action' => 'contact']);
        $this->post('/enquiry', $this->enquiry(['g-recaptcha-response' => 'a-token']))
            ->assertSessionHasErrors('captcha');

        $this->googleSays(['success' => false, 'error-codes' => ['invalid-input-response']]);
        $this->post('/enquiry', $this->enquiry(['g-recaptcha-response' => 'a-token']))
            ->assertSessionHasErrors('captcha');

        Mail::assertNothingSent();
    }

    #[Test]
    public function without_keys_the_picture_captcha_is_checked(): void
    {
        Mail::fake();
        $this->withoutKeys();
        Session::put(ContactCaptchaService::SESSION_KEY, sha1('ABCD'));

        $this->post('/enquiry', $this->enquiry(['captcha' => 'WXYZ']))
            ->assertSessionHasErrors('captcha');

        Mail::assertNothingSent();

        $this->post('/enquiry', $this->enquiry(['captcha' => 'abcd']))
            ->assertSessionHasNoErrors();

        Mail::assertSent(EnquiryMessage::class);
    }

    #[Test]
    public function missing_required_fields_are_refused_before_google_is_asked(): void
    {
        Mail::fake();
        $this->withKeys();
        Http::fake();

        $this->post('/enquiry', $this->enquiry(['companyName' => '', 'g-recaptcha-response' => 'a-token']))
            ->assertSessionHasErrors('form');

        Mail::assertNothingSent();
        Http::assertNothingSent();
    }
}
