<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\Medixa\ParticipantScanned;
use App\Http\Controllers\Controller;
use App\Http\Resources\Medixa\ParticipantResource;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/scan - turns what a QR code / NFC tag holds (the scan URL .../m/{token},
 * optionally ?t=nfc, or the bare token) into a participant id for a signed-in user.
 */
class ScanController extends Controller
{
    private const TOKEN = '[A-Za-z0-9]{10,100}';

    public function resolve(Request $request, SectionPermissions $perms, AccessLogger $logger): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required_without:url', 'nullable', 'string', 'max:2048'],
            'url' => ['required_without:token', 'nullable', 'string', 'max:2048'],
            'source' => ['nullable', 'in:qr,nfc,manual'],
        ]);

        [$token, $viaNfc] = self::parse((string) ($data['url'] ?? $data['token'] ?? ''));
        $source = $data['source'] ?? ($viaNfc ? 'nfc' : 'qr');

        $participant = $token !== null ? Participant::query()->where('scan_token', $token)->first() : null;

        if (! $participant) {
            return response()->json(['error' => 'unknown_id', 'message' => 'This code is not a Medixa ID.'], 404);
        }

        if (! $participant->id_active) {
            return response()->json(['error' => 'id_inactive', 'message' => 'This Medixa ID is no longer active.'], 404);
        }

        $user = $request->user();
        if (! $perms->hasAccess($user, $participant)) {
            return response()->json(['error' => 'no_access', 'message' => 'You do not have access to this participant.'], 403);
        }

        $logger->log($participant, 'scan', null, 'app', 'Scanned in the app ('.$source.')');
        ParticipantScanned::dispatch($participant, $user, 'app');

        return response()->json([
            'participant_id' => $participant->id,
            'source' => $source,
            'participant' => (new ParticipantResource($participant->refresh()))->resolve($request),
        ]);
    }

    /**
     * Accepts "https://host/m/{token}", "https://host/m/{token}?t=nfc", "/m/{token}" or "{token}".
     *
     * @return array{0: ?string, 1: bool} [token, came from an NFC tag]
     */
    public static function parse(string $input): array
    {
        $input = trim($input);
        $nfc = (bool) preg_match('/[?&]t=nfc\b/i', $input);

        if (preg_match('#/m/('.self::TOKEN.')(?:[/?\#]|$)#', $input, $m)) {
            return [$m[1], $nfc];
        }

        if (preg_match('/^'.self::TOKEN.'$/', $input)) {
            return [$input, false];
        }

        return [null, $nfc];
    }
}
