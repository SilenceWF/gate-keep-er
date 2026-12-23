@extends('layouts.app', ['title' => __('ui.checks.title')])

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ __('ui.checks.title') }}</h1>
<p class="mt-2 max-w-3xl text-muted">{{ __('ui.checks.lead') }}</p>
@forelse ($checks as $key => $people)
    <section class="card mt-4">
        <h2 class="text-xl">{{ __('ui.checks.'.$key) }} <span class="tag">{{ $people->count() }}</span></h2>
        <ul class="mt-2 divide-y divide-line">
            @foreach ($people as $p)
                <li class="py-2"><a class="font-semibold underline" href="{{ route('register.show', $p) }}">{{ $p->name }}</a> <span class="text-sm text-muted">{{ implode(' · ', array_filter([$p->username, $p->card_number])) }}</span></li>
            @endforeach
        </ul>
    </section>
@empty
    <p class="mt-6 rounded-2xl bg-ok/10 px-5 py-4 font-semibold text-ok">{{ __('ui.checks.none') }}</p>
@endforelse
@endsection
