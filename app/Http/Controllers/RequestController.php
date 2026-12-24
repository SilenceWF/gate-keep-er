<?php

namespace App\Http\Controllers;

use App\Models\AccessRequest;
use App\Models\Person;
use App\Services\Register;
use App\Services\Requests;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), AccessRequest::STATUSES, true) ? $request->query('status') : null;

        return view('requests.index', [
            'requests' => AccessRequest::query()->visibleTo($request->user())->with(['person', 'requester', 'lines'])
                ->when($status, fn ($q) => $q->where('status', $status))->latest('id')->paginate(40)->withQueryString(),
            'status' => $status,
        ]);
    }

    /** Pick the person, then tick what they should have. */
    public function create(Request $request, Register $register)
    {
        $user = $request->user();
        $record = $request->boolean('record') && $user->isAdmin();
        // A correction is also how a leaver's entries are cleared.
        $people = Person::query()->when(! $record, fn ($q) => $q->current())->whereNull('anonymised_at')->orderBy('name')->with('user')
            ->when(! $user->isAdmin(), fn ($q) => $q->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('department_id', $user->managedDepartmentIds())))
            ->get()->filter(fn ($p) => $p->requestableBy($user))->values();
        $person = $request->filled('person') ? $people->firstWhere('id', (int) $request->query('person')) : ($people->count() === 1 ? $people->first() : null);
        abort_if($request->filled('person') && ! $person, 403);

        return view('requests.form', [
            'people' => $people,
            'person' => $person,
            'record' => $record,
            'sections' => $person ? $register->sections() : [],
            'held' => $person ? $register->held($person) : [],
        ]);
    }

    public function store(Request $request, Requests $requests)
    {
        $record = $request->boolean('record');
        $data = $request->validate([
            'person' => 'required|exists:people,id',
            'access' => 'array',
            'access.*' => ['string', 'regex:/^(item|door|group|site):\d+$/'],
            'card_number' => 'nullable|string|max:40',
            'reason' => ($record ? 'required' : 'nullable').'|string|max:1000',
        ]);
        $person = Person::findOrFail($data['person']);
        abort_unless($person->requestableBy($request->user()), 403);
        // Members do not see or set card numbers.
        $card = $request->user()->isAdmin() && $request->has('card_number') ? (string) ($data['card_number'] ?? '') : null;
        $lines = $requests->changes($person, $data['access'] ?? [], $card);

        if ($record) {
            $requests->record($person, $request->user(), $lines, $data['reason']);

            return redirect()->route('register.show', $person)->with('status', __('ui.saved'));
        }
        $filed = $requests->file($person, $request->user(), $lines, $data['reason'] ?? null);

        return redirect()->route('requests.show', $filed)->with('status', __('ui.request.filed_'.$filed->status));
    }

    public function show(Request $request, AccessRequest $access)
    {
        abort_unless(AccessRequest::query()->visibleTo($request->user())->whereKey($access->id)->exists(), 403);

        return view('requests.show', ['r' => $access->load(['person.department', 'requester', 'decider', 'doer', 'lines']), 'register' => app(Register::class)]);
    }

    public function askIt(Request $request, AccessRequest $access, Requests $requests)
    {
        $requests->askIt($access, $request->user());

        return back()->with('status', __('ui.request.asked_it'));
    }

    public function opinion(Request $request, AccessRequest $access, Requests $requests)
    {
        $data = $request->validate(['opinion' => 'required|string|max:1000']);
        $requests->opinion($access, $request->user(), $data['opinion']);

        return back()->with('status', __('ui.saved'));
    }

    public function decide(Request $request, AccessRequest $access, Requests $requests)
    {
        $data = $request->validate(['decision' => 'required|in:approve,deny', 'note' => 'required_if:decision,deny|nullable|string|max:1000']);
        $requests->decide($access, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null);

        return redirect()->route('requests.show', $access)->with('status', __('ui.saved'));
    }

    public function complete(Request $request, AccessRequest $access, Requests $requests)
    {
        $data = $request->validate(['note' => 'nullable|string|max:1000']);
        $requests->complete($access, $request->user(), $data['note'] ?? null);

        return back()->with('status', __('ui.request.completed'));
    }

    public function cancel(Request $request, AccessRequest $access, Requests $requests)
    {
        $requests->cancel($access, $request->user());

        return back()->with('status', __('ui.saved'));
    }
}
