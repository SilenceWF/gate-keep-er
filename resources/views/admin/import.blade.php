@extends('layouts.app', ['title' => __('admin.nav.import')])

@section('content')
@include('admin._nav')
<h1 class="text-3xl sm:text-4xl">{{ __('admin.import.title') }}</h1>
<p class="mt-2 max-w-3xl text-muted">{{ __('admin.import.lead') }}</p>
<form method="POST" action="{{ route('admin.import.upload') }}" enctype="multipart/form-data" class="card mt-5 flex flex-wrap items-center gap-3">
    @csrf<input type="file" name="file" accept=".xlsx" required class="field max-w-md py-2" aria-label="{{ __('admin.import.title') }}"><button class="btn">{{ __('admin.import.preview') }}</button>
</form>
@if ($report)
    <section class="card mt-4 !border-brand">
        <h2 class="text-xl">{{ __('admin.import.summary', ['new' => $report['people_new'], 'updated' => $report['people_updated'], 'grants' => $report['grants']]) }}</h2>
        @foreach (['departments', 'items', 'doors'] as $key)
            @if ($report[$key])<details class="mt-3"><summary class="cursor-pointer font-bold">{{ __('admin.import.new_'.$key) }} ({{ count($report[$key]) }})</summary><ul class="mt-1 list-disc ps-5 text-muted">@foreach ($report[$key] as $line)<li>{{ $line }}</li>@endforeach</ul></details>@endif
        @endforeach
        @if ($report['skipped'])<p class="mt-3 rounded-xl bg-warn/10 p-3 font-semibold text-warn">{{ __('admin.import.skipped', ['rows' => implode(', ', $report['skipped'])]) }}</p>@endif
        <form method="POST" action="{{ route('admin.import.apply') }}" class="mt-4">@csrf<input type="hidden" name="token" value="{{ $token }}"><button class="btn-primary">{{ __('admin.import.apply') }}</button></form>
    </section>
@endif
<section class="card mt-4">
    <h2 class="text-lg">{{ __('admin.import.columns') }}</h2>
    <p class="mt-1 text-sm text-muted">{{ implode(' · ', array_merge(array_values($config['columns']), array_keys($config['lists']), array_keys($config['flags']))) }}</p>
</section>
@endsection
