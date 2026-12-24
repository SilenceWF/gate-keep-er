<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\Review;
use App\Services\Audit;
use App\Services\Register;
use App\Services\Reviews;
use Tests\TestCase;

class MergeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
    }

    private function give(Person $person, array $access, ?string $card = null): void
    {
        $this->actingAs($this->person('admin'))->post('/requests', ['person' => $person->id, 'record' => 1, 'reason' => 'x', 'access' => $access]
            + ($card ? ['card_number' => $card] : []));
    }

    public function test_the_duplicate_gives_its_history_and_details_and_is_deleted(): void
    {
        $account = $this->person('operator')->person;
        $excel = $this->worker(['name' => $account->name, 'username' => 'op@files.local']);
        $this->give($excel, [$this->item('VPN'), $this->door('Server room')], '4242');
        $this->give($account, [$this->item('VPN')]);

        $this->actingAs($this->person('admin'))->get("/register/$account->id")->assertOk()->assertSee('4242');
        $this->actingAs($this->person('admin'))->post("/register/$account->id/merge", ['other' => $excel->id])->assertSessionHasNoErrors();

        $this->assertNull(Person::find($excel->id));
        $account->refresh();
        $this->assertSame(['4242', 'op@files.local'], [$account->card_number, $account->username]);
        $this->assertEqualsCanonicalizing([$this->item('VPN'), $this->door('Server room')], app(Register::class)->held($account));
        $this->assertSame(2, $account->requests()->count());
        $this->assertNull(Audit::firstBrokenLink());
    }

    public function test_the_same_access_on_both_is_held_once_and_its_review_decision_survives(): void
    {
        $admin = $this->person('admin');
        $keep = $this->worker(['name' => 'Entered Twice']);
        $drop = $this->worker(['name' => 'Entered Twice']);
        foreach ([$keep, $drop] as $person) {
            $this->give($person, [$this->item('VPN')]);
        }
        $this->actingAs($admin)->post('/reviews');
        $review = Review::firstOrFail();
        $decided = $review->items()->where('person_id', $drop->id)->firstOrFail();
        app(Reviews::class)->decide($review, $drop, $admin, [$decided->id]);

        $this->actingAs($admin)->post("/register/$keep->id/merge", ['other' => $drop->id])->assertSessionHasNoErrors();

        // One is still held; the other is closed, as history, and never removed.
        $this->assertSame([$this->item('VPN')], app(Register::class)->held($keep->refresh()));
        $this->assertSame([1, 2], [$keep->activeGrants()->count(), $keep->grants()->count()]);
        $this->assertSame(2, $review->items()->where('person_id', $keep->id)->count());
        $this->assertSame(['keep', $keep->id, $admin->id], [$decided->refresh()->decision, $decided->person_id, $decided->decided_by_id]);
        $this->assertNotNull($decided->grant->revoked_on);
        $this->assertNull(Audit::firstBrokenLink());
    }

    public function test_a_closed_double_still_waiting_in_a_review_does_not_take_the_access_away(): void
    {
        $admin = $this->person('admin');
        $keep = $this->worker(['name' => 'Entered Twice']);
        $drop = $this->worker(['name' => 'Entered Twice']);
        foreach ([$keep, $drop] as $person) {
            $this->give($person, [$this->item('VPN')]);
        }
        $this->actingAs($admin)->post('/reviews');
        $review = Review::firstOrFail();
        $held = $review->items()->where('person_id', $keep->id)->firstOrFail();
        $double = $review->items()->where('person_id', $drop->id)->firstOrFail();

        $this->actingAs($admin)->post("/register/$keep->id/merge", ['other' => $drop->id])->assertSessionHasNoErrors();
        app(Reviews::class)->decide($review, $keep->refresh(), $admin, [$held->id]);

        $this->assertSame(['keep', 'gone'], [$held->refresh()->decision, $double->refresh()->decision]);
        $this->assertSame([$this->item('VPN')], app(Register::class)->held($keep));
        $this->assertSame(0, $keep->requests()->where('kind', 'review')->count());
    }

    public function test_two_cards_or_two_accounts_are_refused_and_only_the_admin_merges(): void
    {
        $a = $this->worker(['card_number' => '1']);
        $b = $this->worker(['card_number' => '2']);
        $admin = $this->person('admin');

        $this->actingAs($admin)->post("/register/$a->id/merge", ['other' => $b->id])->assertSessionHasErrors('merge');
        $this->actingAs($admin)->post("/register/{$admin->person->id}/merge", ['other' => $this->person('it')->person->id])->assertSessionHasErrors('merge');
        $this->actingAs($this->person('it'))->post("/register/$a->id/merge", ['other' => $b->id])->assertForbidden();
        $this->assertNotNull(Person::find($b->id));
    }
}
