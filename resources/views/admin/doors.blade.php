@extends('layouts.app', ['title' => __('admin.nav.doors')])

@section('content')
@include('admin._nav')
<h1 class="text-3xl sm:text-4xl">{{ __('admin.nav.doors') }}</h1>
<p class="mt-2 max-w-3xl text-muted">{{ __('admin.doors.lead') }}</p>

<h2 class="mt-6 text-2xl">{{ __('ui.doors.sites') }} &amp; {{ __('ui.doors.doors') }}</h2>
<div class="mt-3 grid gap-4 lg:grid-cols-2">
    @foreach ($sites as $site)
        <section class="card">
            <form method="POST" action="{{ route('admin.doors.sites.update', $site) }}" class="flex flex-wrap items-center gap-2">
                @csrf @method('PUT')
                <input class="field min-w-40 flex-1 font-extrabold" name="name" value="{{ $site->name }}" required maxlength="120" aria-label="{{ __('ui.doors.site') }}">
                <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-[var(--brand)]" @checked($site->is_active)>{{ __('admin.lists.active') }}</label>
                <button class="btn btn-sm">{{ __('ui.save') }}</button>
            </form>
            <ul class="mt-3 space-y-1">
                @foreach ($site->doors as $door)
                    <li><form method="POST" action="{{ route('admin.doors.doors.update', $door) }}" class="flex items-center gap-2">
                        @csrf @method('PUT')
                        <input class="field !min-h-9 flex-1 text-sm" name="name" value="{{ $door->name }}" required maxlength="120" aria-label="{{ __('ui.doors.door') }}">
                        <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-[var(--brand)]" @checked($door->is_active)>{{ __('admin.lists.active') }}</label>
                        <button class="icon-btn" aria-label="{{ __('ui.save') }}">{!! icon_svg('check', 'size-4') !!}</button>
                    </form></li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.doors.doors.store') }}" class="mt-3 flex items-end gap-2">
                @csrf<input type="hidden" name="site_id" value="{{ $site->id }}">
                <textarea class="field !min-h-11 py-2" name="names" rows="1" required placeholder="{{ __('admin.doors.add_doors') }}" aria-label="{{ __('admin.doors.add_doors') }}"></textarea>
                <button class="btn btn-sm">{{ __('ui.add') }}</button>
            </form>
        </section>
    @endforeach
</div>
<form method="POST" action="{{ route('admin.doors.sites.store') }}" class="card mt-4 flex max-w-xl items-end gap-3">
    @csrf<label class="flex-1"><span class="label">{{ __('admin.doors.new_site') }}</span><input class="field" name="name" required maxlength="120"></label><button class="btn-primary">{{ __('ui.add') }}</button>
</form>

<h2 class="mt-8 text-2xl">{{ __('ui.doors.groups') }}</h2>
<div class="mt-3 grid gap-4 lg:grid-cols-2">
    @foreach ($groups->concat([new \App\Models\DoorGroup]) as $group)
        @php($inGroup = $group->exists ? $group->doors->pluck('id')->all() : [])
        <form method="POST" action="{{ $group->exists ? route('admin.doors.groups.update', $group) : route('admin.doors.groups.store') }}" class="card">
            @csrf @if ($group->exists) @method('PUT') @endif
            <div class="flex flex-wrap items-center gap-2">
                <input class="field min-w-40 flex-1 font-extrabold" name="name" value="{{ $group->name }}" required maxlength="120" placeholder="{{ __('admin.doors.new_group') }}" aria-label="{{ __('ui.doors.group') }}">
                @if ($group->exists)<label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" class="accent-[var(--brand)]" @checked($group->is_active)>{{ __('admin.lists.active') }}</label>@endif
            </div>
            <div class="mt-3 max-h-60 overflow-y-auto">
                @foreach ($sites as $site)
                    @if ($site->doors->isNotEmpty())<h3 class="eyebrow mt-2">{{ $site->name }}</h3>@endif
                    @foreach ($site->doors as $door)
                        <label class="flex items-center gap-2 py-0.5"><input type="checkbox" name="doors[]" value="{{ $door->id }}" class="size-4 accent-[var(--brand)]" @checked(in_array($door->id, $inGroup, true))>{{ $door->name }}</label>
                    @endforeach
                @endforeach
            </div>
            <button class="btn btn-sm mt-3">{{ $group->exists ? __('ui.save') : __('ui.add') }}</button>
        </form>
    @endforeach
</div>
@endsection
