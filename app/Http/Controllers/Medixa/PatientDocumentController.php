<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\PatientDocuments;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Document repository on the patient profile: upload and delete documents (stored in the
 * details (Patient Details) section's documents field, see PatientDocuments). Same rule as editing that
 * section: the owner, or an assigned user with "Edit Profile" who can see Patient Details.
 * Downloads use the section file route (medixa.patients.sections.download).
 */
class PatientDocumentController extends Controller
{
    public const MIMES = 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt';

    /** Largest upload in KB (20 MB). */
    public const MAX_KB = 20480;

    public function __construct(
        private readonly SectionPermissions $perms,
        private readonly PatientDocuments $documents,
    ) {}

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $this->authorizeEdit($request, $patient);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.self::MAX_KB, 'mimes:'.self::MIMES],
            'name' => ['nullable', 'string', 'max:120'],
        ], [], ['file' => 'document', 'name' => 'document name']);

        $entry = $this->documents->add($patient, $request->file('file'), $validated['name'] ?? null, $request->user());

        return $this->back($patient, 'Document "'.$entry['title'].'" uploaded.');
    }

    public function destroy(Request $request, Patient $patient, int $index): RedirectResponse
    {
        $this->authorizeEdit($request, $patient);

        abort_unless($this->documents->remove($patient, $index, $request->user()), 404);

        return $this->back($patient, 'Document deleted.');
    }

    private function authorizeEdit(Request $request, Patient $patient): void
    {
        abort_unless($this->perms->canEdit($request->user(), $patient, PatientDocuments::SECTION), 403);
    }

    private function back(Patient $patient, string $status): RedirectResponse
    {
        $url = strtok(url()->previous(route('medixa.patients.show', $patient)), '#');

        return redirect()->to($url.'#documents')->with('status', $status);
    }
}
