<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Support\PersonHistory;
use Tests\TestCase;

/** "Every change" on a person's page is for people: sentences in their language, not codes and JSON. */
class PersonHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
    }

    public function test_every_change_is_said_in_words(): void
    {
        $admin = $this->person('admin');
        $worker = $this->worker(['name' => 'Eleni Demo']);
        $this->actingAs($admin);
        $this->post('/requests', ['person' => $worker->id, 'record' => 1, 'reason' => 'x', 'access' => [$this->item('VPN'), $this->door('Server room')], 'card_number' => '4242']);
        $this->post('/requests', ['person' => $worker->id, 'record' => 1, 'reason' => 'x', 'access' => [$this->item('VPN')], 'card_number' => '4242']);
        $this->post("/register/$worker->id/leave", ['left_on' => '2026-12-31'])->assertSessionHasNoErrors();
        $this->post(route('register.restore', $worker))->assertRedirect();
        $this->get(route('register.pdf', $worker))->assertOk();

        $page = $this->withSession(['locale' => 'en'])->get("/register/$worker->id")->assertOk()
            ->assertSee('Register corrected, with entry')->assertSee('GK-0001')
            ->assertSeeInOrder(['Removed:', 'Server room'])->assertSeeInOrder(['Given:', 'VPN'])
            ->assertSee('Recorded as leaving on 31/12/2026')->assertSee('Back in the register')->assertSee('PDF of the access downloaded')
            ->assertDontSee('access.changed')->assertDontSee('ui.history')->assertDontSee('+item:')->getContent();
        $this->assertStringNotContainsString('{&quot;', $page);

        $admin->forceFill(['locale' => 'el'])->save();
        $this->withSession(['locale' => 'el'])->get("/register/$worker->id")->assertSee('Διορθώθηκε το μητρώο')->assertDontSee('Register corrected');
    }

    public function test_every_action_about_a_person_has_a_sentence_in_both_languages(): void
    {
        $entries = [
            ['person.created', ['kind' => 'employee']], ['person.updated', ['fields' => ['department_id', 'card_number', 'email', 'job_title']]],
            ['person.left', ['left_on' => '2026-12-31']], ['person.returned', null], ['person.printed', null],
            ['person.merged', ['filled' => []]], ['person.merged', ['filled' => ['user_id', 'started_on']]],
            ['review.person_reviewed', ['review' => 1, 'kept' => 3, 'removed' => 1]],
            ...array_map(fn ($kind) => ['access.changed', ['request' => 7, 'kind' => $kind, 'changes' => ['+card', '-door:4 Warehouse']]], ['access', 'leaver', 'review', 'record']),
        ];
        foreach (['en', 'el'] as $locale) {
            app()->setLocale($locale);
            foreach ($entries as [$action, $metadata]) {
                $said = PersonHistory::describe(new AuditLog(['action' => $action, 'metadata' => $metadata]));
                $this->assertDoesNotMatchRegularExpression('/[a-z]+[._][a-z]+|:[a-z]+/', $said['text'], "$locale $action");
                if ($action === 'access.changed') {
                    $this->assertSame([[__('ui.person.card')], ['Warehouse'], 7], [$said['given'], $said['removed'], $said['request']]);
                }
            }
        }
        $this->assertSame('person.teleported', PersonHistory::describe(new AuditLog(['action' => 'person.teleported']))['text']);
    }

    public function test_the_audit_log_itself_still_shows_what_was_written(): void
    {
        $worker = $this->worker();
        $this->actingAs($this->person('admin'))->post('/requests', ['person' => $worker->id, 'record' => 1, 'reason' => 'x', 'access' => [$this->item('VPN')]]);
        $this->get('/admin/audit')->assertOk()->assertSee('access.changed');
    }
}
