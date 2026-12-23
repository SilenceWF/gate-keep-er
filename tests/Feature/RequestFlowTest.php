<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\AuditLog;
use App\Models\Grant;
use App\Notifications\RequestNotice;
use App\Services\Register;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RequestFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
    }

    private function ask(string $who, $person, array $access, array $more = []): ?AccessRequest
    {
        $this->actingAs($this->person($who))->post('/requests', ['person' => $person->id, 'access' => $access, 'reason' => 'Needed.'] + $more);

        return AccessRequest::latest('id')->first();
    }

    public function test_the_register_changes_only_after_approval_and_it_confirms(): void
    {
        Notification::fake();
        $operator = $this->person('operator')->person;
        $r = $this->ask('operator', $operator, [$this->item('VPN')]);

        $this->assertSame('pending', $r->status);
        $this->assertSame(0, Grant::count());
        Notification::assertSentTo($this->person('admin'), RequestNotice::class);

        $this->actingAs($this->person('it'))->post("/requests/$r->id/done")->assertStatus(409);
        $this->actingAs($this->person('it'))->post("/requests/$r->id/decide", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->person('admin'))->post("/requests/$r->id/decide", ['decision' => 'approve'])->assertRedirect();
        $this->assertSame(0, Grant::count());

        $this->actingAs($this->person('it'))->post("/requests/$r->id/done", ['note' => 'Set up.'])->assertRedirect();
        $this->assertSame('done', $r->refresh()->status);
        $this->assertSame([$this->item('VPN')], app(Register::class)->held($operator));
        $this->assertDatabaseHas('audit_logs', ['action' => 'access.changed', 'subject_type' => 'person', 'subject_id' => $operator->id]);
    }

    public function test_it_can_be_asked_first_and_a_denial_needs_a_note(): void
    {
        $r = $this->ask('operator', $this->person('operator')->person, [$this->item('VPN')]);
        $this->actingAs($this->person('it'))->post("/requests/$r->id/opinion", ['opinion' => 'No need.'])->assertRedirect();
        $this->actingAs($this->person('admin'))->post("/requests/$r->id/ask-it")->assertRedirect();
        $this->assertNotNull($r->refresh()->it_asked_at);

        $this->actingAs($this->person('admin'))->post("/requests/$r->id/decide", ['decision' => 'deny'])->assertSessionHasErrors('note');
        $this->actingAs($this->person('admin'))->post("/requests/$r->id/decide", ['decision' => 'deny', 'note' => 'Not needed.']);
        $this->assertSame('denied', $r->refresh()->status);
    }

    public function test_the_admins_own_request_is_approved_at_once(): void
    {
        $r = $this->ask('admin', $this->person('admin')->person, [$this->item('VPN')]);

        $this->assertSame('approved', $r->status);
        $this->assertSame(0, Grant::count());
    }

    public function test_a_manager_asks_only_for_those_without_an_account(): void
    {
        $worker = $this->worker();
        $r = $this->ask('production', $worker, [$this->group('Production')]);
        $this->assertSame($worker->id, $r->person_id);

        // They have their own account: they ask for themselves.
        $this->actingAs($this->person('production'))->post('/requests', ['person' => $this->person('operator')->person->id, 'access' => [$this->item('VPN')]])->assertForbidden();
        // Not their team.
        $this->actingAs($this->person('logistics'))->post('/requests', ['person' => $worker->id, 'access' => [$this->item('VPN')]])->assertForbidden();
        $this->actingAs($this->person('auditor'))->post('/requests', ['person' => $worker->id, 'access' => [$this->item('VPN')]])->assertForbidden();
    }

    public function test_only_the_admin_sets_cards_and_the_audit_never_holds_the_number(): void
    {
        $worker = $this->worker();
        $this->actingAs($this->person('production'))->post('/requests', ['person' => $worker->id, 'access' => [], 'card_number' => '1234567'])
            ->assertSessionHasErrors('access');

        $this->actingAs($this->person('admin'))->post('/requests', ['person' => $worker->id, 'record' => 1, 'card_number' => '1234567', 'reason' => 'Issued in May.']);
        $this->assertSame('1234567', $worker->refresh()->card_number);
        $this->assertStringNotContainsString('1234567', AuditLog::all()->pluck('metadata')->toJson());
    }

    public function test_doors_are_the_union_of_single_doors_groups_and_sites(): void
    {
        $worker = $this->worker();
        $this->actingAs($this->person('admin'))->post('/requests', ['person' => $worker->id, 'record' => 1, 'reason' => 'x',
            'access' => [$this->door('Server room'), $this->group('Offices'), $this->site('Distribution centre')]]);

        $doors = app(Register::class)->doors($worker->activeGrants()->get())->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['Server room', 'Main entrance', 'Office wing', 'Gate', 'Warehouse'], $doors);
    }
}
