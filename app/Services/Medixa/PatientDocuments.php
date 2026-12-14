<?php

namespace App\Services\Medixa;

use App\Models\Medixa\Patient;
use App\Models\Medixa\PatientSection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;
use Throwable;

/**
 * The patient's document repository. Documents are stored in the 'documents' files field of the
 * 'details' (Patient Details) section, in the same entry format SectionController uses
 * (name, path, size, uploaded_at) plus title, mime, uploaded_by_id and uploaded_by_name.
 * Entries uploaded through the section form have no title / uploader: the original file name and
 * null are used instead.
 */
class PatientDocuments
{
    public const SECTION = 'details';

    public const FIELD = 'documents';

    public const DISK = 'local';

    public function __construct(private readonly AccessLogger $logger) {}

    /**
     * Stored documents, newest first.
     *
     * @return list<array{index:int, name:string, file_name:string, url:string, size:int, mime:?string, uploaded_at:?Carbon, uploaded_by:?string}>
     */
    public function list(Patient $patient): array
    {
        $out = [];
        foreach ($this->stored($patient->section(self::SECTION)) as $index => $file) {
            if (! is_array($file) || empty($file['path'])) {
                continue;
            }
            $fileName = (string) ($file['name'] ?? basename((string) $file['path']));
            $title = trim((string) ($file['title'] ?? ''));

            $out[] = [
                'index' => $index,
                'name' => $title !== '' ? $title : $fileName,
                'file_name' => $fileName,
                'url' => route('medixa.patients.sections.download', [$patient, self::SECTION, self::FIELD, $index]),
                'size' => (int) ($file['size'] ?? 0),
                'mime' => $file['mime'] ?? self::guessMime($fileName),
                'uploaded_at' => self::date($file['uploaded_at'] ?? null),
                'uploaded_by' => isset($file['uploaded_by_name']) && $file['uploaded_by_name'] !== '' ? (string) $file['uploaded_by_name'] : null,
            ];
        }

        // Newest first; undated (legacy) entries last, later positions before earlier ones.
        usort($out, function (array $a, array $b): int {
            $ta = $a['uploaded_at']?->getTimestamp();
            $tb = $b['uploaded_at']?->getTimestamp();
            if ($ta !== $tb) {
                return $ta === null ? 1 : ($tb === null ? -1 : $tb <=> $ta);
            }

            return $b['index'] <=> $a['index'];
        });

        return $out;
    }

    /** Store an upload and append it to the documents field. Returns the stored entry. */
    public function add(Patient $patient, UploadedFile $file, ?string $name, User $by): array
    {
        $original = $file->getClientOriginalName();
        $title = trim((string) $name);
        if ($title === '') {
            $title = pathinfo($original, PATHINFO_FILENAME) ?: $original;
        }

        $entry = [
            'name' => $original,
            'path' => $file->store('medixa/patients/'.$patient->id, self::DISK),
            'size' => $file->getSize(),
            'uploaded_at' => now()->toIso8601String(),
            'title' => Str::limit($title, 120, ''),
            'mime' => $file->getClientMimeType() ?: null,
            'uploaded_by_id' => $by->id,
            'uploaded_by_name' => $by->name,
        ];

        DB::transaction(function () use ($patient, $entry, $by): void {
            $row = $this->lockedRow($patient);
            $data = (array) ($row->data ?? []);
            $files = $this->stored($row);
            $files[] = $entry;
            $data[self::FIELD] = $files;
            $row->update(['data' => $data, 'updated_by' => $by->id]);
        });

        $this->logger->log($patient, 'edit_section', self::SECTION, 'portal', 'Document added: '.$entry['title']);

        return $entry;
    }

    /** Remove the document at $index (position in the stored field) and delete its file. False when missing. */
    public function remove(Patient $patient, int $index, User $by): bool
    {
        $removed = DB::transaction(function () use ($patient, $index, $by): ?array {
            $row = $this->lockedRow($patient);
            $files = $this->stored($row);
            if (! isset($files[$index])) {
                return null;
            }
            $removed = $files[$index];
            array_splice($files, $index, 1);
            $data = (array) ($row->data ?? []);
            $data[self::FIELD] = $files;
            $row->update(['data' => $data, 'updated_by' => $by->id]);

            return (array) $removed;
        });

        if ($removed === null) {
            return false;
        }

        if (! empty($removed['path'])) {
            Storage::disk(self::DISK)->delete($removed['path']);
        }

        $label = trim((string) ($removed['title'] ?? '')) ?: (string) ($removed['name'] ?? 'file');
        $this->logger->log($patient, 'edit_section', self::SECTION, 'portal', 'Document removed: '.$label);

        return true;
    }

    /** @return list<mixed> */
    private function stored(PatientSection $row): array
    {
        return array_values((array) (((array) ($row->data ?? []))[self::FIELD] ?? []));
    }

    private function lockedRow(Patient $patient): PatientSection
    {
        $id = $patient->section(self::SECTION)->id;

        return PatientSection::query()->lockForUpdate()->findOrFail($id);
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private static function guessMime(string $fileName): ?string
    {
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        return $ext === '' ? null : (MimeTypes::getDefault()->getMimeTypes($ext)[0] ?? null);
    }
}
