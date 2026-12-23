@extends('layouts.app')

@section('content')
@php($me = auth()->user())
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl sm:text-4xl">{{ __('ui.home.hello', ['name' => \Illuminate\Support\Str::before($me->name.' ', ' ')]) }}</h1>
        <p class="mt-1 text-muted">{{ __('ui.home.lead') }}</p>
    </div>
    @unless ($me->role === 'auditor')<a href="{{ route('requests.create') }}" class="btn-primary">{!! icon_svg('plus', 'size-5') !!}{{ __('ui.request.new') }}</a>@endunless
</div>

@if ($reviewOpen || $reviewDue)
    <a href="{{ route('reviews.index') }}" class="mt-5 flex items-center gap-3 rounded-2xl bg-warn/10 px-5 py-4 font-semibold text-warn">{!! icon_svg('list-checks', 'size-5') !!}{{ $reviewOpen ? __('ui.home.review_open', ['date' => local_date($reviewOpen->due_on)]) : __('ui.home.review_due') }}</a>
@endif
@if ($flags)
    <a href="{{ route('register.checks') }}" class="mt-3 flex items-center gap-3 rounded-2xl bg-bad/10 px-5 py-4 font-semibold text-bad">{!! icon_svg('triangle-alert', 'size-5') !!}{{ trans_choice('ui.home.flags', $flags, ['count' => $flags]) }}</a>
@endif

@foreach (['waiting' => $waiting, 'opinions' => $opinions, 'todo' => $todo] as $key => $items)
    @if ($items->isNotEmpty())
        <section class="card mt-6 !border-brand">
            <h2 class="text-xl">{{ __('ui.home.'.$key) }} <span class="tag">{{ $items->count() }}</span></h2>
            @include('requests._list', ['items' => $items])
        </section>
    @endif
@endforeach

<section class="card mt-6">
    <h2 class="text-xl">{{ __('ui.home.mine') }}</h2>
    @if ($mine->isEmpty())<p class="mt-2 text-muted">{{ __('ui.request.none') }}</p>@else @include('requests._list', ['items' => $mine]) @endif
</section>

@if ($person)
    <section class="card mt-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl">{{ __('ui.home.access') }}</h2>
            <a href="{{ route('register.show', $person) }}" class="btn btn-sm">{{ __('ui.details') }}</a>
        </div>
        <div class="mt-3 flex flex-wrap gap-1.5">
            @forelse ($grants as $g)<span class="tag">{{ $register->name($g->type, $g->target_id) }}</span>@empty<p class="text-muted">{{ __('ui.person.no_access') }}</p>@endforelse
        </div>
    </section>
@endif

@if ($team->isNotEmpty())
    <section class="card mt-6">
        <h2 class="text-xl">{{ __('ui.home.team') }}</h2>
        <ul class="mt-2 divide-y divide-line">
            @foreach ($team as $p)
                <li class="flex items-center gap-3 py-2"><a class="flex-1 font-semibold underline" href="{{ route('register.show', $p) }}">{{ $p->name }}</a>
                    @if ($p->requestableBy($me))<a class="btn btn-sm" href="{{ route('requests.create', ['person' => $p->id]) }}">{{ __('ui.request.new') }}</a>@endif</li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
