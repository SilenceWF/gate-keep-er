<?php

namespace App\Services;

use App\Models\CatalogItem;
use App\Models\Door;
use App\Models\DoorGroup;
use App\Models\Grant;
use App\Models\Person;
use App\Models\ReviewItem;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Who holds what. Grants are of four types: a list entry ("item"), a single door, a door group
 * or a whole site. This class also turns ids into readable names and works out the resulting doors.
 */
class Register
{
    public const TYPES = ['item', 'door', 'group', 'site'];

    /** Every account has a place in the register; one added by hand with the same email is linked to it. */
    public static function personFor(User $user): void
    {
        $person = Person::where('user_id', $user->id)->first();
        if (! $person && $user->email) {
            $person = Person::whereNull('user_id')->whereRaw('lower(email) = ?', [mb_strtolower($user->email)])->first();
        }
        if (! $person) {
            if ($user->is_active === false || $user->anonymised_at) { // null = a new row taking the database default
                return;
            }
            $person = new Person(['name' => $user->name, 'kind' => 'employee', 'started_on' => today_local()]);
        }
        $person->user_id = $user->id;
        $person->email = $user->email;
        $person->name = $user->name;
        $person->job_title = $user->job_title ?: $person->job_title;
        $person->save();
    }

    /** The department follows the account's (the one they manage first). */
    public static function syncDepartment(User $user): void
    {
        $departments = $user->departments()->get();
        $department = $departments->first(fn ($d) => $d->pivot->is_lead) ?? $departments->first();
        if ($department) {
            Person::where('user_id', $user->id)->update(['department_id' => $department->id]);
        }
    }

    /**
     * The same person entered twice: everything recorded on $drop moves to $keep, which also takes the details
     * it was missing, and $drop is deleted. Two accounts or two different cards are refused.
     */
    public function merge(Person $keep, Person $drop): void
    {
        $refuse = match (true) {
            $keep->id === $drop->id => 'same',
            $keep->user_id && $drop->user_id => 'two_accounts',
            filled($keep->card_number) && filled($drop->card_number) && $keep->card_number !== $drop->card_number => 'two_cards',
            default => null,
        };
        if ($refuse) {
            throw ValidationException::withMessages(['merge' => __('ui.merge.'.$refuse)]);
        }

        DB::transaction(function () use ($keep, $drop) {
            $held = $this->held($keep);
            $twice = $drop->activeGrants()->get()->filter(fn (Grant $g) => in_array($g->type.':'.$g->target_id, $held, true));
            // The same thing recorded on both entries is one holding. The double is closed, not deleted: review decisions hang on it.
            $twice->each->update(['revoked_on' => today_local()]);
            $moved = [
                'grants' => $drop->grants()->update(['person_id' => $keep->id]),
                'requests' => $drop->requests()->update(['person_id' => $keep->id]),
            ];
            ReviewItem::where('person_id', $drop->id)->update(['person_id' => $keep->id]);

            $fill = [];
            foreach (['user_id', 'department_id', 'email', 'username', 'job_title', 'card_number', 'started_on', 'notes'] as $field) {
                if (blank($keep->$field) && filled($drop->$field)) {
                    $fill[$field] = $drop->$field;
                }
            }
            $drop->delete();
            $keep->update($fill);
            Audit::log('person.merged', $keep, ['removed_entry' => $drop->id, 'filled' => array_keys($fill), 'same_twice' => $twice->count()] + $moved);
        });
    }

    /** @return array<int, array{key: string, name: array, icon: ?string}> the lists, in order */
    public function categories(): array
    {
        return array_values((array) setting('catalog', []));
    }

    public function categoryName(?string $key): string
    {
        $category = collect($this->categories())->firstWhere('key', $key);

        return $category ? loc($category['name']) : (string) $key;
    }

    private ?array $names = null;

    /** @return array<string, array<int, string>> type => id => name */
    public function names(): array
    {
        return $this->names ??= [
            'item' => CatalogItem::pluck('name', 'id')->all(),
            'door' => Door::with('site')->get()->mapWithKeys(fn ($d) => [$d->id => $d->label()])->all(),
            'group' => DoorGroup::pluck('name', 'id')->all(),
            'site' => Site::pluck('name', 'id')->all(),
        ];
    }

    public function forget(): void
    {
        $this->names = null;
    }

    public function name(string $type, int $id): string
    {
        return $this->names()[$type][$id] ?? '#'.$id;
    }

    /** The doors that open for this set of grants: single ones, plus those of groups and whole sites. */
    public function doors(Collection $grants): Collection
    {
        $ids = fn (string $type) => $grants->where('type', $type)->pluck('target_id')->all();

        return Door::query()->with('site')->where('is_active', true)
            ->where(fn ($q) => $q->whereIn('id', $ids('door'))
                ->orWhereIn('site_id', $ids('site'))
                ->orWhereIn('id', fn ($s) => $s->select('door_id')->from('door_door_group')->whereIn('door_group_id', $ids('group'))))
            ->get()->sortBy(fn ($d) => $d->label())->values();
    }

    /**
     * Everything that can be ticked, in sections: each list, then sites, door groups and doors.
     *
     * @return array<int, array{key: string, title: string, type: string, options: array<int, array{id: int, name: string, note: ?string, active: bool}>}>
     */
    public function sections(): array
    {
        $option = fn ($id, $name, $active, $note = null) => compact('id', 'name', 'note', 'active');
        $items = CatalogItem::orderBy('sort_order')->orderBy('name')->get()->groupBy('category');
        $sections = [];
        foreach ($this->categories() as $c) {
            $sections[] = ['key' => $c['key'], 'title' => loc($c['name']), 'type' => 'item',
                'options' => ($items[$c['key']] ?? collect())->map(fn ($i) => $option($i->id, $i->name, $i->is_active, $i->description))->values()->all()];
        }
        $sections[] = ['key' => 'sites', 'title' => __('ui.doors.sites'), 'type' => 'site',
            'options' => Site::orderBy('name')->get()->map(fn ($s) => $option($s->id, $s->name, $s->is_active))->all()];
        $sections[] = ['key' => 'groups', 'title' => __('ui.doors.groups'), 'type' => 'group',
            'options' => DoorGroup::orderBy('name')->with('doors')->get()->map(fn ($g) => $option($g->id, $g->name, $g->is_active, $g->doors->pluck('name')->implode(', ') ?: null))->all()];
        $sections[] = ['key' => 'doors', 'title' => __('ui.doors.doors'), 'type' => 'door',
            'options' => Door::with('site')->get()->sortBy(fn ($d) => $d->label())->map(fn ($d) => $option($d->id, $d->label(), $d->is_active))->values()->all()];

        return $sections;
    }

    /** "type:id" of what a person holds now. @return string[] */
    public function held(Person $person): array
    {
        return $person->activeGrants()->get()->map(fn (Grant $g) => $g->type.':'.$g->target_id)->all();
    }

    public function categoryOf(string $type, int $id): ?string
    {
        return $type === 'item' ? CatalogItem::whereKey($id)->value('category') : null;
    }
}
