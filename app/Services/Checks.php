<?php

namespace App\Services;

use App\Models\Person;
use Illuminate\Support\Collection;

/** Things in the register that need a person to look at them. */
class Checks
{
    /** @return array<string, Collection<int, Person>> check => people, empty checks left out */
    public function run(): array
    {
        $people = Person::whereNull('anonymised_at')->withCount('activeGrants')->orderBy('name')->get();
        $current = $people->whereNull('left_on');
        $duplicates = fn (string $field) => $current->filter(fn ($p) => filled($p->$field))
            ->groupBy(fn ($p) => mb_strtolower(trim($p->$field)))->filter(fn ($g) => $g->count() > 1)->flatten(1)->values();

        return array_filter([
            'leaver_access' => $people->filter(fn ($p) => $p->left_on && ($p->active_grants_count || $p->card_number))->values(),
            'duplicate_card' => $duplicates('card_number'),
            'duplicate_username' => $duplicates('username'),
            'duplicate_name' => $duplicates('name'),
            'no_department' => $current->where('kind', 'employee')->whereNull('department_id')->values(),
            'account_gone' => $current->filter(fn ($p) => $p->user && ! $p->user->is_active)->values(),
        ], fn ($list) => $list->isNotEmpty());
    }
}
