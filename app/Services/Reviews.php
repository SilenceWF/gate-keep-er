<?php

namespace App\Services;

use App\Models\Grant;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The periodic access review (ISO/IEC 27001 A.5.18): every grant is confirmed or taken away. */
class Reviews
{
    public const DAYS_TO_FINISH = 30;

    public function __construct(private Requests $requests, private HubLink $hub) {}

    public function months(): int
    {
        return max(1, (int) setting('review_months', 6));
    }

    public function open(): ?Review
    {
        return Review::whereNull('closed_at')->latest('id')->first();
    }

    /** When the next one should start: now, when there has never been one. */
    public function nextDue(): Carbon
    {
        $last = Review::whereNotNull('closed_at')->latest('closed_at')->first();

        return $last ? $last->closed_at->copy()->addMonths($this->months())->startOfDay() : today_local();
    }

    public function isDue(): bool
    {
        return ! $this->open() && Grant::whereNull('revoked_on')->exists() && $this->nextDue()->lte(today_local());
    }

    public function start(User $by): Review
    {
        abort_unless($by->isAdmin(), 403);
        abort_if($this->open() !== null, 409);
        $review = DB::transaction(function () use ($by) {
            $review = Review::create(['started_by_id' => $by->id, 'due_on' => today_local()->addDays(self::DAYS_TO_FINISH)]);
            $review->items()->createMany(Grant::whereNull('revoked_on')->orderBy('person_id')->get()
                ->map(fn (Grant $g) => ['person_id' => $g->person_id, 'grant_id' => $g->id])->all());

            return $review;
        });
        Audit::log('review.started', $review, ['grants' => $review->items()->count()]);
        $this->hub->refreshLater();

        return $review;
    }

    /**
     * Decide one person's items. What is not kept goes to IT as an approved removal.
     *
     * @param  int[]  $keep  ids of the review items that stay
     */
    public function decide(Review $review, Person $person, User $by, array $keep): void
    {
        abort_unless($by->isAdmin(), 403);
        abort_if($review->closed_at !== null, 409);
        $items = $review->items()->where('person_id', $person->id)->whereNull('decision')->with('grant')->get();
        $revoke = [];
        DB::transaction(function () use ($items, $keep, $by, &$revoke) {
            foreach ($items as $item) {
                $decision = $item->grant->revoked_on ? 'gone' : (in_array($item->id, $keep, true) ? 'keep' : 'revoke');
                $item->update(['decision' => $decision, 'decided_by_id' => $by->id, 'decided_at' => now()]);
                if ($decision === 'revoke') {
                    $revoke[] = $item->grant->type.':'.$item->grant->target_id;
                }
            }
        });
        Audit::log('review.person_reviewed', $person, ['review' => $review->id, 'kept' => $items->where('decision', 'keep')->count(), 'removed' => count($revoke)]);

        if ($revoke) {
            $register = app(Register::class);
            $wanted = array_diff($register->held($person), $revoke);
            $this->requests->file($person, $by, $this->requests->changes($person, $wanted, null), __('ui.review.reason', ['date' => local_date($review->created_at)]), 'review');
        }
        if (! $review->items()->whereNull('decision')->exists()) {
            $review->update(['closed_at' => now()]);
            Audit::log('review.closed', $review);
        }
        $this->hub->refreshLater();
    }
}
