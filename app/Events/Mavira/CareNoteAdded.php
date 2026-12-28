<?php

namespace App\Events\Mavira;

use App\Models\Mavira\CareNote;
use Illuminate\Foundation\Events\Dispatchable;

/** A care note was added (dispatched by CareNoteController::store). */
class CareNoteAdded
{
    use Dispatchable;

    public function __construct(public readonly CareNote $note) {}
}
