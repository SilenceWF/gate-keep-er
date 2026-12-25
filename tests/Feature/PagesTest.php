<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\Door;
use App\Models\DoorGroup;
use App\Models\Review;
use App\Models\Site;
use App\Models\User;
use Tests\TestCase;

/** Every page renders, in both languages, and each role sees only what it should. */
class PagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
        config(['portal.local_auth' => true]);
    }

    private function fill(): array
    {
        $worker = $this->worker(['card_number' => '555']);
        $this->actingAs($this->person('admin'))->post('/requests', ['person' => $worker->id, 'record' => 1, 'reason' => 'x', 'access' => [$this->item('VPN'), $this->site('Headquarters'), $this->group('Offices')]]);
        $this->actingAs($this->person('operator'))->post('/requests', ['person' => $this->person('operator')->person->id, 'access' => [$this->item('VPN')]]);
        $this->actingAs($this->person('admin'))->post('/reviews');

        return [$worker, AccessRequest::latest('id')->first(), Review::first()];
    }

    public function test_pages_render(): void
    {
        [$worker, $request, $review] = $this->fill();
        $common = ['/', '/register', "/register/$worker->id", '/requests', "/requests/$request->id", '/profile', '/notifications', '/privacy'];
        $admin = [...$common, "/register/$worker->id/edit", '/register/new', '/register/checks', "/requests/new?person=$worker->id", "/requests/new?person=$worker->id&record=1",
            '/reviews', "/reviews/$review->id/$worker->id", '/admin/users', '/admin/users/create', '/admin/departments', '/admin/lists', '/admin/doors', '/admin/import', '/admin/audit', '/admin/settings', '/admin/entra'];
        foreach (['el', 'en'] as $locale) {
            $user = $this->person('admin');
            $user->update(['locale' => $locale]);
            foreach ($admin as $url) {
                $this->actingAs($user)->withSession(['locale' => $locale])->get($url)->assertOk()->assertDontSee('ui.')->assertDontSee('admin.hub.');
            }
        }
        foreach ([...$common, '/register/checks', '/reviews', '/admin/audit'] as $url) {
            $this->actingAs($this->person('auditor'))->get($url)->assertOk();
            $this->actingAs($this->person('it'))->get($url)->assertStatus(str_starts_with($url, '/reviews') || str_starts_with($url, '/admin') ? 403 : 200);
        }
        $this->actingAs($this->person('admin'))->get("/register/$worker->id/print.pdf")->assertOk();
        $this->actingAs($this->person('admin'))->get('/me/data')->assertOk();
    }

    /** The guest layout is dark, so text belongs on a card. Straight on the backdrop it cannot be read in the light theme. */
    public function test_the_privacy_page_is_readable(): void
    {
        $this->get('/privacy')->assertOk()->assertSeeInOrder(['<div class="card', '<h1', __('ui.privacy.title')], false);
    }

    public function test_people_see_their_own_and_managers_their_team(): void
    {
        [$worker, $request] = $this->fill();
        $operator = $this->person('operator');
        $this->actingAs($operator)->get('/')->assertOk();
        $this->actingAs($operator)->get("/register/{$operator->person->id}")->assertOk();
        $this->actingAs($operator)->get("/register/$worker->id")->assertForbidden();
        $this->actingAs($operator)->get("/register/$worker->id/print.pdf")->assertForbidden();
        $this->actingAs($operator)->get('/admin/audit')->assertForbidden();
        $this->actingAs($this->person('production'))->get("/register/$worker->id")->assertOk();
        $this->actingAs($this->person('production'))->get("/requests/new?person=$worker->id")->assertOk()->assertDontSee('card_number');
        $this->actingAs($this->person('logistics'))->get("/requests/$request->id")->assertForbidden();
    }

    public function test_door_groups_and_lists_are_edited_in_admin(): void
    {
        $this->actingAs($this->person('admin'));
        $this->post('/admin/doors/sites', ['name' => 'Depot'])->assertRedirect();
        $this->post('/admin/doors/doors', ['site_id' => Site::where('name', 'Depot')->value('id'), 'names' => "Yard\nOffice"]);
        $this->post('/admin/doors/groups', ['name' => 'Depot staff', 'doors' => [Door::where('name', 'Yard')->value('id')]]);
        $this->assertSame(1, DoorGroup::where('name', 'Depot staff')->first()->doors()->count());
        $this->post('/admin/lists', ['name_en' => 'Keys', 'name_el' => 'Κλειδιά']);
        $this->post('/admin/lists/entries', ['category' => 'keys', 'names' => "Van\nSafe"]);
        $this->assertDatabaseHas('catalog_items', ['category' => 'keys', 'name' => 'Safe']);
    }

    public function test_a_new_account_gets_a_place_in_the_register(): void
    {
        $user = User::create(['name' => 'Fresh Start', 'email' => 'fresh@helios-foods.example', 'role' => 'member', 'is_active' => true]);
        $this->assertSame('FRESH START', $user->person->name);
    }

    public function test_names_are_kept_in_capitals_without_accents_and_found_however_typed(): void
    {
        $person = $this->worker(['name' => 'Μαΐου  Δοκιμή άλφα']);
        $this->assertSame('ΜΑΪΟΥ ΔΟΚΙΜΗ ΑΛΦΑ', $person->name);

        $this->actingAs($this->person('admin'))->get('/register?q='.urlencode('δοκιμή'))->assertSee('ΜΑΪΟΥ ΔΟΚΙΜΗ ΑΛΦΑ');
    }
}
