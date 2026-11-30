<?php

namespace App\Events\Medixa;

use App\Models\Medixa\CareNote;
use Illuminate\Foundation\Events\Dispatchable;

/** A care note was added (dispatched by CareNoteController::store). */
class CareNoteAdded
{
    use Dispatchable;

    public function __construct(public readonly CareNote $note) {}
}
