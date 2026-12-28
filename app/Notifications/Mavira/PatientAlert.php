<?php

namespace App\Notifications\Mavira;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A Mavira Health patient alert: always in the in-app inbox (database), by email when wanted. */
class PatientAlert extends Notification
{
    public function __construct(
        public readonly string $alertType,
        public readonly string $title,
        public readonly string $body,
        public readonly int $patientId,
        public readonly ?string $url = null,
        public readonly bool $viaEmail = false,
        public readonly array $extra = [],
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->viaEmail && filled($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'alert_type' => $this->alertType,
            'title' => $this->title,
            'body' => $this->body,
            'patient_id' => $this->patientId,
            'url' => $this->url,
            'map_url' => $this->extra['map_url'] ?? null,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title)
            ->greeting($this->alertType === 'emergency_alert' ? 'Urgent alert' : 'Mavira Health alert')
            ->line($this->title);

        foreach (explode("\n", $this->body) as $line) {
            if (trim($line) !== '') {
                $mail->line($line);
            }
        }

        if ($this->url) {
            $mail->action('Open patient', $this->url);
        }

        return config('mavira.features.alerts_page', false)
            ? $mail->line('You can change which alerts you get under Alerts in Mavira Health.')
            : $mail;
    }
}
