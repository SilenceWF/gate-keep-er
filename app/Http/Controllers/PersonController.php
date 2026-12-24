<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Person;
use App\Services\Audit;
use App\Services\Checks;
use App\Services\Register;
use App\Services\RegisterExport;
use App\Services\Requests;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The register: one page per person with everything they hold and every change. */
class PersonController extends Controller
{
    public function index(Request $request, Register $register)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q'));
        $holds = (string) $request->query('holds'); // "type:id"
        $left = $request->boolean('left');

        return view('register.index', [
            'people' => Person::query()->visibleTo($user)->with(['department', 'user'])->withCount('activeGrants')
                ->when($q !== '', fn ($p) => $p->where(fn ($p) => $p->where('name', 'like', '%'.Person::normaliseName($q).'%')->orWhere('username', 'like', "%$q%")->orWhere('card_number', 'like', "%$q%")))
                ->when(is_numeric($request->query('department')), fn ($p) => $p->where('department_id', $request->query('department')))
                ->when(in_array($request->query('kind'), Person::KINDS, true), fn ($p) => $p->where('kind', $request->query('kind')))
                ->when(preg_match('/^(item|door|group|site):(\d+)$/', $holds, $m), fn ($p) => $p->whereHas('activeGrants', fn ($g) => $g->where('type', $m[1])->where('target_id', $m[2])))
                ->when(! $left, fn ($p) => $p->whereNull('left_on'))
                ->orderBy('name')->paginate(50)->withQueryString(),
            'departments' => Department::orderBy('sort_order')->get(),
            'sections' => $register->sections(),
            'q' => $q,
            'holds' => $holds,
        ]);
    }

    public function show(Request $request, Person $person, Register $register)
    {
        $this->authorizeView($request, $person);
        $grants = $person->grants()->orderByDesc('granted_on')->orderByDesc('id')->get();

        return view('register.show', [
            'person' => $person->load(['department', 'user']),
            'register' => $register,
            'active' => $grants->whereNull('revoked_on'),
            'past' => $grants->whereNotNull('revoked_on'),
            'doors' => $register->doors($grants->whereNull('revoked_on')),
            'requests' => $person->requests()->with(['lines', 'requester'])->latest('id')->get(),
            // Entries with the same name first: they are the likely duplicates.
            'others' => $request->user()->isAdmin()
                ? Person::whereKeyNot($person->id)->whereNull('anonymised_at')->with('department')->orderBy('name')->get()
                    ->sortBy(fn ($p) => $p->name !== $person->name)->values()
                : collect(),
            'log' => $request->user()->seesEverything()
                ? AuditLog::with('actor')->where('subject_type', 'person')->where('subject_id', $person->id)->latest('id')->limit(50)->get() : collect(),
        ]);
    }

    public function create()
    {
        return view('register.form', ['person' => new Person(['kind' => 'employee', 'started_on' => today_local()]), 'departments' => Department::orderBy('sort_order')->get()]);
    }

    public function store(Request $request)
    {
        $person = Person::create($this->validated($request));
        Audit::log('person.created', $person, ['kind' => $person->kind, 'department' => $person->department_id]);

        return redirect()->route('register.show', $person)->with('status', __('ui.saved'));
    }

    public function edit(Person $person)
    {
        return view('register.form', ['person' => $person, 'departments' => Department::orderBy('sort_order')->get()]);
    }

    public function update(Request $request, Person $person)
    {
        $person->fill($this->validated($request, $person));
        $changed = array_keys($person->getDirty());
        $person->save();
        if ($changed) {
            // Field names only: the values are personal data.
            Audit::log('person.updated', $person, ['fields' => $changed]);
        }

        return redirect()->route('register.show', $person)->with('status', __('ui.saved'));
    }

    /** The entry being looked at stays; the chosen one is folded into it. */
    public function merge(Request $request, Person $person, Register $register)
    {
        $data = $request->validate(['other' => 'required|exists:people,id']);
        $register->merge($person, Person::findOrFail($data['other']));

        return redirect()->route('register.show', $person)->with('status', __('ui.merge.done'));
    }

    /** Someone leaves: everything they hold becomes a task for IT. */
    public function leave(Request $request, Person $person, Requests $requests)
    {
        $data = $request->validate(['left_on' => 'required|date', 'reason' => 'nullable|string|max:1000']);
        $task = $requests->leaver($person, $request->user(), $data['left_on'], $data['reason'] ?? null);

        return $task ? redirect()->route('requests.show', $task)->with('status', __('ui.person.leaver_filed'))
            : back()->with('status', __('ui.saved'));
    }

    /** Came back, or the leaving date was a mistake. */
    public function restore(Person $person)
    {
        $person->update(['left_on' => null]);
        Audit::log('person.returned', $person);

        return back()->with('status', __('ui.saved'));
    }

    public function pdf(Request $request, Person $person, Register $register)
    {
        $this->authorizeView($request, $person);
        $grants = $person->activeGrants()->get();
        Audit::log('person.printed', $person);

        return Pdf::loadView('pdf.person', ['person' => $person, 'grants' => $grants, 'register' => $register, 'doors' => $register->doors($grants)])
            ->download('access-'.$person->id.'.pdf');
    }

    public function export(RegisterExport $export)
    {
        Audit::log('register.exported');

        return $export->workbook()->download('access-register-'.today_local()->format('Y-m-d').'.xlsx');
    }

    public function checks(Checks $checks)
    {
        return view('register.checks', ['checks' => $checks->run()]);
    }

    private function authorizeView(Request $request, Person $person): void
    {
        abort_unless(Person::query()->visibleTo($request->user())->whereKey($person->id)->exists(), 403);
    }

    private function validated(Request $request, ?Person $person = null): array
    {
        $data = $request->validate([
            'name' => ($person?->user_id ? 'nullable' : 'required').'|string|max:120',
            'kind' => ['required', Rule::in(Person::KINDS)],
            'department_id' => 'nullable|exists:departments,id',
            'email' => 'nullable|email|max:190',
            'username' => 'nullable|string|max:120',
            'job_title' => 'nullable|string|max:120',
            'card_number' => 'nullable|string|max:40',
            'started_on' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
        ]);
        // What an account owns (name, email, job title) is changed on the account.
        if ($person?->user_id) {
            unset($data['name'], $data['email'], $data['job_title']);
        }

        return $data + ($person?->user_id ? [] : ['email' => null]);
    }
}
