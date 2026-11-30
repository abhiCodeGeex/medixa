<?php

namespace App\Notifications\Medixa;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** "Confirm your email" for new Medixa care accounts. Sent straight away (no queue worker). */
class VerifyEmailNotification extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute('medixa.verification.verify', now()->addMinutes(60), [
            'id' => $notifiable->getKey(),
            'hash' => sha1((string) $notifiable->email),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your Medixa email address')
            ->greeting('Hello '.($notifiable->name ?? '').',')
            ->line('Please confirm your email address to finish setting up your Medixa account.')
            ->action('Confirm email', $this->verificationUrl($notifiable))
            ->line('This link expires in 60 minutes. If you did not create a Medixa account, you can ignore this email.');
    }
}
