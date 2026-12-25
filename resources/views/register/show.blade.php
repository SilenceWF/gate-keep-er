@extends('layouts.app', ['title' => $person->name])

@section('content')
@php($me = auth()->user())
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl sm:text-4xl">{{ $person->name }}</h1>
        <p class="mt-1 text-muted">{{ implode(' · ', array_filter([__('ui.kinds.'.$person->kind), $person->department?->label(), $person->job_title, $person->username, $person->email])) }}</p>
        @if ($person->left_on)<p class="mt-2 font-semibold text-bad">{{ __('ui.person.left_on', ['date' => local_date($person->left_on)]) }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">
        @if ($person->requestableBy($me) && ! $person->left_on)<a class="btn-primary" href="{{ route('requests.create', ['person' => $person->id]) }}">{!! icon_svg('key-round', 'size-4') !!}{{ __('ui.request.new') }}</a>@endif
        @if ($me->isAdmin())
            <a class="btn" href="{{ route('requests.create', ['person' => $person->id, 'record' => 1]) }}">{!! icon_svg('file-pen-line', 'size-4') !!}{{ __('ui.person.correct') }}</a>
            <a class="btn" href="{{ route('register.edit', $person) }}">{!! icon_svg('pencil', 'size-4') !!}{{ __('ui.edit') }}</a>
        @endif
        <a class="btn" href="{{ route('register.pdf', $person) }}">{!! icon_svg('file-down', 'size-4') !!}PDF</a>
    </div>
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-2">
    <section class="card">
        <h2 class="text-xl">{{ __('ui.person.holds') }}</h2>
        <dl class="mt-3 space-y-3">
            <div><dt class="eyebrow">{{ __('ui.person.card') }}</dt><dd class="font-semibold tabular-nums">{{ $person->card_number ?: '—' }}</dd></div>
            @foreach ($register->categories() as $c)
                @php($mine = $active->filter(fn ($g) => $g->type === 'item' && $register->categoryOf('item', $g->target_id) === $c['key']))
                @if ($mine->isNotEmpty())<div><dt class="eyebrow">{{ loc($c['name']) }}</dt><dd class="mt-1 flex flex-wrap gap-1">@foreach ($mine as $g)<span class="tag">{{ $register->name($g->type, $g->target_id) }}</span>@endforeach</dd></div>@endif
            @endforeach
            @foreach (['site', 'group', 'door'] as $type)
                @if ($active->where('type', $type)->isNotEmpty())<div><dt class="eyebrow">{{ __('ui.doors.one.'.$type) }}</dt><dd class="mt-1 flex flex-wrap gap-1">@foreach ($active->where('type', $type) as $g)<span class="tag">{{ $register->name($g->type, $g->target_id) }}</span>@endforeach</dd></div>@endif
            @endforeach
        </dl>
        @if ($active->isEmpty())<p class="mt-3 text-muted">{{ __('ui.person.no_access') }}</p>@endif
    </section>
    <section class="card">
        <h2 class="text-xl">{{ __('ui.person.opens') }} <span class="tag">{{ $doors->count() }}</span></h2>
        @forelse ($doors->groupBy(fn ($d) => $d->site->name) as $site => $list)
            <h3 class="eyebrow mt-3">{{ $site }}</h3>
            <p class="mt-1">{{ $list->pluck('name')->implode(', ') }}</p>
        @empty<p class="mt-3 text-muted">{{ __('ui.person.no_doors') }}</p>@endforelse
        @if ($person->notes && $me->seesEverything())<h3 class="eyebrow mt-4">{{ __('ui.person.notes') }}</h3><p class="prose-app mt-1">{{ $person->notes }}</p>@endif
    </section>
</div>

<section class="card mt-4">
    <h2 class="text-xl">{{ __('ui.nav.requests') }}</h2>
    @if ($requests->isEmpty())<p class="mt-2 text-muted">{{ __('ui.request.none') }}</p>@else @include('requests._list', ['items' => $requests->each->setRelation('person', $person)]) @endif
</section>

@if ($past->isNotEmpty())
    <section class="card mt-4 overflow-x-auto">
        <h2 class="text-xl">{{ __('ui.person.past') }}</h2>
        <table class="table-clean mt-2">
            <thead><tr><th>{{ __('ui.export.what') }}</th><th>{{ __('ui.export.from') }}</th><th>{{ __('ui.export.until') }}</th></tr></thead>
            <tbody>@foreach ($past as $g)<tr><td>{{ $register->name($g->type, $g->target_id) }}</td><td class="tabular-nums">{{ local_date($g->granted_on) }}</td><td class="tabular-nums">{{ local_date($g->revoked_on) }}</td></tr>@endforeach</tbody>
        </table>
    </section>
@endif

@if ($log->isNotEmpty())
    <section class="card mt-4 overflow-x-auto">
        <h2 class="text-xl">{{ __('ui.person.log') }}</h2>
        <table class="table-clean mt-2"><tbody>
            @foreach ($log as $entry)
                @php($said = \App\Support\PersonHistory::describe($entry))
                <tr><td class="whitespace-nowrap align-top tabular-nums">{{ local_dt($entry->created_at) }}</td>
                    <td class="min-w-56 [overflow-wrap:anywhere]">
                        {{ $said['text'] }}@if ($said['request']) <a class="underline" href="{{ route('requests.show', $said['request']) }}">GK-{{ str_pad((string) $said['request'], 4, '0', STR_PAD_LEFT) }}</a>@endif
                        @if ($said['given'])<div class="text-sm"><span class="text-muted">{{ __('ui.history.given') }}</span> {{ implode(', ', $said['given']) }}</div>@endif
                        @if ($said['removed'])<div class="text-sm"><span class="text-muted">{{ __('ui.history.removed') }}</span> {{ implode(', ', $said['removed']) }}</div>@endif
                    </td>
                    <td class="align-top text-muted">{{ $entry->actor?->name }}</td></tr>
            @endforeach
        </tbody></table>
    </section>
@endif

@if ($me->isAdmin())
    @if ($person->left_on)
        <form method="POST" action="{{ route('register.restore', $person) }}" class="mt-4">@csrf<button class="btn btn-sm">{{ __('ui.person.restore') }}</button></form>
    @else
        <details class="card mt-4">
            <summary class="cursor-pointer text-lg font-bold">{{ __('ui.person.leaving') }}</summary>
            <p class="mt-2 text-muted">{{ __('ui.person.leaving_lead') }}</p>
            <form method="POST" action="{{ route('register.leave', $person) }}" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('ui.person.leaving_confirm', ['name' => $person->name])))">
                @csrf
                <label><span class="label">{{ __('ui.person.leaving_date') }}</span><input type="date" name="left_on" class="field" value="{{ today_local()->format('Y-m-d') }}" required></label>
                <label class="min-w-60 flex-1"><span class="label">{{ __('ui.request.reason') }}</span><input class="field" name="reason" maxlength="1000"></label>
                <button class="btn-danger">{{ __('ui.person.leaving_button') }}</button>
            </form>
        </details>
    @endif
@endif

@if ($me->isAdmin() && $others->isNotEmpty())
    <details class="card mt-4" @if ($errors->has('merge')) open @endif>
        <summary class="cursor-pointer text-lg font-bold">{{ __('ui.merge.title') }}</summary>
        <p class="mt-2 text-muted">{{ __('ui.merge.lead', ['name' => $person->name]) }}</p>
        <form method="POST" action="{{ route('register.merge', $person) }}" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('ui.merge.confirm')))">
            @csrf
            <label class="min-w-60 flex-1"><span class="label">{{ __('ui.merge.other') }}</span>
                <select name="other" class="field" required>
                    <option value="">{{ __('ui.request.choose_person') }}</option>
                    @foreach ($others as $o)
                        <option value="{{ $o->id }}">{{ implode(' · ', array_filter([$o->name, $o->department?->label(), $o->username, $o->card_number, $o->left_on ? __('ui.person.left_on', ['date' => local_date($o->left_on)]) : null])) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn-danger">{{ __('ui.merge.button') }}</button>
        </form>
    </details>
@endif
@endsection
