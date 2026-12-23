<?php

namespace Tests\Feature;

use App\Services\HubLink;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Only an address, a title, a date and a link leave this app. */
class HubLinkTest extends TestCase
{
    private const SECRET = 'hub_abcdefghijklmnopqrstuvwxyz0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://gate.example.test']);
        $this->installDemo();
        Http::preventStrayRequests();
        Http::fake(['hub.example.test/*' => Http::response(['ok' => true, 'matched' => 2, 'unknown' => 0])]);
    }

    public function test_it_lists_what_waits_for_whom_and_signs_the_call(): void
    {
        $this->actingAs($this->person('operator'))->post('/requests', ['person' => $this->person('operator')->person->id, 'access' => [$this->item('VPN')]]);
        app(HubLink::class)->save(true, 'https://hub.example.test/', 'access', self::SECRET);
        $result = app(HubLink::class)->sync();

        $this->assertTrue($result['ok']);
        Http::assertSent(function (Request $r) {
            $alerts = collect($r['alerts']);
            $this->assertSame('sha256='.hash_hmac('sha256', $r->header('X-Hub-Timestamp')[0]."\n".$r->body(), self::SECRET), $r->header('X-Hub-Signature')[0]);
            $this->assertSame('replace', $r['mode']);
            $this->assertNotNull($alerts->first(fn ($a) => $a['email'] === 'admin@helios-foods.example' && $a['reference'] === 'approve'));
            $mine = $alerts->first(fn ($a) => $a['email'] === 'operator@helios-foods.example');
            $this->assertStringStartsWith('https://gate.example.test/requests/', $mine['url']);
            $this->assertStringNotContainsString('VPN', $r->body());

            return true;
        });
    }

    public function test_the_settings_form_saves_before_testing(): void
    {
        $this->actingAs($this->person('admin'))->put('/admin/settings/hub', ['url' => 'https://hub.example.test', 'app' => 'access', 'secret' => self::SECRET, 'enabled' => 1, 'then' => 'test'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(app(HubLink::class)->enabled());
        Http::assertSentCount(1);
    }
}
