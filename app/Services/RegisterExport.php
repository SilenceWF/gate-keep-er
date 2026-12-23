<?php

namespace App\Services;

use App\Exports\Table;
use App\Models\CatalogItem;
use App\Models\Grant;
use App\Models\Person;

/** The register as a workbook for auditors: who holds what now, every grant ever, and the doors that open. */
class RegisterExport
{
    public function __construct(private Register $register, private RegisterImport $import) {}

    public function workbook(): Table
    {
        $columns = $this->import->config()['columns'];
        $categories = $this->register->categories();
        $people = Person::with(['department', 'activeGrants'])->orderByRaw('left_on is not null')->orderBy('name')->get();

        $rows = [];
        $late = [];
        $doorRows = [];
        foreach ($people as $i => $p) {
            $grants = $p->activeGrants;
            $named = fn (string $type, ?array $ids = null) => $grants->where('type', $type)->when($ids !== null, fn ($g) => $g->whereIn('target_id', $ids))
                ->map(fn ($g) => $this->register->name($type, $g->target_id))->sort()->implode(', ');
            $row = [$i + 1, $p->name, $p->department?->label(), $p->username, __('ui.kinds.'.$p->kind)];
            foreach ($categories as $c) {
                $ids = CatalogItem::where('category', $c['key'])->pluck('id')->all();
                $row[] = $named('item', $ids);
            }
            $rows[] = array_map([$this, 'safe'], [...$row, $p->card_number,
                implode(', ', array_filter([$named('site'), $named('group'), $named('door')])),
                $p->started_on?->format('d/m/Y'), $p->left_on?->format('d/m/Y')]);
            if ($p->left_on) {
                $late[] = $i;
            }
            foreach ($this->register->doors($grants) as $door) {
                $doorRows[] = array_map([$this, 'safe'], [$p->name, $p->card_number, $door->site->name, $door->name]);
            }
        }

        $history = Grant::with('person')->orderBy('granted_on')->orderBy('id')->get()->map(fn (Grant $g) => array_map([$this, 'safe'], [
            $g->person->name, $this->register->name($g->type, $g->target_id), $g->granted_on?->format('d/m/Y'),
            $g->granted_request_id ? 'GK-'.str_pad((string) $g->granted_request_id, 4, '0', STR_PAD_LEFT) : '',
            $g->revoked_on?->format('d/m/Y'), $g->revoked_request_id ? 'GK-'.str_pad((string) $g->revoked_request_id, 4, '0', STR_PAD_LEFT) : '',
        ]))->all();

        return (new Table(__('ui.register.title')))
            ->sheet(__('ui.register.title'), [$columns['number'], $columns['name'], $columns['department'], $columns['username'], __('ui.person.kind'),
                ...array_map(fn ($c) => loc($c['name']), $categories), $columns['card'], $columns['doors'], $columns['started_on'], $columns['left_on']], $rows, $late)
            ->sheet(__('ui.export.history'), [$columns['name'], __('ui.export.what'), __('ui.export.from'), __('ui.request.number'), __('ui.export.until'), __('ui.request.number')], $history)
            ->sheet(__('ui.doors.doors'), [$columns['name'], $columns['card'], __('ui.doors.site'), __('ui.doors.door')], $doorRows);
    }

    /** A value that starts like a formula is written as text. */
    private function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^-?$/', $value) ? "'".$value : $value;
    }
}
