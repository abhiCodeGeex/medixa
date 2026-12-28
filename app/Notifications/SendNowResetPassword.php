<?php

namespace App\Notifications;

use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;

/**
 * Filament's "reset your password" email, sent at once instead of through the queue.
 *
 * Filament marks its ResetPassword notification ShouldQueue. The app's queue is Redis and no
 * queue worker runs (nothing else in Mavira Health is queued - every other email is sent in the
 * request), so reset emails were pushed onto the queue and never sent: the client and their
 * customers asked for a link and nothing arrived. Pinning it to the sync connection sends it
 * within the request, like every other email, with no worker to keep alive on any server.
 *
 * Same class, same mail, same link; only where it is delivered from changes. Bound in place of
 * Filament's class in AppServiceProvider, which Filament resolves through the container.
 */
class SendNowResetPassword extends FilamentResetPassword
{
    public function __construct(#[\SensitiveParameter] $token)
    {
        parent::__construct($token);

        $this->onConnection('sync');
    }
}
