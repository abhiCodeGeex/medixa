<?php

namespace App\Events\Medixa;

use App\Models\Medixa\Patient;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Someone needs the patient's carers: the public emergency view was opened, or a responder
 * pressed "Alert carers" (kind = view|alert) with an optional message and location.
 */
class EmergencyAccessed
{
    use Dispatchable;

    public function __construct(
        public readonly Patient $patient,
        public readonly string $kind = 'view',
        public readonly string $method = 'qr',
        public readonly ?string $message = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
    ) {}
}
