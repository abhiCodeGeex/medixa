<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\User;
use App\Notifications\SendNowResetPassword;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * "Forgot password" sent nothing (sales@nwit.com.au and a customer, Nov 2026).
 *
 * Filament queues its reset email (ShouldQueue). The server's queue is Redis and no worker
 * runs, so every reset email sat in the queue for ever. The test suite runs the queue in sync
 * mode, which is why nothing here noticed. These tests use a queue that, like the server's,
 * never delivers what is pushed to it - and the email must still go out.
 */
class PasswordResetEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'reset-me@yopmail.com',
            'status' => true,
        ]);
        $member->refresh();

        $this->user = User::query()->findOrFail($member->auth_user_id);
        $this->user->update(['user_type' => UserType::Portal, 'admin_role' => null, 'email' => 'reset-me@yopmail.com']);

        Filament::setCurrentPanel('portal');

        // Like the server: whatever is pushed onto the queue is never worked off.
        config([
            'queue.connections.no_worker' => ['driver' => 'null'],
            'queue.default' => 'no_worker',
            // Delivered into memory, not to an SMTP server.
            'mail.default' => 'array',
        ]);
    }

    #[Test]
    public function filaments_reset_email_resolves_to_the_send_now_version(): void
    {
        $notification = app(FilamentResetPassword::class, ['token' => 'abc123']);

        $this->assertInstanceOf(SendNowResetPassword::class, $notification);
        $this->assertSame('sync', $notification->connection);
        $this->assertSame('abc123', $notification->token);
    }

    #[Test]
    public function requesting_a_reset_sends_the_email_even_with_no_queue_worker(): void
    {
        Event::fake([NotificationSent::class]);

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => 'reset-me@yopmail.com'])
            ->call('request')
            ->assertHasNoFormErrors();

        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', 'reset-me@yopmail.com')->count());

        Event::assertDispatched(NotificationSent::class, function (NotificationSent $event): bool {
            return $event->notification instanceof FilamentResetPassword
                && $event->channel === 'mail'
                && $event->notifiable->is($this->user)
                && str_contains((string) $event->notification->url, '/password-reset/reset');
        });
    }

    #[Test]
    public function the_password_itself_only_changes_when_the_link_is_used(): void
    {
        // The client compared the hash before and after asking for a link: unchanged is right.
        $before = $this->user->fresh()->password;

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => 'reset-me@yopmail.com'])
            ->call('request');

        $this->assertSame($before, $this->user->fresh()->password);
    }
}
