<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
    h1 { font-size: 16px; margin: 0 0 2px; } h2 { font-size: 12px; margin: 16px 0 4px; }
    table { width: 100%; border-collapse: collapse; } td, th { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; }
    .muted { color: #555; }
</style>
</head>
<body>
    <p class="muted">{{ setting('company.legal_name', setting('company.name')) }} · {{ local_dt(now()) }}</p>
    <h1>{{ __('ui.export.sheet_title') }}: {{ $person->name }}</h1>
    <p>{{ implode(' · ', array_filter([__('ui.kinds.'.$person->kind), $person->department?->label(), $person->username])) }}</p>
    <p>{{ __('ui.person.card') }}: {{ $person->card_number ?: '—' }}</p>
    <h2>{{ __('ui.person.holds') }}</h2>
    <table>
        <tr><th>{{ __('ui.export.what') }}</th><th>{{ __('ui.export.from') }}</th></tr>
        @foreach ($grants as $g)
            <tr><td>{{ $g->type === 'item' ? $register->categoryName($register->categoryOf('item', $g->target_id)) : __('ui.doors.one.'.$g->type) }}: {{ $register->name($g->type, $g->target_id) }}</td><td>{{ local_date($g->granted_on) }}</td></tr>
        @endforeach
    </table>
    <h2>{{ __('ui.person.opens') }}</h2>
    <p>{{ $doors->map->label()->implode(', ') ?: '—' }}</p>
    <table style="margin-top: 40px">
        <tr><td style="height: 50px">{{ __('ui.export.sign_person') }}</td><td>{{ __('ui.export.sign_officer') }}</td></tr>
    </table>
</body>
</html>
