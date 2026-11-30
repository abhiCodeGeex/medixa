<?php

namespace App\Events\Medixa;

use App\Models\Medixa\Participant;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/** A logged-in user with access scanned / tapped the participant ID (method qr|nfc|app). */
class ParticipantScanned
{
    use Dispatchable;

    public function __construct(
        public readonly Participant $participant,
        public readonly ?User $user,
        public readonly string $method = 'qr',
    ) {}
}
