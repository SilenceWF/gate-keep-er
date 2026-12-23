@extends('layouts.app', ['title' => __('ui.register.title')])

@section('content')
@php($me = auth()->user())
<div class="flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-3xl sm:text-4xl">{{ __('ui.register.title') }}</h1>
    <div class="flex flex-wrap gap-2">
        @if ($me->seesEverything())
            <a href="{{ route('register.checks') }}" class="btn">{!! icon_svg('triangle-alert', 'size-4') !!}{{ __('ui.checks.title') }}</a>
            <a href="{{ route('register.export') }}" class="btn">{!! icon_svg('file-spreadsheet', 'size-4') !!}{{ __('ui.export.excel') }}</a>
        @endif
        @if ($me->isAdmin())<a href="{{ route('register.create') }}" class="btn-primary">{!! icon_svg('user-plus', 'size-4') !!}{{ __('ui.person.new') }}</a>@endif
    </div>
</div>
<form method="GET" class="mt-5 flex flex-wrap items-center gap-2" x-data @change="$el.submit()">
    <input type="search" name="q" value="{{ $q }}" class="field max-w-xs" placeholder="{{ __('ui.register.search') }}" aria-label="{{ __('ui.register.search') }}">
    <select name="department" class="field !w-auto" aria-label="{{ __('ui.departments.title') }}">
        <option value="">{{ __('ui.departments.all') }}</option>
        @foreach ($departments as $d)<option value="{{ $d->id }}" @selected((string) request('department') === (string) $d->id)>{{ $d->label() }}</option>@endforeach
    </select>
    <select name="kind" class="field !w-auto" aria-label="{{ __('ui.person.kind') }}">
        <option value="">{{ __('ui.all') }}</option>
        @foreach (\App\Models\Person::KINDS as $k)<option value="{{ $k }}" @selected(request('kind') === $k)>{{ __('ui.kinds.'.$k) }}</option>@endforeach
    </select>
    <select name="holds" class="field !w-auto max-w-64" aria-label="{{ __('ui.register.holds') }}">
        <option value="">{{ __('ui.register.holds') }}</option>
        @foreach ($sections as $s)
            @if ($s['options'])<optgroup label="{{ $s['title'] }}">@foreach ($s['options'] as $o)<option value="{{ $s['type'].':'.$o['id'] }}" @selected($holds === $s['type'].':'.$o['id'])>{{ $o['name'] }}</option>@endforeach</optgroup>@endif
        @endforeach
    </select>
    <label class="chip"><input type="checkbox" name="left" value="1" class="accent-[var(--brand)]" @checked(request()->boolean('left'))>{{ __('ui.register.show_left') }}</label>
</form>
<div class="card mt-4 overflow-x-auto !p-0">
    <table class="table-clean table-stack">
        <thead><tr><th>{{ __('ui.person.name') }}</th><th>{{ __('ui.departments.one') }}</th><th>{{ __('ui.person.username') }}</th><th>{{ __('ui.person.card') }}</th><th>{{ __('ui.register.count') }}</th></tr></thead>
        <tbody>
            @foreach ($people as $p)
                <tr @class(['opacity-60' => $p->left_on])>
                    <td data-l="{{ __('ui.person.name') }}"><a class="font-bold underline" href="{{ route('register.show', $p) }}">{{ $p->name }}</a>
                        @if ($p->kind !== 'employee') <span class="tag">{{ __('ui.kinds.'.$p->kind) }}</span>@endif
                        @if ($p->left_on) <span class="tag !text-bad">{{ __('ui.person.left_on', ['date' => local_date($p->left_on)]) }}</span>@endif</td>
                    <td data-l="{{ __('ui.departments.one') }}">{{ $p->department?->label() }}</td>
                    <td data-l="{{ __('ui.person.username') }}">{{ $p->username }}</td>
                    <td data-l="{{ __('ui.person.card') }}" class="tabular-nums">{{ $p->card_number }}</td>
                    <td data-l="{{ __('ui.register.count') }}" class="tabular-nums">{{ $p->active_grants_count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $people->links() }}</div>
@endsection
