<?php

namespace App\Http\Controllers;

use App\Models\AccessRequest;
use App\Models\Person;
use App\Services\Checks;
use App\Services\Register;
use App\Services\Reviews;
use Illuminate\Http\Request;

/** What waits for me first, then my requests and what I hold. */
class HomeController extends Controller
{
    public function home(Request $request, Register $register, Reviews $reviews, Checks $checks)
    {
        $user = $request->user();
        $with = ['person', 'requester', 'lines'];
        $person = $user->person;

        return view('home', [
            'waiting' => $user->isAdmin() ? AccessRequest::with($with)->where('status', 'pending')->oldest()->get() : collect(),
            'opinions' => $user->role === 'it' ? AccessRequest::with($with)->where('status', 'pending')->whereNotNull('it_asked_at')->whereNull('it_opinion')->oldest()->get() : collect(),
            'todo' => $user->hasRole('admin', 'it') ? AccessRequest::with($with)->where('status', 'approved')->oldest('decided_at')->get() : collect(),
            'mine' => AccessRequest::with($with)->where('requester_id', $user->id)->where('kind', '!=', 'record')->latest('updated_at')->limit(10)->get(),
            'person' => $person,
            'grants' => $person?->activeGrants()->get() ?? collect(),
            'register' => $register,
            'team' => Person::current()->whereIn('department_id', $user->managedDepartmentIds())->where('id', '!=', $person?->id)->orderBy('name')->get(),
            'reviewOpen' => $user->isAdmin() ? $reviews->open() : null,
            'reviewDue' => $user->isAdmin() && $reviews->isDue(),
            'flags' => $user->seesEverything() ? array_sum(array_map('count', $checks->run())) : 0,
        ]);
    }
}
