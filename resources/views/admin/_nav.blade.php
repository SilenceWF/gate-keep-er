@php
    $items = [];
    if (auth()->user()->isAdmin()) {
        $items = [
            ['admin.users.index', 'users-round', 'users', ['admin.users.*', 'admin.entra.*']],
            ['admin.departments.index', 'network', 'departments', ['admin.departments.*']],
            ['admin.lists.index', 'list', 'lists', ['admin.lists.*']],
            ['admin.doors.index', 'door-open', 'doors', ['admin.doors.*']],
            ['admin.import', 'file-spreadsheet', 'import', ['admin.import*']],
        ];
    }
    $items[] = ['admin.audit', 'scroll-text', 'audit', ['admin.audit']];
    if (auth()->user()->isAdmin()) {
        $items[] = ['admin.settings', 'settings', 'settings', ['admin.settings']];
    }
@endphp
<nav class="mb-6 flex gap-1 overflow-x-auto rounded-2xl bg-soft p-1 text-sm font-bold" aria-label="{{ __('ui.nav.admin') }}">
    @foreach ($items as [$route, $icon, $key, $active])
        @php($on = request()->routeIs(...$active))
        <a href="{{ route($route) }}" @class(['flex flex-none items-center gap-2 rounded-xl px-3 py-2', 'bg-surface text-ink shadow-sm' => $on, 'text-muted hover:text-ink' => ! $on])>{!! icon_svg($icon, 'size-4') !!}{{ __('admin.nav.'.$key) }}</a>
    @endforeach
</nav>
