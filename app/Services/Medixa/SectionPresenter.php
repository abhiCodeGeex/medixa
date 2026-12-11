<?php

namespace App\Services\Medixa;

use Illuminate\Support\Carbon;

/**
 * Read-only presentation of a section's stored data (plain fields + list items), shared by the
 * public scan page and the API. Only filled-in values are returned.
 */
class SectionPresenter
{
    /** Section keys shown first, in their own colour, on the scan page and the profile header. */
    public const ALERT_SECTIONS = ['red_alerts' => 'red', 'high_risk' => 'orange'];

    /**
     * @return array{key: string, label: string, tone: ?string, list: bool, count: ?int,
     *     fields: list<array{label: string, value: string}>,
     *     items: list<list<array{label: string, value: string}>>}
     */
    public static function card(string $key, ?array $data): array
    {
        $definition = (array) config('medixa.sections.'.$key, []);
        $data = (array) $data;

        $items = [];
        foreach (array_values((array) ($data['items'] ?? [])) as $item) {
            $values = self::values((array) ($definition['items']['fields'] ?? []), (array) $item);
            if ($values !== []) {
                $items[] = $values;
            }
        }

        $isList = ! empty($definition['items']['fields']);

        return [
            'key' => $key,
            'label' => (string) ($definition['label'] ?? $key),
            'tone' => self::ALERT_SECTIONS[$key] ?? null,
            'list' => $isList,
            'count' => $isList ? count($items) : null,
            'fields' => self::values((array) ($definition['fields'] ?? []), $data),
            'items' => $items,
        ];
    }

    /** Alert sections first, the rest in the given order. @param list<string> $keys @return list<string> */
    public static function alertsFirst(array $keys): array
    {
        $alerts = array_values(array_intersect(array_keys(self::ALERT_SECTIONS), $keys));

        return array_values(array_merge($alerts, array_diff($keys, $alerts)));
    }

    /**
     * Filled-in fields as label + display text (file fields are left out: files are never public).
     *
     * @param  list<array<string, mixed>>  $fields
     * @return list<array{label: string, value: string}>
     */
    public static function values(array $fields, array $data): array
    {
        $out = [];
        foreach ($fields as $field) {
            $type = (string) ($field['type'] ?? 'text');
            if ($type === 'files') {
                continue;
            }
            $display = self::display($type, $data[$field['name']] ?? null);
            if ($display !== null) {
                $out[] = ['label' => (string) $field['label'], 'value' => $display];
            }
        }

        return $out;
    }

    /** Display text of one value; null when empty. A false boolean counts as empty. */
    public static function display(string $type, mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        if ($type === 'boolean') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : null;
        }

        if ($type === 'date' && is_string($value)) {
            try {
                return Carbon::parse($value)->format('j M Y');
            } catch (\Throwable) {
                return $value;
            }
        }

        if ($type === 'files') {
            $count = count((array) $value);

            return $count.' file'.($count === 1 ? '' : 's');
        }

        return is_array($value) ? implode(', ', array_map('strval', $value)) : (string) $value;
    }
}
