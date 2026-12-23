<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Throwable;

/** Who is told. A mail server that is down never gets in the way of the change itself. */
class Notifier
{
    public function admins(Notification $n, ?User $except = null): void
    {
        $this->send(User::where('role', 'admin')->where('is_active', true)->get(), $n, $except);
    }

    /** The IT people; the admins when there are none. */
    public function it(Notification $n, ?User $except = null): void
    {
        $it = User::where('role', 'it')->where('is_active', true)->get();
        $this->send($it->isEmpty() ? User::where('role', 'admin')->where('is_active', true)->get() : $it, $n, $except);
    }

    /** Whoever asked, and the person it is about if they have an account. */
    public function requester(AccessRequest $request, Notification $n): void
    {
        $users = collect([$request->requester, $request->person->user])->filter(fn ($u) => $u?->is_active)->unique('id');
        $this->send($users, $n, auth()->user());
    }

    private function send(iterable $users, Notification $n, ?User $except): void
    {
        foreach ($users as $user) {
            if ($except && $user->id === $except->id) {
                continue;
            }
            try {
                $user->notify($n);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
