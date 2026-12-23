<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Review;
use App\Services\Register;
use App\Services\Reviews;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Reviews $reviews)
    {
        $open = $reviews->open();
        $items = $open?->items()->with('person.department')->get() ?? collect();

        return view('reviews.index', [
            'open' => $open,
            'people' => $items->groupBy('person_id')->map(fn ($g) => ['person' => $g->first()->person, 'total' => $g->count(), 'left' => $g->whereNull('decision')->count()])
                ->sortBy(fn ($x) => [$x['left'] === 0, $x['person']->name])->values(),
            'past' => Review::whereNotNull('closed_at')->withCount(['items', 'items as removed_count' => fn ($q) => $q->where('decision', 'revoke')])->latest('id')->get(),
            'nextDue' => $reviews->nextDue(),
            'isDue' => $reviews->isDue(),
            'months' => $reviews->months(),
        ]);
    }

    public function start(Request $request, Reviews $reviews)
    {
        $reviews->start($request->user());

        return redirect()->route('reviews.index')->with('status', __('ui.review.started'));
    }

    public function show(Review $review, Person $person, Register $register)
    {
        return view('reviews.show', [
            'review' => $review,
            'person' => $person,
            'register' => $register,
            'items' => $review->items()->where('person_id', $person->id)->with('grant')->get(),
        ]);
    }

    public function decide(Request $request, Review $review, Person $person, Reviews $reviews)
    {
        $data = $request->validate(['keep' => 'array', 'keep.*' => 'integer']);
        $reviews->decide($review, $person, $request->user(), array_map('intval', $data['keep'] ?? []));

        return redirect()->route('reviews.index')->with('status', __('ui.saved'));
    }
}
