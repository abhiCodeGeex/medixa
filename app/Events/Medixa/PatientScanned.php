<?php

namespace App\Events\Medixa;

use App\Models\Medixa\Patient;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/** A logged-in user with access scanned / tapped the patient ID (method qr|nfc|app). */
class PatientScanned
{
    use Dispatchable;

    public function __construct(
        public readonly Patient $patient,
        public readonly ?User $user,
        public readonly string $method = 'qr',
    ) {}
}
