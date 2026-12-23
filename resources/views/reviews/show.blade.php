@extends('layouts.app', ['title' => $person->name])

@section('content')
@php($editable = auth()->user()->isAdmin() && ! $review->closed_at && $items->whereNull('decision')->isNotEmpty())
<h1 class="text-3xl">{{ $person->name }}</h1>
<p class="mt-1 text-muted">{{ __('ui.review.person_lead') }}</p>
<form method="POST" action="{{ route('reviews.decide', [$review, $person]) }}" class="card mt-5">
    @csrf
    <ul class="divide-y divide-line">
        @foreach ($items as $item)
            <li class="py-2">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="keep[]" value="{{ $item->id }}" class="size-4 accent-[var(--brand)]" @checked($item->decision !== 'revoke' && ! $item->grant->revoked_on) @disabled(! $editable || $item->decision || $item->grant->revoked_on)>
                    <span class="flex-1"><span class="font-semibold">{{ $register->name($item->grant->type, $item->grant->target_id) }}</span>
                        <span class="block text-sm text-muted">{{ $item->grant->type === 'item' ? $register->categoryName($register->categoryOf('item', $item->grant->target_id)) : __('ui.doors.one.'.$item->grant->type) }} · {{ __('ui.review.since', ['date' => local_date($item->grant->granted_on)]) }}</span></span>
                    @if ($item->decision)<span class="tag">{{ __('ui.review.decisions.'.$item->decision) }}</span>@endif
                </label>
            </li>
        @endforeach
    </ul>
    <div class="mt-4 flex flex-wrap gap-2">
        @if ($editable)<button class="btn-primary">{{ __('ui.review.confirm') }}</button>@endif
        <a class="btn-ghost" href="{{ route('reviews.index') }}">{{ __('ui.close') }}</a>
    </div>
</form>
@endsection
