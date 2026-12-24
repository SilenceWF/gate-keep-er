<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\Person;
use App\Models\Review;
use App\Services\Checks;
use App\Services\Privacy;
use App\Services\Reviews;
use Tests\TestCase;

class LeaverAndReviewTest extends TestCase
{
    private Person $worker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
        $this->worker = $this->worker(['card_number' => '999']);
        $this->actingAs($this->person('admin'))->post('/requests', ['person' => $this->worker->id, 'record' => 1, 'reason' => 'x', 'card_number' => '999',
            'access' => [$this->item('VPN'), $this->door('Server room')]]);
    }

    public function test_a_leaver_becomes_a_list_of_everything_to_remove(): void
    {
        $this->actingAs($this->person('admin'))->post("/register/{$this->worker->id}/leave", ['left_on' => today_local()->toDateString()]);

        $task = AccessRequest::where('kind', 'leaver')->firstOrFail();
        $this->assertSame('approved', $task->status);
        $this->assertSame(3, $task->lines->where('action', 'revoke')->count()); // VPN, door, card
        $this->assertArrayHasKey('leaver_access', app(Checks::class)->run());

        $this->actingAs($this->person('it'))->post("/requests/$task->id/done");
        $this->assertSame(0, $this->worker->activeGrants()->count());
        $this->assertNull($this->worker->refresh()->card_number);
        $this->assertSame(2, $this->worker->grants()->count(), 'what they held stays on record');
        $this->assertArrayNotHasKey('leaver_access', app(Checks::class)->run());

        $this->travel(6)->years();
        app(Privacy::class)->prune();
        $this->assertSame('Former person '.$this->worker->id, $this->worker->refresh()->name);
    }

    public function test_the_admin_clears_a_leavers_entries_with_a_correction(): void
    {
        $this->worker->update(['left_on' => today_local()]);
        $admin = $this->person('admin');

        $this->actingAs($admin)->get("/requests/new?person={$this->worker->id}&record=1")->assertOk();
        $this->actingAs($admin)->post('/requests', ['person' => $this->worker->id, 'record' => 1, 'reason' => 'Already removed.', 'card_number' => '']);

        $this->assertSame(0, $this->worker->activeGrants()->count());
        $this->assertNull($this->worker->refresh()->card_number);
        $this->assertArrayNotHasKey('leaver_access', app(Checks::class)->run());
    }

    public function test_what_is_not_confirmed_at_the_review_goes_to_it(): void
    {
        $reviews = app(Reviews::class);
        $this->assertTrue($reviews->isDue());
        $this->actingAs($this->person('admin'))->post('/reviews')->assertRedirect();
        $review = Review::firstOrFail();
        $keep = $review->items()->with('grant')->get()->firstWhere('grant.type', 'item');

        $this->actingAs($this->person('auditor'))->get("/reviews/$review->id/{$this->worker->id}")->assertOk();
        $this->actingAs($this->person('auditor'))->post("/reviews/$review->id/{$this->worker->id}")->assertForbidden();
        $this->actingAs($this->person('admin'))->post("/reviews/$review->id/{$this->worker->id}", ['keep' => [$keep->id]])->assertRedirect();

        $task = AccessRequest::where('kind', 'review')->firstOrFail();
        $this->assertSame(['revoke'], $task->lines->pluck('action')->all());
        $this->assertSame('door', $task->lines->first()->type);
        $this->assertNotNull($review->refresh()->closed_at);
        $this->assertFalse($reviews->isDue());
        $this->travel(7)->months();
        $this->assertTrue($reviews->isDue());
    }
}
