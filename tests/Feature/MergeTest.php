<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Services\Audit;
use App\Services\Register;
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
