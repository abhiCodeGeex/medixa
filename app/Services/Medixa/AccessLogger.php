<?php

namespace App\Services\Medixa;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Participant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Writes the audit trail. Actions in use: scan, view, edit_section, toggle_section,
 *  permissions_changed, invite, invite_accepted, access_changed, access_revoked,
 *  care_note_added, id_changed, participant_created, participant_updated, emergency_view. */
class AccessLogger
{
    public function log(?Participant $participant, string $action, ?string $sectionKey = null, ?string $method = null, ?string $detail = null): AccessLog
    {
        $request = request();

        $log = AccessLog::query()->create([
            'participant_id' => $participant?->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'method' => $method,
            'section_key' => $sectionKey,
            'detail' => $detail === null ? null : Str::limit($detail, 250),
            'ip' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);

        if ($participant && in_array($action, ['scan', 'view', 'emergency_view'], true)) {
            $participant->forceFill(['last_accessed_at' => now()])->saveQuietly();
        }

        return $log;
    }
}
