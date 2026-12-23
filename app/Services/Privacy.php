<?php

namespace App\Services;

use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Retention periods (changeable in the pack, "retention:") and what enforces them. The company's
 * DPO decides the periods; these are only starting points.
 */
class Privacy
{
    public const DEFAULTS = [
        'record_years' => 5,         // a former person's access records, after they left
        'notification_days' => 90,
    ];

    public function periods(): array
    {
        return array_merge(self::DEFAULTS, array_intersect_key((array) setting('retention', []), self::DEFAULTS));
    }

    public function prune(): array
    {
        $p = $this->periods();
        $counts = [
            'notifications' => DB::table('notifications')->where('created_at', '<', now()->subDays($p['notification_days']))->delete(),
            'people' => $this->anonymiseLeavers($p['record_years']),
        ];
        if (array_sum($counts)) {
            Audit::log('privacy.pruned', null, $counts);
        }

        return $counts;
    }

    /** The history of what was held stays; who held it is forgotten. */
    private function anonymiseLeavers(int $years): int
    {
        $leavers = Person::with('user')->whereNull('anonymised_at')->whereNotNull('left_on')
            ->where('left_on', '<', now()->subYears($years))->get();
        foreach ($leavers as $person) {
            $user = $person->user;
            $person->forceFill(['name' => 'Former person '.$person->id, 'email' => null, 'username' => null, 'job_title' => null,
                'card_number' => null, 'notes' => null, 'user_id' => null, 'anonymised_at' => now()])->save();
            $person->requests()->update(['reason' => null, 'it_opinion' => null, 'decision_note' => null, 'done_note' => null]);
            $person->requests()->with('lines')->get()->flatMap->lines->where('type', 'card')->each->update(['value' => null, 'label' => '—']);
            if ($user && ! $user->isAdmin()) {
                $user->departments()->detach();
                $user->notifications()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->forceFill(['name' => 'Former person '.$person->id, 'email' => null, 'microsoft_id' => null, 'job_title' => null,
                    'password' => null, 'locale' => null, 'theme' => null, 'remember_token' => null, 'is_active' => false, 'anonymised_at' => now()])->save();
            }
        }

        return $leavers->count();
    }

    /** Everything about one person, for /me/data (GDPR articles 15 and 20). */
    public function export(User $user): array
    {
        $register = app(Register::class);
        $person = $user->person;

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => $user->only(['name', 'email', 'job_title', 'role', 'locale', 'theme', 'is_active', 'created_at', 'last_login_at']),
            'departments' => $user->departments()->get()->map(fn ($d) => ['name' => $d->label(), 'manager' => (bool) $d->pivot->is_lead])->all(),
            'register' => $person?->only(['name', 'kind', 'username', 'card_number', 'started_on', 'left_on']),
            'access' => $person?->grants()->orderBy('granted_on')->get()->map(fn ($g) => [
                'what' => $register->name($g->type, $g->target_id), 'from' => $g->granted_on?->toDateString(), 'until' => $g->revoked_on?->toDateString(),
            ])->all() ?? [],
            'requests' => $person?->requests()->with('lines')->get()->map(fn ($r) => [
                'number' => $r->code(), 'status' => $r->status, 'reason' => $r->reason, 'created_at' => $r->created_at,
                'changes' => $r->lines->map->only(['action', 'label'])->all(),
            ])->all() ?? [],
            'notifications' => $user->notifications()->get()->map(fn ($n) => ['at' => $n->created_at, 'data' => $n->data])->all(),
        ];
    }
}
