<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\QrCodeService;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Devices page: QR ID cards / NFC wristbands for patients the user manages. */
class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $patients = Patient::query()
            ->managedBy($request->user())
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        return view('medixa.devices.index', [
            'patients' => $patients,
            'idTypes' => (array) config('medixa.id_types', []),
        ]);
    }

    /** QR code image; anyone with access may see it (the profile page shows it too). */
    public function qr(Request $request, Patient $patient, QrCodeService $qr): Response
    {
        abort_unless(app(SectionPermissions::class)->hasAccess($request->user(), $patient), 403);

        $size = max(120, min(1200, (int) $request->query('size', 480)));
        $headers = ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store'];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="medixa-qr-'.$patient->id.'.svg"';
        }

        return response($qr->svg($patient->qrLink(), $size), 200, $headers);
    }

    public function card(Request $request, Patient $patient, QrCodeService $qr): View
    {
        $this->authorizeManage($request, $patient);

        return view('medixa.devices.card', [
            'patient' => $patient,
            'qrSvg' => $qr->svg($patient->qrLink(), 200),
            'qrLink' => $patient->qrLink(),
            'nfcLink' => $patient->nfcLink(),
        ]);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizeManage($request, $patient);

        $types = (array) config('medixa.id_types', []);
        $data = $request->validate([
            'id_type' => ['sometimes', 'required', Rule::in(array_keys($types))],
            'id_active' => ['sometimes', 'required', 'boolean'],
        ]);

        $changes = [];

        if (array_key_exists('id_type', $data) && $data['id_type'] !== $patient->id_type) {
            $changes[] = 'ID type: '.($types[$patient->id_type] ?? $patient->id_type ?? 'none').' -> '.$types[$data['id_type']];
            $patient->id_type = $data['id_type'];
        }

        if (array_key_exists('id_active', $data) && (bool) $data['id_active'] !== (bool) $patient->id_active) {
            $patient->id_active = (bool) $data['id_active'];
            $changes[] = $patient->id_active ? 'ID reactivated' : 'ID deactivated';
        }

        if ($changes) {
            $patient->save();
            app(AccessLogger::class)->log($patient, 'id_changed', null, null, implode('; ', $changes));
        }

        return redirect()->route('medixa.devices.index')
            ->with('status', $changes ? $patient->full_name.': '.implode('; ', $changes).'.' : 'No changes.');
    }

    public function replace(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizeManage($request, $patient);

        $patient->forceFill(['scan_token' => Patient::newScanToken()])->save();
        app(AccessLogger::class)->log($patient, 'id_changed', null, null, 'ID replaced: new scan URL issued, old card / tag no longer works');

        return redirect()->route('medixa.devices.index')
            ->with('status', $patient->full_name.': ID replaced. Print a new card and rewrite the NFC tag - the old one no longer works.');
    }

    private function authorizeManage(Request $request, Patient $patient): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $patient), 403);
    }
}
