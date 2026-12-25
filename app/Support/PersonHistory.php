<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Lang;

/** Says in words what an entry of the audit trail means on a person's page. The trail itself is not touched: it keeps codes, and names no one. */
class PersonHistory
{
    /** Fields whose name on the form is not the name of their column. */
    private const FIELDS = ['card_number' => 'card', 'department_id' => 'department', 'user_id' => 'account'];

    /**
     * @return array{text: string, request: ?int, given: string[], removed: string[]}
     */
    public static function describe(AuditLog $entry): array
    {
        $data = (array) $entry->metadata;
        $key = match ($entry->action) {
            'access.changed' => 'changed.'.($data['kind'] ?? 'access'),
            'person.merged' => empty($data['filled']) ? 'merged' : 'merged_filled',
            default => str_replace('person.', '', $entry->action),
        };
        $line = 'ui.history.'.$key;
        $given = $removed = [];
        foreach ((array) ($data['changes'] ?? []) as $change) {
            if (! preg_match('/^([+-])(?:(card)|\w+:\d+ (.+))$/u', (string) $change, $part)) {
                continue;
            }
            $name = $part[2] !== '' ? __('ui.person.card') : $part[3];
            $part[1] === '+' ? $given[] = $name : $removed[] = $name;
        }

        return [
            // An action this page does not know yet is shown by its code, never as a missing translation.
            'text' => Lang::has($line) && is_string(__($line)) ? __($line, [
                'fields' => self::fields((array) ($data['fields'] ?? $data['filled'] ?? [])),
                'date' => isset($data['left_on']) ? date('d/m/Y', (int) strtotime((string) $data['left_on'])) : '',
                'kept' => (int) ($data['kept'] ?? 0),
                'removed' => (int) ($data['removed'] ?? 0),
            ]) : $entry->action,
            'request' => isset($data['request']) ? (int) $data['request'] : null,
            'given' => $given,
            'removed' => $removed,
        ];
    }

    /** @param string[] $columns */
    private static function fields(array $columns): string
    {
        return implode(', ', array_map(function (string $column) {
            $name = self::FIELDS[$column] ?? $column;

            return match (true) {
                Lang::has("ui.history.fields.$name") => __("ui.history.fields.$name"),
                Lang::has("ui.person.$name") => __("ui.person.$name"),
                default => $column,
            };
        }, $columns));
    }
}
