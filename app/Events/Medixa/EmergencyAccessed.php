<?php

namespace App\Events\Medixa;

use App\Models\Medixa\Participant;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Someone needs the participant's carers: the public emergency view was opened, or a responder
 * pressed "Alert carers" (kind = view|alert) with an optional message and location.
 */
class EmergencyAccessed
{
    use Dispatchable;

    public function __construct(
        public readonly Participant $participant,
        public readonly string $kind = 'view',
        public readonly string $method = 'qr',
        public readonly ?string $message = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
    ) {}
}
