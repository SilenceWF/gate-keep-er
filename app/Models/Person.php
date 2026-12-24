<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    public const KINDS = ['employee', 'external', 'service'];

    protected $guarded = ['id'];

    protected $casts = ['started_on' => 'date', 'left_on' => 'date', 'anonymised_at' => 'datetime'];

    public static function normaliseName(string $name): string
    {
        return upper(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value) => self::normaliseName((string) $value));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function grants(): HasMany
    {
        return $this->hasMany(Grant::class);
    }

    /** What they hold now. */
    public function activeGrants(): HasMany
    {
        return $this->grants()->whereNull('revoked_on');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(AccessRequest::class);
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->whereNull('left_on');
    }

    /** The whole register for security roles; a manager's departments and oneself otherwise. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->seesEverything()) {
            return $q;
        }

        return $q->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('department_id', $user->managedDepartmentIds()));
    }

    public function hasSignIn(): bool
    {
        return (bool) $this->user?->is_active && filled($this->user->email);
    }

    /** Who may ask for access for this person: themselves, else their department manager; the admin always. */
    public function requestableBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->role === 'auditor' || $this->left_on) {
            return false;
        }
        if ($this->user_id === $user->id) {
            return true;
        }

        return ! $this->hasSignIn() && in_array($this->department_id, $user->managedDepartmentIds(), true);
    }
}
