@extends('layouts.app', ['title' => __('ui.review.title')])

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ __('ui.review.title') }}</h1>
<p class="mt-2 max-w-3xl text-muted">{{ __('ui.review.lead', ['n' => $months]) }}</p>

@if ($open)
    <section class="card mt-5">
        <h2 class="text-xl">{{ __('ui.review.open', ['date' => local_date($open->due_on)]) }}</h2>
        <p class="mt-1 text-muted">{{ __('ui.review.progress', ['done' => $people->where('left', 0)->count(), 'total' => $people->count()]) }}</p>
        <ul class="mt-2 divide-y divide-line">
            @foreach ($people as $row)
                <li class="flex flex-wrap items-center gap-3 py-2">
                    <a class="min-w-40 flex-1 font-semibold underline" href="{{ route('reviews.show', [$open, $row['person']]) }}">{{ $row['person']->name }}</a>
                    <span class="text-sm text-muted">{{ $row['person']->department?->label() }}</span>
                    <span @class(['tag', '!bg-ok/15 !text-ok' => ! $row['left']])>{{ $row['left'] ? __('ui.review.to_check', ['n' => $row['left']]) : __('ui.review.checked') }}</span>
                </li>
            @endforeach
        </ul>
    </section>
@else
    <section class="card mt-5">
        <p @class(['font-semibold', 'text-warn' => $isDue])>{{ $isDue ? __('ui.review.due_now') : __('ui.review.next', ['date' => local_date($nextDue)]) }}</p>
        @if (auth()->user()->isAdmin())<form method="POST" action="{{ route('reviews.start') }}" class="mt-3">@csrf<button class="btn-primary">{!! icon_svg('play', 'size-4') !!}{{ __('ui.review.start') }}</button></form>@endif
    </section>
@endif

@if ($past->isNotEmpty())
    <section class="card mt-4 overflow-x-auto">
        <h2 class="text-xl">{{ __('ui.review.past') }}</h2>
        <table class="table-clean mt-2">
            <thead><tr><th>{{ __('ui.review.started_on') }}</th><th>{{ __('ui.review.closed_on') }}</th><th>{{ __('ui.review.items') }}</th><th>{{ __('ui.review.removed') }}</th></tr></thead>
            <tbody>@foreach ($past as $p)<tr><td>{{ local_date($p->created_at) }}</td><td>{{ local_date($p->closed_at) }}</td><td>{{ $p->items_count }}</td><td>{{ $p->removed_count }}</td></tr>@endforeach</tbody>
        </table>
    </section>
@endif
@endsection
