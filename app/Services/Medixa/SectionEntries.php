<?php

namespace App\Services\Medixa;

use App\Models\Medixa\PatientSection;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Entries of a list section (data['items']). Every entry carries, next to its field values:
 *   _id          stable id (edit / delete links)
 *   _created_at  ISO time it was added (lists are shown newest first)
 *   _updated_at  ISO time of its last change (null until changed)
 *   _by / _by_name  who added it
 *
 * Entries saved before this existed (or by the ScanLink import / seeder) get their meta the first
 * time the section is read through here: added times keep their stored order (the last row is the
 * newest). Plain values of a section whose fields became entry fields are folded into one entry.
 */
class SectionEntries
{
    /** Shown on the profile before "+ N more". */
    public const PREVIEW = 5;

    /** Most entries one section holds. */
    public const MAX = 500;

    public const META = ['_id', '_created_at', '_updated_at', '_by', '_by_name'];

    /** Entry field definitions of a section ([] when it is not a list). @return list<array<string, mixed>> */
    public static function fields(string $key): array
    {
        return array_values((array) config('medixa.sections.'.$key.'.items.fields', []));
    }

    /**
     * The section's data with every entry carrying its meta, plain values of entry fields folded
     * into one entry. Pure: nothing is saved.
     */
    public static function normalize(string $key, ?array $data, ?Carbon $fallback = null): array
    {
        $data = (array) $data;
        $fields = self::fields($key);
        if ($fields === []) {
            return $data;
        }

        // Plain values stored under entry field names (sections that used to be one form).
        $sectionFields = array_column((array) config('medixa.sections.'.$key.'.fields', []), 'name');
        $loose = [];
        foreach ($fields as $field) {
            $name = $field['name'];
            if (array_key_exists($name, $data) && ! in_array($name, $sectionFields, true)) {
                if (self::filledValue($field, $data[$name])) {
                    $loose[$name] = $data[$name];
                }
                unset($data[$name]);
            }
        }

        $items = array_values(array_filter((array) ($data['items'] ?? []), 'is_array'));
        if ($loose !== []) {
            array_unshift($items, $loose);
        }

        $base = ($fallback ?? now())->copy();
        $count = count($items);
        foreach ($items as $i => $item) {
            if (empty($item['_id']) || ! is_string($item['_id'])) {
                $item['_id'] = strtolower((string) Str::ulid());
            }
            if (empty($item['_created_at']) || self::date($item['_created_at']) === null) {
                // Keep the stored order: the last row counts as the newest.
                $item['_created_at'] = $base->copy()->subSeconds($count - 1 - $i)->toIso8601String();
            }
            $item += ['_updated_at' => null, '_by' => null, '_by_name' => null];
            $items[$i] = $item;
        }

        if ($items !== [] || array_key_exists('items', $data)) {
            $data['items'] = $items;
        }

        return $data;
    }

    /** Give the stored row's entries their meta and save it (without touching updated_at) when anything changed. */
    public static function ensure(PatientSection $row): PatientSection
    {
        if (self::fields($row->section_key) === []) {
            return $row;
        }

        $data = $row->data === null ? null : (array) $row->data;
        $normal = self::normalize($row->section_key, $data, $row->updated_at ?? $row->created_at);
        if ($data !== null && $normal !== $data) {
            $row->timestamps = false;
            $row->data = $normal;
            $row->save();
            $row->timestamps = true;
        }

        return $row;
    }

    /**
     * Entries newest first, each as [id, created_at, updated_at, by, values (field => value)].
     *
     * @return list<array{id: string, created_at: ?Carbon, updated_at: ?Carbon, by: ?string, values: array<string, mixed>}>
     */
    public static function sorted(string $key, ?array $data): array
    {
        $out = [];
        foreach (array_values((array) (self::normalize($key, $data)['items'] ?? [])) as $pos => $item) {
            $values = array_diff_key($item, array_flip(self::META));
            $out[] = [
                'id' => (string) $item['_id'],
                'created_at' => self::date($item['_created_at'] ?? null),
                'updated_at' => self::date($item['_updated_at'] ?? null),
                'by' => isset($item['_by_name']) && $item['_by_name'] !== '' ? (string) $item['_by_name'] : null,
                'values' => $values,
                'pos' => $pos,
            ];
        }

        usort($out, function (array $a, array $b): int {
            $ta = $a['created_at']?->getTimestamp() ?? 0;
            $tb = $b['created_at']?->getTimestamp() ?? 0;

            return $tb <=> $ta ?: $b['pos'] <=> $a['pos'];
        });

        return array_map(function (array $e): array {
            unset($e['pos']);

            return $e;
        }, $out);
    }

    /**
     * Add, change or remove one entry inside a locked transaction. $change gets the normalised
     * entry list and returns the new one (or null to abort). Returns [old data, new data] or null.
     *
     * @param  callable(list<array<string, mixed>>): ?list<array<string, mixed>>  $change
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}|null
     */
    public static function write(PatientSection $row, User $by, callable $change): ?array
    {
        return DB::transaction(function () use ($row, $by, $change): ?array {
            $locked = PatientSection::query()->lockForUpdate()->findOrFail($row->id);
            $old = (array) ($locked->data ?? []);
            $data = self::normalize($locked->section_key, $old, $locked->updated_at ?? $locked->created_at);

            $items = $change(array_values((array) ($data['items'] ?? [])));
            if ($items === null) {
                return null;
            }
            $data['items'] = array_values($items);

            $locked->update(['data' => $data, 'updated_by' => $by->id]);
            $row->setRawAttributes($locked->getAttributes(), true);

            return [$old, $data];
        });
    }

    /** New entry with its meta. @param array<string, mixed> $values */
    public static function make(array $values, User $by): array
    {
        return $values + [
            '_id' => strtolower((string) Str::ulid()),
            '_created_at' => now()->toIso8601String(),
            '_updated_at' => null,
            '_by' => $by->id,
            '_by_name' => $by->name,
        ];
    }

    /** First filled-in value of an entry (its title in lists, logs and confirm boxes). */
    public static function title(string $key, array $values): string
    {
        foreach (self::fields($key) as $field) {
            $display = SectionPresenter::display((string) ($field['type'] ?? 'text'), $values[$field['name']] ?? null);
            if ($display !== null) {
                return Str::limit($display, 80);
            }
        }

        return (string) config('medixa.sections.'.$key.'.items.label', 'Entry');
    }

    /** True when the entry has at least one value (a false box does not count). */
    public static function hasValues(string $key, array $values): bool
    {
        foreach (self::fields($key) as $field) {
            if (self::filledValue($field, $values[$field['name']] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private static function filledValue(array $field, mixed $value): bool
    {
        if (($field['type'] ?? 'text') === 'boolean') {
            return $value === true || filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return filled(is_string($value) ? trim($value) : $value);
    }

    public static function date(mixed $value): ?Carbon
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
}
