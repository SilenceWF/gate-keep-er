@extends('layouts.app', ['title' => __('ui.nav.requests')])

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-3xl sm:text-4xl">{{ __('ui.nav.requests') }}</h1>
    @unless (auth()->user()->role === 'auditor')<a href="{{ route('requests.create') }}" class="btn-primary">{!! icon_svg('plus', 'size-5') !!}{{ __('ui.request.new') }}</a>@endunless
</div>
<div class="mt-5 flex flex-wrap gap-2">
    <a href="{{ route('requests.index') }}" class="{{ $status ? 'chip' : 'chip-on' }}">{{ __('ui.all') }}</a>
    @foreach (\App\Models\AccessRequest::STATUSES as $s)
        <a href="{{ route('requests.index', ['status' => $s]) }}" class="{{ $status === $s ? 'chip-on' : 'chip' }}">{{ __('ui.status.'.$s) }}</a>
    @endforeach
</div>
<section class="card mt-4">
    @if ($requests->isEmpty())<p class="text-muted">{{ __('ui.request.none') }}</p>@else @include('requests._list', ['items' => $requests]) @endif
</section>
<div class="mt-4">{{ $requests->links() }}</div>
@endsection
