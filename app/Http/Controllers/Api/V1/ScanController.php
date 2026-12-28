<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\Mavira\PatientScanned;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mavira\PatientResource;
use App\Models\Mavira\Patient;
use App\Services\Mavira\AccessLogger;
use App\Services\Mavira\SectionPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/scan - turns what a QR code / NFC tag holds (the scan URL .../m/{token},
 * optionally ?t=nfc, or the bare token) into a patient id for a signed-in user.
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

        $raw = trim((string) ($data['url'] ?? $data['token'] ?? ''));
        [$token, $viaNfc] = self::parse($raw);
        $patient = $token !== null ? Patient::query()->where('scan_token', $token)->first() : null;

        // QR codes and wristbands hold the patient's short link (PatientLinks), not /m/{token}.
        if (! $patient && $raw !== '' && str_starts_with($raw, 'http')) {
            $short = rtrim($raw, '/');
            $patient = Patient::query()->where('qr_short_url', $short)->first();
            if (! $patient && ($patient = Patient::query()->where('nfc_short_url', $short)->first())) {
                $viaNfc = true;
            }
        }
        $source = $data['source'] ?? ($viaNfc ? 'nfc' : 'qr');

        if (! $patient) {
            return response()->json(['error' => 'unknown_id', 'message' => 'This code is not a Mavira Health ID.'], 404);
        }

        if (! $patient->id_active) {
            return response()->json(['error' => 'id_inactive', 'message' => 'This Mavira Health ID is no longer active.'], 404);
        }

        $user = $request->user();
        if (! $perms->hasAccess($user, $patient)) {
            return response()->json(['error' => 'no_access', 'message' => 'You do not have access to this patient.'], 403);
        }

        $logger->log($patient, 'scan', null, 'app', 'Scanned in the app ('.$source.')');
        PatientScanned::dispatch($patient, $user, 'app');

        $resource = (new PatientResource($patient->refresh()))->resolve($request);

        return response()->json([
            'patient_id' => $patient->id,
            'source' => $source,
            'patient' => $resource,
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
