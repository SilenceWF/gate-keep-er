<ul class="mt-2 divide-y divide-line">
    @foreach ($items as $r)
        <li>
            <a href="{{ route('requests.show', $r) }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 hover:bg-soft">
                <span class="w-20 flex-none font-extrabold tabular-nums">{{ $r->code() }}</span>
                <span class="min-w-40 flex-1">
                    <span class="block font-semibold">{{ $r->person->name }}@if ($r->kind !== 'access') <span class="tag">{{ __('ui.request.kinds.'.$r->kind) }}</span>@endif</span>
                    <span class="block truncate text-sm text-muted">{{ $r->lines->map(fn ($l) => ($l->action === 'grant' ? '+ ' : '− ').($l->type === 'card' ? __('ui.person.card') : $l->label))->implode(' · ') }}</span>
                </span>
                <span class="text-sm text-muted">{{ $r->requester?->name }} · {{ local_dt($r->created_at, 'd/m/Y') }}</span>
                @include('partials.status')
            </a>
        </li>
    @endforeach
</ul>
