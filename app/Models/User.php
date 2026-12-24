<?php

namespace App\Models;

use App\Services\Register;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference
{
    use HasFactory, Notifiable;

    /**
     * admin: the information security officer (approves requests, runs the app). it: makes the approved
     * changes. auditor: reads everything, changes nothing. member: asks for access, for themselves or
     * (as department manager) for their team.
     */
    public const ROLES = ['member', 'it', 'auditor', 'admin'];

    public const THEMES = ['system', 'light', 'dark'];

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'deactivated_by_sync_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'anonymised_at' => 'datetime',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (?string $value) => Person::normaliseName((string) $value));
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->withPivot('is_lead')->withTimestamps()->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('is_active')) {
                $user->deactivated_at = $user->is_active ? null : now();
            }
        });
        static::saved(fn (User $user) => Register::personFor($user));
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Sees the whole register. */
    public function seesEverything(): bool
    {
        return $this->hasRole('admin', 'auditor', 'it');
    }

    public function person(): HasOne
    {
        return $this->hasOne(Person::class);
    }

    /** Departments I manage. @return int[] */
    public function managedDepartmentIds(): array
    {
        return $this->departments()->wherePivot('is_lead', true)->pluck('departments.id')->all();
    }

    public function inDepartment(string $key): bool
    {
        return $this->departments()->where('departments.key', $key)->exists();
    }

    /** @return int[] */
    public function departmentIds(): array
    {
        return $this->relationLoaded('departments')
            ? $this->departments->pluck('id')->all()
            : $this->departments()->pluck('departments.id')->all();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /** Emails are written in the language the person chose, else the company default. */
    public function preferredLocale(): string
    {
        return $this->locale ?: (string) setting('default_locale', config('app.locale'));
    }
}
