<?php

namespace App\Notifications\Medixa;

use App\Models\Medixa\Patient;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "<Editor> updated Red Alerts for <Patient>": sent by email and to the bell (database) when the
 * Red Alerts or High Risk Health Conditions section of a patient changes. Recipients and the
 * change check: App\Services\Medixa\SectionChangeNotifier.
 */
class SectionAlertUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  list<string>  $lines  the section's current content, one line per item / field */
    public function __construct(
        public readonly int $patientId,
        public readonly string $patientName,
        public readonly string $sectionKey,
        public readonly string $sectionLabel,
        public readonly string $editorName,
        public readonly array $lines,
    ) {}

    public static function make(Patient $patient, string $sectionKey, User $editor, array $lines): self
    {
        return new self(
            $patient->id,
            $patient->full_name,
            $sectionKey,
            (string) config('medixa.sections.'.$sectionKey.'.label', $sectionKey),
            (string) $editor->name,
            array_values($lines),
        );
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return filled($notifiable->email ?? null) ? ['mail', 'database'] : ['database'];
    }

    public function title(): string
    {
        return $this->editorName.' updated '.$this->sectionLabel.' for '.$this->patientName;
    }

    public function url(): string
    {
        return route('medixa.patients.show', $this->patientId);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'alert_type' => 'section_updated',
            'section' => $this->sectionKey,
            'title' => $this->title(),
            'body' => $this->lines === [] ? 'No items listed now.' : implode("\n", $this->lines),
            'patient_id' => $this->patientId,
            'url' => $this->url(),
            'editor' => $this->editorName,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title())
            ->greeting($this->sectionLabel.' updated')
            ->line($this->title().'.');

        if ($this->lines === []) {
            $mail->line('There are no '.$this->sectionLabel.' listed for '.$this->patientName.' now.');
        } else {
            $mail->line('Current '.$this->sectionLabel.':');
            foreach ($this->lines as $line) {
                $mail->line('• '.$line);
            }
        }

        return $mail->action('Open patient', $this->url());
    }
}
