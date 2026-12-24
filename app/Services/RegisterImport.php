<?php

namespace App\Services;

use App\Models\CatalogItem;
use App\Models\Department;
use App\Models\Door;
use App\Models\DoorGroup;
use App\Models\Person;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use RuntimeException;

/**
 * Fills the register from the Excel file a company kept by hand. Which column means what comes from the
 * pack (import.yaml). It only adds: nothing already in the register is taken away or overwritten by a blank.
 * The same code does the preview, inside a transaction that is rolled back.
 */
class RegisterImport
{
    private const MAX_COLUMNS = 100;

    public const DEFAULTS = [
        'sheet' => null,
        'columns' => [
            'number' => '#', 'name' => 'Name', 'department' => 'Department', 'username' => 'Username', 'email' => 'Email',
            'card' => 'Card number', 'doors' => 'Doors', 'started_on' => 'Registered', 'left_on' => 'Left',
        ],
        'lists' => [],                       // column header => list key; default: each list's own name
        'flags' => [],                       // column header => {category, item}: "Yes" gives that entry
        'yes' => ['ναι', 'yes'],
        'empty' => ['', '-', 'όχι', 'no', 'none', 'unlicensed', 'revoked'],
        'empty_prefixes' => ['δ/α', 'n/a'],
        'door_site' => null,                 // where doors named in the file but unknown are created
        'aliases' => [],                     // a spelling in the file => the name it stands for (typos)
    ];

    public function __construct(private Register $register) {}

    public function config(): array
    {
        $config = array_merge(self::DEFAULTS, (array) setting('import', []));
        $config['columns'] = array_merge(self::DEFAULTS['columns'], (array) ($config['columns'] ?? []));
        if (! $config['lists']) {
            foreach ($this->register->categories() as $c) {
                foreach ((array) $c['name'] as $name) {
                    $config['lists'][$name] = $c['key'];
                }
            }
        }

        return $config;
    }

    /** @return array<string, mixed> counts, names of what would be created, and skipped row numbers */
    public function preview(string $path, User $by): array
    {
        DB::beginTransaction();
        try {
            return $this->run($path, $by);
        } finally {
            DB::rollBack();
            $this->register->forget();
        }
    }

    public function apply(string $path, User $by): array
    {
        $report = DB::transaction(fn () => $this->run($path, $by));
        $this->register->forget();
        Audit::log('register.imported', null, ['people_new' => $report['people_new'], 'people_updated' => $report['people_updated'], 'grants' => $report['grants']]);

        return $report;
    }

    private function run(string $path, User $by): array
    {
        $config = $this->config();
        [$header, $rows, $raw] = $this->table($path, $config);
        $report = ['people_new' => 0, 'people_updated' => 0, 'grants' => 0, 'items' => [], 'doors' => [], 'departments' => [], 'skipped' => []];
        $requests = app(Requests::class);

        foreach ($rows as $line => $cells) {
            $get = fn (string $field) => $this->clean($cells[$header[$this->norm((string) $config['columns'][$field])] ?? -1] ?? null, $config);
            $username = $get('username');
            $email = mb_strtolower((string) $get('email')) ?: (str_contains((string) $username, '@') ? mb_strtolower($username) : null);
            $name = Person::normaliseName((string) ($get('name') ?: $username));
            if (! $name) {
                $report['skipped'][] = $line;

                continue;
            }

            $person = ($username ? Person::where('username', $username)->first() : null)
                ?? ($email ? Person::whereRaw('lower(email) = ?', [$email])->first() : null)
                ?? Person::where('name', $name)->first();
            $person ? $report['people_updated']++ : $report['people_new']++;
            $person ??= new Person(['name' => $name, 'kind' => 'employee']);

            $departmentName = $get('department');
            $kind = str_contains($this->norm((string) $departmentName), 'external') ? 'external' : null;
            // A dash instead of a running number marks an account that is not a person.
            if (trim((string) ($cells[$header[$this->norm((string) $config['columns']['number'])] ?? -1] ?? '')) === '-') {
                $kind = 'service';
            }
            if ($departmentName && ! $person->department_id && $kind === null) {
                $person->department_id = $this->department($departmentName, $report)->id;
            }
            // Dates are read unformatted: a real Excel date is shown as month/day, which is not how typed dates are read.
            $dated = fn (string $field) => $this->date($this->clean($raw[$line - 1][$header[$this->norm((string) $config['columns'][$field])] ?? -1] ?? null, $config));
            $person->fill(array_filter([
                'kind' => $person->exists ? null : $kind,
                'username' => $person->username ?: $username,
                'email' => $person->email ?: $email,
                'card_number' => $person->card_number ?: $get('card'),
                'started_on' => $person->started_on ?: $dated('started_on'),
                'left_on' => $person->left_on ?: $dated('left_on'),
            ]))->save();

            $wanted = [];
            foreach ($config['lists'] as $column => $category) {
                foreach ($this->split($cells[$header[$this->norm((string) $column)] ?? -1] ?? null, $config) as $value) {
                    $wanted[] = 'item:'.$this->item($category, $value, $report)->id;
                }
            }
            foreach ($config['flags'] as $column => $flag) {
                if (in_array(mb_strtolower(trim((string) ($cells[$header[$this->norm((string) $column)] ?? -1] ?? ''))), $config['yes'], true)) {
                    $wanted[] = 'item:'.$this->item($flag['category'], $flag['item'], $report)->id;
                }
            }
            foreach ($this->split($cells[$header[$this->norm((string) $config['columns']['doors'])] ?? -1] ?? null, $config) as $value) {
                $wanted[] = $this->door($value, $config, $report);
            }

            $this->register->forget();
            $held = $this->register->held($person);
            $lines = $requests->changes($person, array_merge($held, $wanted), null);
            if ($lines) {
                $report['grants'] += count($lines);
                $requests->record($person, $by, $lines, __('admin.import.reason'));
            }
        }
        foreach (['items', 'doors', 'departments'] as $key) {
            $report[$key] = array_values(array_unique($report[$key]));
        }

        return $report;
    }

    /** @return array{0: array<string, int>, 1: array<int, array>, 2: array<int, array>} header name => column, rows by line number, the sheet unformatted */
    private function table(string $path, array $config): array
    {
        // Only the one sheet and only cells with something in them: a sheet formatted out to its last column
        // (XFD) would otherwise take hundreds of megabytes.
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadEmptyCells(false);
        $names = $reader->listWorksheetNames($path);
        $reader->setLoadSheetsOnly([in_array($config['sheet'], $names, true) ? $config['sheet'] : $names[0]]);
        $sheet = $reader->load($path)->getSheet(0);
        $columns = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), self::MAX_COLUMNS);
        $range = 'A1:'.Coordinate::stringFromColumnIndex($columns).$sheet->getHighestDataRow();
        $table = $sheet->rangeToArray($range, null, true, true, false);
        $wanted = $this->norm((string) $config['columns']['name']);
        foreach (array_slice($table, 0, 10, true) as $i => $cells) {
            $names = array_map(fn ($c) => $this->norm((string) $c), $cells);
            if (in_array($wanted, $names, true)) {
                $header = [];
                foreach ($names as $n => $name) {
                    if ($name !== '') {
                        $header[$name] ??= $n;
                    }
                }
                $rows = [];
                foreach (array_slice($table, $i + 1, null, true) as $line => $row) {
                    if (trim(implode('', array_map('strval', $row))) !== '') {
                        $rows[$line + 1] = $row;
                    }
                }

                return [$header, $rows, $sheet->rangeToArray($range, null, true, false, false)];
            }
        }

        throw new RuntimeException(__('admin.import.no_header', ['column' => $config['columns']['name']]));
    }

    /** For comparing names: no case, accents, dots or spaces. */
    public function norm(string $value): string
    {
        $value = strtr(mb_strtolower($value), ['ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ϊ' => 'ι', 'ΐ' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ϋ' => 'υ', 'ώ' => 'ω', 'ς' => 'σ']);

        return preg_replace('/[\s.]+/u', '', $value);
    }

    private function clean(mixed $value, array $config): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        $lower = mb_strtolower($value);
        foreach ($config['empty_prefixes'] as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return null;
            }
        }

        return in_array($lower, $config['empty'], true) ? null : $value;
    }

    /** A cell with several entries: "A, B, C". */
    private function split(mixed $cell, array $config): array
    {
        if ($this->clean($cell, $config) === null) {
            return [];
        }

        return array_values(array_filter(array_map(fn ($v) => $this->clean($v, $config), preg_split('/[,;\n]+/u', (string) $cell))));
    }

    private function date(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        foreach (['!d/m/Y', '!Y-m-d', '!d-m-Y'] as $format) {
            $text = explode(' ', $value)[0];
            $date = \DateTimeImmutable::createFromFormat($format, $text);
            // 31/02 or 11/30 must not roll over into another month.
            if ($date && (\DateTimeImmutable::getLastErrors()['warning_count'] ?? 0) === 0) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function department(string $name, array &$report): Department
    {
        foreach (Department::all() as $d) {
            if (in_array($this->norm($name), array_map(fn ($n) => $this->norm((string) $n), [$d->key, ...array_values((array) $d->name)]), true)) {
                return $d;
            }
        }
        $report['departments'][] = $name;
        $key = Str::slug($name) ?: 'dept';
        for ($base = $key, $n = 2; Department::where('key', $key)->exists(); $n++) {
            $key = $base.'-'.$n;
        }

        return Department::create(['key' => $key, 'name' => ['el' => $name, 'en' => $name], 'sort_order' => (int) Department::max('sort_order') + 1]);
    }

    private function item(string $category, string $name, array &$report): CatalogItem
    {
        $item = CatalogItem::where('category', $category)->get()->first(fn ($i) => $this->norm($i->name) === $this->norm($name));
        if (! $item) {
            $item = CatalogItem::create(['category' => $category, 'name' => $name]);
            $report['items'][] = $this->register->categoryName($category).': '.$name;
        }
        // A switched-off entry that the file says is held stays held: switch it on for the import.
        if (! $item->is_active) {
            $item->update(['is_active' => true]);
        }

        return $item;
    }

    /** A token of the doors column: a site, a door group or a door. Unknown ones become doors. */
    private function door(string $value, array $config, array &$report): string
    {
        foreach ($config['aliases'] as $spelling => $name) {
            if ($this->norm((string) $spelling) === $this->norm($value)) {
                $value = (string) $name;
            }
        }
        $n = $this->norm($value);
        foreach (['site' => Site::all(), 'group' => DoorGroup::all(), 'door' => Door::with('site')->get()] as $type => $all) {
            $found = $all->first(fn ($x) => $this->norm($x->name) === $n || ($type === 'door' && $this->norm($x->label()) === $n));
            if ($found) {
                return $type.':'.$found->id;
            }
        }
        $site = Site::firstOrCreate(['name' => $config['door_site'] ?: (Site::orderBy('id')->value('name') ?? 'HQ')]);
        $door = Door::create(['site_id' => $site->id, 'name' => $value]);
        $report['doors'][] = $value;

        return 'door:'.$door->id;
    }
}
