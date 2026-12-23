<span @class(['tag',
    '!bg-ok/15 !text-ok' => $r->status === 'done',
    '!bg-bad/15 !text-bad' => in_array($r->status, ['denied', 'cancelled']),
    '!bg-warn/15 !text-warn' => $r->status === 'pending',
    '!bg-brand-soft' => $r->status === 'approved',
])>{{ __('ui.status.'.$r->status) }}</span>
