<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Full profile view (owner of the patient only): photo, alerts, QR / scan link, every action in
 * one bar, all sections with their Show / Public / Family / Carer / Doctor ticks inline, the
 * Access & Permissions panel, documents and recent care notes.
 */
class ParticipantProfileController extends Controller
{
    public function show(Request $request, Participant $participant, AccessLogger $logger): View
    {
        $perms = app(SectionPermissions::class);
        $owner = $request->user();
        abort_unless($perms->canManage($owner, $participant), 403);

        $participant->load('sections');
        $sections = ParticipantController::sectionsFor($owner, $participant);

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

        $documents = [];
        foreach ($sections as $key => $s) {
            foreach ((array) ($s['def']['fields'] ?? []) as $field) {
                if (($field['type'] ?? null) !== 'files') {
                    continue;
                }
                foreach (array_values((array) ($s['data'][$field['name']] ?? [])) as $i => $file) {
                    if (! is_array($file)) {
                        continue;
                    }
                    $documents[] = [
                        'name' => (string) ($file['name'] ?? 'File '.($i + 1)),
                        'size' => (int) ($file['size'] ?? 0),
                        'section' => (string) ($s['def']['label'] ?? $key),
                        'url' => route('medixa.participants.sections.download', [$participant, $key, $field['name'], $i]),
                    ];
                }
            }
        }

        $logger->log($participant, 'view', null, 'portal');

        return view('medixa.participants.full', [
            'participant' => $participant,
            'sections' => $sections,
            'alerts' => $alerts,
            'address' => trim((string) ($sections['details']['data']['address'] ?? '')),
            'documents' => $documents,
            'notes' => $participant->careNotes()->with('author')->latest()->limit(3)->get(),
            'notesCount' => $participant->careNotes()->count(),
            'noteCategories' => CareNoteController::CATEGORIES,
            'qrLink' => $participant->qrLink(),
            'hasIdCard' => Route::has('medixa.devices.card'),
            'hasQr' => Route::has('medixa.devices.qr'),
            'audiences' => SectionSettingsController::audienceLabels(),
            // Access & Permissions panel (same partial as the patient page).
            'users' => $participant->users()->orderBy('name')->get(),
            'available' => $owner->careUsers()->whereNotIn('id', $participant->accessGrants()->select('user_id'))->orderBy('name')->get(),
            'roles' => (array) config('medixa.roles'),
        ]);
    }
}
