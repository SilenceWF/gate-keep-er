<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccessRequest extends Model
{
    public const STATUSES = ['pending', 'approved', 'done', 'denied', 'cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['it_asked_at' => 'datetime', 'decided_at' => 'datetime', 'done_at' => 'datetime'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    public function doer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RequestLine::class)->orderBy('id');
    }

    public function code(): string
    {
        return 'GK-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->seesEverything()) {
            return $q;
        }

        return $q->where(fn ($q) => $q->where('requester_id', $user->id)
            ->orWhereIn('person_id', Person::query()->visibleTo($user)->select('id')));
    }
}
