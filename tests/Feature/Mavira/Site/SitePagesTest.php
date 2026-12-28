<?php

namespace Tests\Feature\Mavira\Site;

use App\Mail\Mavira\ContactMessageMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Mavira Health marketing pages (mavira.site.*) and the contact form.
 */
class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string, string}> */
    public static function pages(): array
    {
        return [
            'how it works' => ['mavira.site.how-it-works', '/how-it-works', 'How Mavira Health works'],
            'ndis providers' => ['mavira.site.ndis-providers', '/ndis-providers', 'Mavira Health for NDIS providers'],
            'id and wristband' => ['mavira.site.id-wristband', '/id-and-wristband', 'Mavira Health ID card and wristband'],
            'security' => ['mavira.site.security', '/security', 'Security at Mavira Health'],
            'resources' => ['mavira.site.resources', '/resources', 'Resources and FAQ'],
            'privacy' => ['mavira.site.privacy', '/privacy-policy', 'Privacy policy'],
            'terms' => ['mavira.site.terms', '/terms-of-use', 'Terms of use'],
            'contact' => ['mavira.site.contact', '/contact-us', 'Contact us'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders_with_its_heading(string $name, string $uri, string $h1): void
    {
        $this->assertSame(url($uri), route($name));

        $this->get($uri)->assertOk()
            ->assertSee('<h1>'.e($h1).'</h1>', false)
            ->assertSee('/images/mavira/logo.svg', false)
            ->assertDontSee('ScanLink');
    }

    public function test_home_page_follows_the_design_and_keeps_the_login_form(): void
    {
        config(['mavira.home_page' => 'mavira']);

        $this->get('/')->assertOk()
            ->assertSee('Trusted information.')
            ->assertSee('Healthier lives.')
            ->assertSee('/images/mavira/logo.svg', false)
            ->assertSee('action="'.route('mavira.login.submit').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Simple to access.')
            ->assertSee('Everyone sees what they need.')
            ->assertSee('Get started with Mavira Health')
            ->assertSee(route('mavira.site.how-it-works'), false)
            ->assertDontSee('ScanLink');
    }

    public function test_legal_pages_are_marked_as_drafts(): void
    {
        $this->get('/privacy-policy')->assertSee('Draft — to be reviewed by Mavira Health')->assertSee('Privacy Act 1988');
        $this->get('/terms-of-use')->assertSee('Draft — to be reviewed by Mavira Health');
    }

    public function test_resources_mentions_the_mobile_app_is_coming_soon(): void
    {
        $this->get('/resources')->assertSee('Mobile app — coming soon');
    }

    public function test_contact_form_sends_mail_to_the_mavira_inbox(): void
    {
        Mail::fake();
        config(['mail.from.address' => 'hello@mavira.test']);

        $this->post('/contact-us', [
            'name' => 'Sam Carer',
            'email' => 'sam@example.com',
            'organisation' => 'Example Supports',
            'message' => 'We would like a demo.',
            'website' => '',
        ])->assertRedirect(route('mavira.site.contact'))
            ->assertSessionHas('status', "Thanks — we'll be in touch.");

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail): bool {
            return $mail->hasTo('hello@mavira.test')
                && $mail->senderEmail === 'sam@example.com'
                && $mail->organisation === 'Example Supports'
                && str_contains($mail->render(), 'We would like a demo.');
        });

        $this->get('/contact-us')->assertSee("Thanks — we'll be in touch.");
    }

    public function test_contact_form_validates_required_fields(): void
    {
        Mail::fake();

        $this->from('/contact-us')->post('/contact-us', ['email' => 'not-an-email'])
            ->assertRedirect('/contact-us')
            ->assertSessionHasErrors(['name', 'email', 'message'])
            ->assertSessionDoesntHaveErrors(['organisation']);

        Mail::assertNothingSent();
    }

    public function test_honeypot_blocks_bots(): void
    {
        Mail::fake();

        $this->from('/contact-us')->post('/contact-us', [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'message' => 'Buy now',
            'website' => 'https://spam.example',
        ])->assertSessionHasErrors('website');

        Mail::assertNothingSent();
    }

    public function test_contact_form_is_throttled(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact-us', ['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hi']);
        }

        $this->post('/contact-us', ['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hi'])->assertStatus(429);
    }
}
