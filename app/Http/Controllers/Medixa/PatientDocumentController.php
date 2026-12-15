<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\PatientDocuments;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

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

    public const PER_PAGE = 10;

    public const TYPES = ['pdf' => 'PDF', 'image' => 'Image', 'document' => 'Word / text', 'spreadsheet' => 'Spreadsheet', 'other' => 'Other'];

    public function __construct(
        private readonly SectionPermissions $perms,
        private readonly PatientDocuments $documents,
    ) {}

    /** Every document, newest first, 10 a page, with filters (name, type, upload date). */
    public function index(Request $request, Patient $patient): View|RedirectResponse
    {
        abort_unless($this->perms->canView($request->user(), $patient, PatientDocuments::SECTION), 403);

        $all = $this->documents->list($patient);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => in_array($request->query('type'), array_keys(self::TYPES), true) ? (string) $request->query('type') : '',
            'from' => self::day($request->query('from')),
            'to' => self::day($request->query('to')),
        ];

        $matches = array_values(array_filter($all, function (array $doc) use ($filters): bool {
            if ($filters['q'] !== '' && mb_stripos($doc['name'].' '.$doc['file_name'], $filters['q']) === false) {
                return false;
            }
            if ($filters['type'] !== '' && self::type($doc) !== $filters['type']) {
                return false;
            }
            $day = $doc['uploaded_at']?->copy()->setTimezone(config('app.timezone'))->toDateString();
            if ($filters['from'] !== null && ($day === null || $day < $filters['from'])) {
                return false;
            }

            return ! ($filters['to'] !== null && ($day === null || $day > $filters['to']));
        }));

        $page = max(1, $request->integer('page', 1));
        $last = max(1, (int) ceil(count($matches) / self::PER_PAGE));
        if ($page > $last) {
            return redirect()->to(route('medixa.patients.documents.index', [$patient, 'page' => $last] + array_filter($request->except('page'))));
        }

        return view('medixa.patients.documents', [
            'patient' => $patient,
            'documents' => new LengthAwarePaginator(
                array_slice($matches, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
                count($matches), self::PER_PAGE, $page,
                ['path' => $request->url(), 'query' => $request->except('page')],
            ),
            'total' => count($all),
            'filters' => $filters,
            'filtered' => $filters['q'] !== '' || $filters['type'] !== '' || $filters['from'] || $filters['to'],
            'types' => self::TYPES,
            'canUpload' => $this->perms->canEdit($request->user(), $patient, PatientDocuments::SECTION),
        ]);
    }

    /** Kind of document for the type filter. */
    public static function type(array $doc): string
    {
        $mime = (string) ($doc['mime'] ?? '');
        $ext = strtolower(pathinfo((string) $doc['file_name'], PATHINFO_EXTENSION));

        return match (true) {
            str_starts_with($mime, 'image/') => 'image',
            $ext === 'pdf' || $mime === 'application/pdf' => 'pdf',
            in_array($ext, ['doc', 'docx', 'txt'], true) => 'document',
            in_array($ext, ['xls', 'xlsx'], true) => 'spreadsheet',
            default => 'other',
        };
    }

    private static function day(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : null;
    }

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
