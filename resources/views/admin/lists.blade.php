@extends('layouts.app', ['title' => __('admin.nav.lists')])

@section('content')
@include('admin._nav')
<h1 class="text-3xl sm:text-4xl">{{ __('admin.nav.lists') }}</h1>
<p class="mt-2 max-w-3xl text-muted">{{ __('admin.lists.lead') }}</p>
<div class="mt-6 grid gap-4 lg:grid-cols-2">
    @foreach ($categories as $c)
        <section class="card" id="{{ $c['key'] }}">
            <h2 class="text-xl">{{ loc($c['name']) }}</h2>
            <ul class="mt-2 divide-y divide-line">
                @foreach ($items[$c['key']] ?? [] as $item)
                    <li class="py-1" x-data="{ open: false }">
                        <div class="flex items-center gap-2">
                            <span @class(['min-w-0 flex-1', 'text-muted line-through' => ! $item->is_active])><span class="font-semibold">{{ $item->name }}</span>@if ($item->description)<span class="block text-sm text-muted">{{ $item->description }}</span>@endif</span>
                            <button type="button" class="icon-btn" @click="open = !open" :aria-expanded="open" aria-label="{{ __('ui.edit') }} {{ $item->name }}">{!! icon_svg('pencil', 'size-4') !!}</button>
                        </div>
                        <form x-show="open" x-cloak method="POST" action="{{ route('admin.lists.update', $item) }}" class="space-y-2 pb-2">
                            @csrf @method('PUT')
                            <input class="field" name="name" value="{{ $item->name }}" required maxlength="190" aria-label="{{ __('admin.lists.name') }}">
                            <input class="field" name="description" value="{{ $item->description }}" maxlength="500" placeholder="{{ __('admin.lists.description') }}">
                            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="size-4 accent-[var(--brand)]" @checked($item->is_active)>{{ __('admin.lists.active') }}</label>
                            <button class="btn-primary btn-sm">{{ __('ui.save') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.lists.store') }}" class="mt-3 flex items-end gap-2">
                @csrf<input type="hidden" name="category" value="{{ $c['key'] }}">
                <textarea class="field !min-h-11 py-2" name="names" rows="1" required placeholder="{{ __('admin.lists.add_hint') }}" aria-label="{{ __('admin.lists.add_hint') }}"></textarea>
                <button class="btn btn-sm">{{ __('ui.add') }}</button>
            </form>
        </section>
    @endforeach
</div>
<form method="POST" action="{{ route('admin.lists.create') }}" class="card mt-6 flex max-w-2xl flex-wrap items-end gap-3">
    @csrf
    <h2 class="w-full text-lg">{{ __('admin.lists.new') }}</h2>
    <label class="flex-1"><span class="label">{{ __('admin.lists.name_el') }}</span><input class="field" name="name_el" maxlength="80"></label>
    <label class="flex-1"><span class="label">{{ __('admin.lists.name_en') }}</span><input class="field" name="name_en" maxlength="80"></label>
    <button class="btn-primary">{{ __('ui.add') }}</button>
</form>
@endsection
