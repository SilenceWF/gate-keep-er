@extends('layouts.app', ['title' => $record ? __('ui.person.correct') : __('ui.request.new')])

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ $record ? __('ui.person.correct') : __('ui.request.new') }}</h1>
<p class="mt-2 max-w-3xl text-muted">{{ $record ? __('ui.request.record_lead') : __('ui.request.form_lead') }}</p>

<form method="GET" class="card mt-5 flex flex-wrap items-end gap-3">
    @if ($record)<input type="hidden" name="record" value="1">@endif
    <label class="min-w-64 flex-1"><span class="label">{{ __('ui.request.person') }}</span>
        <select name="person" class="field" onchange="this.form.submit()" required>
            <option value="">{{ __('ui.request.choose_person') }}</option>
            @foreach ($people as $p)<option value="{{ $p->id }}" @selected($person?->id === $p->id)>{{ $p->name }}@if ($p->user_id === auth()->id()) ({{ __('ui.request.myself') }})@endif</option>@endforeach
        </select>
    </label>
    <noscript><button class="btn">{{ __('ui.choose') }}</button></noscript>
</form>
@if ($people->isEmpty())<p class="mt-4 rounded-2xl bg-warn/10 px-5 py-4 font-semibold text-warn">{{ __('ui.request.nobody') }}</p>@endif

@if ($person)
<form method="POST" action="{{ route('requests.store') }}" class="mt-4 space-y-4">
    @csrf
    <input type="hidden" name="person" value="{{ $person->id }}">
    @if ($record)<input type="hidden" name="record" value="1">@endif
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($sections as $section)
            @php($options = array_values(array_filter($section['options'], fn ($o) => $o['active'] || in_array($section['type'].':'.$o['id'], $held, true))))
            @if ($options)
            <fieldset class="card" x-data="{ q: '' }">
                <legend class="sr-only">{{ $section['title'] }}</legend>
                <h2 class="text-lg">{{ $section['title'] }}</h2>
                @if (count($options) > 8)<input type="search" x-model="q" class="field mt-2 !min-h-9 text-sm" placeholder="{{ __('ui.search') }}" aria-label="{{ __('ui.search') }} {{ $section['title'] }}">@endif
                <div class="mt-2 max-h-72 space-y-1 overflow-y-auto">
                    @foreach ($options as $o)
                        @php($key = $section['type'].':'.$o['id'])
                        @php($has = in_array($key, $held, true))
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1 hover:bg-soft" data-name="{{ mb_strtolower($o['name']) }}" x-show="!q || $el.dataset.name.includes(q.toLowerCase())">
                            <input type="checkbox" name="access[]" value="{{ $key }}" class="mt-1 size-4 accent-[var(--brand)]" @checked(in_array($key, old('access', $held), true))>
                            <span class="min-w-0 flex-1"><span class="font-semibold">{{ $o['name'] }}</span>@if ($has) <span class="tag">{{ __('ui.request.has') }}</span>@endif
                                @if ($o['note'])<span class="block text-sm text-muted">{{ $o['note'] }}</span>@endif</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @endif
        @endforeach
    </div>
    <div class="card grid gap-4">
        @if (auth()->user()->isAdmin())
            <label><span class="label">{{ __('ui.person.card') }}</span><input class="field max-w-xs" name="card_number" maxlength="40" value="{{ old('card_number', $person->card_number) }}"></label>
        @endif
        <label><span class="label">{{ __('ui.request.reason') }}</span><textarea class="field min-h-24 py-2" name="reason" maxlength="1000" @required($record)>{{ old('reason') }}</textarea></label>
        <div><button class="btn-primary">{!! icon_svg('send', 'size-4') !!}{{ $record ? __('ui.request.record') : __('ui.request.send') }}</button></div>
    </div>
</form>
@endif
@endsection
