<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\QrCodeService;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Devices page: QR ID cards / NFC wristbands for participants the user manages. */
class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $participants = Participant::query()
            ->whereHas('accessGrants', fn ($q) => $q
                ->where('user_id', $request->user()->id)
                ->where('level', '>=', (int) config('medixa.manage_level', 4)))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        return view('medixa.devices.index', [
            'participants' => $participants,
            'idTypes' => (array) config('medixa.id_types', []),
        ]);
    }

    /** QR code image; anyone with access may see it (the profile page shows it too). */
    public function qr(Request $request, Participant $participant, QrCodeService $qr): Response
    {
        abort_unless(app(SectionPermissions::class)->hasAccess($request->user(), $participant), 403);

        $size = max(120, min(1200, (int) $request->query('size', 480)));
        $headers = ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store'];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="medixa-qr-'.$participant->id.'.svg"';
        }

        return response($qr->svg($participant->scanUrl(), $size), 200, $headers);
    }

    public function card(Request $request, Participant $participant, QrCodeService $qr): View
    {
        $this->authorizeManage($request, $participant);

        return view('medixa.devices.card', [
            'participant' => $participant,
            'qrSvg' => $qr->svg($participant->scanUrl(), 200),
            'scanUrl' => $participant->scanUrl(),
        ]);
    }

    public function update(Request $request, Participant $participant): RedirectResponse
    {
        $this->authorizeManage($request, $participant);

        $types = (array) config('medixa.id_types', []);
        $data = $request->validate([
            'id_type' => ['sometimes', 'required', Rule::in(array_keys($types))],
            'id_active' => ['sometimes', 'required', 'boolean'],
        ]);

        $changes = [];

        if (array_key_exists('id_type', $data) && $data['id_type'] !== $participant->id_type) {
            $changes[] = 'ID type: '.($types[$participant->id_type] ?? $participant->id_type ?? 'none').' -> '.$types[$data['id_type']];
            $participant->id_type = $data['id_type'];
        }

        if (array_key_exists('id_active', $data) && (bool) $data['id_active'] !== (bool) $participant->id_active) {
            $participant->id_active = (bool) $data['id_active'];
            $changes[] = $participant->id_active ? 'ID reactivated' : 'ID deactivated';
        }

        if ($changes) {
            $participant->save();
            app(AccessLogger::class)->log($participant, 'id_changed', null, null, implode('; ', $changes));
        }

        return redirect()->route('medixa.devices.index')
            ->with('status', $changes ? $participant->full_name.': '.implode('; ', $changes).'.' : 'No changes.');
    }

    public function replace(Request $request, Participant $participant): RedirectResponse
    {
        $this->authorizeManage($request, $participant);

        $participant->forceFill(['scan_token' => Participant::newScanToken()])->save();
        app(AccessLogger::class)->log($participant, 'id_changed', null, null, 'ID replaced: new scan URL issued, old card / tag no longer works');

        return redirect()->route('medixa.devices.index')
            ->with('status', $participant->full_name.': ID replaced. Print a new card and rewrite the NFC tag - the old one no longer works.');
    }

    private function authorizeManage(Request $request, Participant $participant): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $participant), 403);
    }
}
