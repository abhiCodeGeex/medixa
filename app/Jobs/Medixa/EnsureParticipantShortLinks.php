<?php

namespace App\Jobs\Medixa;

use App\Models\Medixa\Participant;
use App\Services\Medixa\ParticipantLinks;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Makes a participant's QR and wristband short links in the background (new participant / replaced ID). */
class EnsureParticipantShortLinks implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $participantId) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(ParticipantLinks $links): void
    {
        $participant = Participant::query()->find($this->participantId);
        if (! $participant) {
            return;
        }

        // Service unreachable: retry a couple of times; pages keep showing the long link meanwhile
        // and try again themselves later.
        if (! $links->ensure($participant, force: true) && $this->attempts() < $this->tries) {
            $this->release(60);
        }
    }
}
