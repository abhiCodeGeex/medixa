<?php

namespace App\Jobs\Medixa;

use App\Models\Medixa\Patient;
use App\Services\Medixa\PatientLinks;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Makes a patient's QR and wristband short links in the background (new patient / replaced ID). */
class EnsurePatientShortLinks implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $patientId) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(PatientLinks $links): void
    {
        $patient = Patient::query()->find($this->patientId);
        if (! $patient) {
            return;
        }

        // Service unreachable: retry a couple of times; pages keep showing the long link meanwhile
        // and try again themselves later.
        if (! $links->ensure($patient, force: true) && $this->attempts() < $this->tries) {
            $this->release(60);
        }
    }
}
