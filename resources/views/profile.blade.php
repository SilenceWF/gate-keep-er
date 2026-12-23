@extends('layouts.app', ['title' => __('ui.nav.profile')])

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ __('ui.nav.profile') }}</h1>
<section class="card mt-6 max-w-xl">
    <h2 class="text-xl">{{ __('ui.privacy.title') }}</h2>
    <p class="mt-1 text-muted">{{ __('ui.privacy.download_lead') }}</p>
    <div class="mt-3 flex flex-wrap gap-2">
        <a class="btn" href="{{ route('me.data') }}">{{ __('ui.privacy.download') }}</a>
        <a class="btn-ghost" href="{{ route('privacy') }}">{{ __('ui.privacy.notice') }}</a>
    </div>
</section>
@endsection
