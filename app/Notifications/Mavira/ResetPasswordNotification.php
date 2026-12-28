<?php

namespace App\Notifications\Mavira;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/** "Reset your Mavira Health password" email for care users. Sent straight away (no queue worker). */
class ResetPasswordNotification extends Notification
{
    public function __construct(#[SensitiveParameter] public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function resetUrl(object $notifiable): string
    {
        return route('mavira.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('Reset your Mavira Health password')
            ->greeting('Hello '.($notifiable->name ?? '').',')
            ->line('We received a request to reset the password for your Mavira Health account.')
            ->action('Reset password', $this->resetUrl($notifiable))
            ->line("This link expires in {$minutes} minutes.")
            ->line('If you did not ask for this, you can ignore this email. Your password will not change.');
    }
}
