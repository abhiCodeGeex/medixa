<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\PatientDocuments;
use App\Services\Medixa\SectionEntries;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * The owner's patient profile (client mock): photo, alerts, QR / scan link, every action in one
 * bar, all sections with their Show / Public / Family / Carer / Doctor ticks inline, Access &
 * Permissions, the document repository, care notes, incident reports and "Send to".
 */
class PatientProfileController extends Controller
{
    public function show(Request $request, Patient $patient, AccessLogger $logger): View
    {
        $perms = app(SectionPermissions::class);
        $owner = $request->user();
        abort_unless($perms->canManage($owner, $patient), 403);

        $patient->load('sections');
        $sections = PatientController::sectionsFor($owner, $patient);

        $alerts = [];
        foreach (SectionPresenter::ALERT_SECTIONS as $key => $tone) {
            $card = SectionPresenter::card($key, (array) ($sections[$key]['data'] ?? []));
            $alerts[$key] = [
                'label' => $card['label'],
                'tone' => $tone,
                'items' => array_map(fn (array $item): array => [
                    'title' => $item[0]['value'] ?? '',
                    'rest' => array_slice($item, 1),
                ], $card['items']),
                'fields' => $card['fields'],
            ];
        }

        // Opened from a QR / NFC scan (owner signed in) or from the portal.
        $via = in_array($request->query('via'), ['qr', 'nfc'], true) ? $request->query('via') : 'portal';
        $logger->log($patient, 'view', null, $via);

        return view('medixa.patients.full', [
            'patient' => $patient,
            'sections' => $sections,
            'alerts' => $alerts,
            'address' => trim((string) ($sections['details']['data']['address'] ?? '')),
            'documents' => app(PatientDocuments::class)->list($patient),
            'canUpload' => Route::has('medixa.patients.documents.store'),
            // Care Notes / Incident Reports cards: the newest few, "+ N more" opens the filtered list.
            'notes' => $patient->careNotes()->with('author')->where('category', '!=', 'incident')->latest()->latest('id')->limit(SectionEntries::PREVIEW)->get(),
            'incidents' => $patient->careNotes()->with('author')->where('category', 'incident')->latest()->latest('id')->limit(SectionEntries::PREVIEW)->get(),
            'notesTotal' => $patient->careNotes()->where('category', '!=', 'incident')->count(),
            'incidentsTotal' => $patient->careNotes()->where('category', 'incident')->count(),
            'displayId' => self::displayId($patient),
            'recipients' => Route::has('medixa.patients.send') ? PatientSendController::recipients($patient) : collect(),
            'hasPin' => Route::has('medixa.patients.pin.edit'),
            'noteCategories' => CareNoteController::CATEGORIES,
            'qrLink' => $patient->qrLink(),
            'hasIdCard' => Route::has('medixa.devices.card'),
            'hasQr' => Route::has('medixa.devices.qr'),
            'audiences' => SectionSettingsController::audienceLabels(),
            // Access & Permissions panel (same partial as the patient page).
            // Newest access first; the card shows the first few, "+ N more" opens the users page.
            'users' => $patient->users()->orderByDesc('medixa_patient_user.created_at')->orderBy('name')->get(),
            'available' => $owner->careUsers()->whereNotIn('id', $patient->accessGrants()->select('user_id'))->orderBy('name')->get(),
            'roles' => (array) config('medixa.roles'),
        ]);
    }

    /** The patient's ID as shown on the profile and searched for: MX-00012. */
    public static function displayId(Patient $patient): string
    {
        return 'MX-'.str_pad((string) $patient->id, 5, '0', STR_PAD_LEFT);
    }
}
