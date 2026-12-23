@extends('layouts.app', ['title' => $person->exists ? $person->name : __('ui.person.new')])

@section('content')
@php($linked = (bool) $person->user_id)
<div class="mx-auto max-w-2xl">
    <h1 class="text-3xl">{{ $person->exists ? $person->name : __('ui.person.new') }}</h1>
    @if ($linked)<p class="mt-2 text-muted">{{ __('ui.person.linked') }} <a class="underline" href="{{ route('admin.users.edit', $person->user_id) }}">{{ __('admin.nav.users') }}</a></p>@endif
    <form method="POST" action="{{ $person->exists ? route('register.update', $person) : route('register.store') }}" class="card mt-5 grid gap-4 sm:grid-cols-2">
        @csrf
        @if ($person->exists) @method('PUT') @endif
        <label><span class="label">{{ __('ui.person.name') }}</span><input class="field" name="name" value="{{ old('name', $person->name) }}" maxlength="120" @disabled($linked) required></label>
        <label><span class="label">{{ __('ui.person.kind') }}</span><select class="field" name="kind">@foreach (\App\Models\Person::KINDS as $k)<option value="{{ $k }}" @selected(old('kind', $person->kind) === $k)>{{ __('ui.kinds.'.$k) }}</option>@endforeach</select></label>
        <label><span class="label">{{ __('ui.departments.one') }}</span><select class="field" name="department_id"><option value="">—</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected((int) old('department_id', $person->department_id) === $d->id)>{{ $d->label() }}</option>@endforeach</select></label>
        <label><span class="label">{{ __('ui.person.job_title') }}</span><input class="field" name="job_title" value="{{ old('job_title', $person->job_title) }}" maxlength="120" @disabled($linked)></label>
        <label><span class="label">{{ __('ui.person.username') }}</span><input class="field" name="username" value="{{ old('username', $person->username) }}" maxlength="120"></label>
        <label><span class="label">{{ __('ui.auth.email') }}</span><input class="field" type="email" name="email" value="{{ old('email', $person->email) }}" maxlength="190" @disabled($linked)></label>
        <label><span class="label">{{ __('ui.person.card') }}</span><input class="field" name="card_number" value="{{ old('card_number', $person->card_number) }}" maxlength="40"></label>
        <label><span class="label">{{ __('ui.person.started_on') }}</span><input class="field" type="date" name="started_on" value="{{ old('started_on', $person->started_on?->format('Y-m-d')) }}"></label>
        <label class="sm:col-span-2"><span class="label">{{ __('ui.person.notes') }}</span><textarea class="field min-h-20 py-2" name="notes" maxlength="2000">{{ old('notes', $person->notes) }}</textarea></label>
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">{{ __('ui.save') }}</button><a class="btn-ghost" href="{{ $person->exists ? route('register.show', $person) : route('register.index') }}">{{ __('ui.cancel') }}</a></div>
    </form>
</div>
@endsection
