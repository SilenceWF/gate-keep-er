@extends('layouts.guest', ['title' => __('ui.privacy.title')])

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="card !p-8 sm:!p-10">
        <h1 class="text-3xl">{{ __('ui.privacy.title') }}</h1>
        <p class="mt-3">{{ __('ui.privacy.intro', ['company' => setting('company.legal_name', setting('company.name'))]) }}</p>
        <h2 class="mt-6 text-xl">{{ __('ui.privacy.what_title') }}</h2>
        <p class="mt-2">{{ __('ui.privacy.what') }}</p>
        <h2 class="mt-6 text-xl">{{ __('ui.privacy.how_long') }}</h2>
        <ul class="mt-2 list-disc ps-5">
            @foreach ($periods as $key => $value)
                <li>{{ __('ui.privacy.periods.'.$key, ['n' => $value]) }}</li>
            @endforeach
        </ul>
        <h2 class="mt-6 text-xl">{{ __('ui.privacy.rights_title') }}</h2>
        <p class="mt-2">{{ __('ui.privacy.rights', ['contact' => setting('company.privacy_contact') ?: setting('company.contact_email') ?: '—']) }}</p>
        <p class="mt-6"><a class="underline" href="{{ route('home') }}">← {{ __('ui.close') }}</a></p>
    </div>
</div>
@endsection
