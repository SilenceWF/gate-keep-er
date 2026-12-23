@extends('layouts.app', ['title' => $r->code()])

@section('content')
@php($me = auth()->user())
<div class="flex flex-wrap items-center gap-3">
    <h1 class="text-3xl sm:text-4xl">{{ $r->code() }}</h1>
    @include('partials.status')
    @if ($r->kind !== 'access')<span class="tag">{{ __('ui.request.kinds.'.$r->kind) }}</span>@endif
</div>
<p class="mt-2 text-lg"><a class="font-bold underline" href="{{ route('register.show', $r->person) }}">{{ $r->person->name }}</a>@if ($r->person->department) · {{ $r->person->department->label() }}@endif</p>

<section class="card mt-5">
    <h2 class="text-xl">{{ __('ui.request.changes') }}</h2>
    <ul class="mt-2 divide-y divide-line">
        @foreach ($r->lines as $l)
            <li class="flex flex-wrap items-center gap-3 py-2">
                <span @class(['tag', '!bg-ok/15 !text-ok' => $l->action === 'grant', '!bg-bad/15 !text-bad' => $l->action === 'revoke'])>{{ __('ui.request.actions.'.$l->action) }}</span>
                <span class="text-sm text-muted">{{ $l->type === 'item' ? $register->categoryName($l->category) : ($l->type === 'card' ? __('ui.person.card') : __('ui.doors.one.'.$l->type)) }}</span>
                <span class="font-semibold">{{ $l->type === 'card' && ! $me->seesEverything() ? '••••' : $l->label }}</span>
            </li>
        @endforeach
    </ul>
    <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 border-t border-line pt-4 text-sm">
        <dt class="text-muted">{{ __('ui.request.requester') }}</dt><dd>{{ $r->requester?->name ?? '—' }} · {{ local_dt($r->created_at) }}</dd>
        @if ($r->reason)<dt class="text-muted">{{ __('ui.request.reason') }}</dt><dd class="prose-app">{{ $r->reason }}</dd>@endif
        @if ($r->it_asked_at)<dt class="text-muted">{{ __('ui.request.it_opinion') }}</dt><dd class="prose-app">{{ $r->it_opinion ?? __('ui.request.it_waiting') }}</dd>@endif
        @if ($r->decided_at)<dt class="text-muted">{{ __('ui.status.'.($r->status === 'denied' ? 'denied' : 'approved')) }}</dt><dd>{{ $r->decider?->name }} · {{ local_dt($r->decided_at) }}@if ($r->decision_note)<span class="block prose-app">{{ $r->decision_note }}</span>@endif</dd>@endif
        @if ($r->done_at)<dt class="text-muted">{{ __('ui.status.done') }}</dt><dd>{{ $r->doer?->name }} · {{ local_dt($r->done_at) }}@if ($r->done_note)<span class="block prose-app">{{ $r->done_note }}</span>@endif</dd>@endif
    </dl>
</section>

@if ($r->status === 'pending' && $me->isAdmin())
    <form method="POST" action="{{ route('requests.decide', $r) }}" class="card mt-4 !border-brand">
        @csrf
        <label><span class="label">{{ __('ui.request.note') }}</span><textarea class="field min-h-20 py-2" name="note" maxlength="1000">{{ old('note') }}</textarea><span class="hint">{{ __('ui.request.note_hint') }}</span></label>
        <div class="mt-3 flex flex-wrap gap-2">
            <button class="btn-primary" name="decision" value="approve">{!! icon_svg('check', 'size-4') !!}{{ __('ui.request.approve') }}</button>
            <button class="btn-danger" name="decision" value="deny">{!! icon_svg('x', 'size-4') !!}{{ __('ui.request.deny') }}</button>
            @unless ($r->it_asked_at)<button class="btn-ghost" form="ask-it">{!! icon_svg('message-circle-question', 'size-4') !!}{{ __('ui.request.ask_it') }}</button>@endunless
        </div>
    </form>
    <form id="ask-it" method="POST" action="{{ route('requests.ask', $r) }}">@csrf</form>
@endif

@if ($r->status === 'pending' && $me->role === 'it' && $r->it_asked_at)
    <form method="POST" action="{{ route('requests.opinion', $r) }}" class="card mt-4 !border-brand">
        @csrf
        <label><span class="label">{{ __('ui.request.your_opinion') }}</span><textarea class="field min-h-20 py-2" name="opinion" maxlength="1000" required>{{ old('opinion', $r->it_opinion) }}</textarea></label>
        <button class="btn-primary mt-3">{{ __('ui.save') }}</button>
    </form>
@endif

@if ($r->status === 'approved' && $me->hasRole('admin', 'it'))
    <form method="POST" action="{{ route('requests.done', $r) }}" class="card mt-4 !border-brand">
        @csrf
        <h2 class="text-xl">{{ __('ui.request.do_title') }}</h2>
        <p class="mt-1 text-muted">{{ __('ui.request.do_lead') }}</p>
        <label class="mt-3 block"><span class="label">{{ __('ui.request.note') }}</span><textarea class="field min-h-20 py-2" name="note" maxlength="1000"></textarea></label>
        <button class="btn-primary mt-3">{!! icon_svg('check-check', 'size-4') !!}{{ __('ui.request.done_button') }}</button>
    </form>
@endif

@if (in_array($r->status, ['pending', 'approved']) && ($me->isAdmin() || ($r->requester_id === $me->id && $r->status === 'pending')))
    <form method="POST" action="{{ route('requests.cancel', $r) }}" class="mt-4" onsubmit="return confirm(@js(__('ui.request.confirm_cancel')))">@csrf<button class="text-sm font-bold text-bad underline">{{ __('ui.request.cancel') }}</button></form>
@endif
@endsection
