<?php

namespace Tests;

use App\Models\CatalogItem;
use App\Models\Department;
use App\Models\Door;
use App\Models\DoorGroup;
use App\Models\Person;
use App\Models\Site;
use App\Models\User;
use App\Packs\PackLoader;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Install the public demo pack (fictional company) as test data. */
    protected function installDemo(): void
    {
        app(PackLoader::class)->install(base_path('packs/demo'));
        app(Settings::class)->flush();
    }

    protected function person(string $local): User
    {
        return User::where('email', str_contains($local, '@') ? $local : $local.'@helios-foods.example')->firstOrFail();
    }

    protected function department(string $key): Department
    {
        return Department::where('key', $key)->firstOrFail();
    }

    /** Someone with a card but no account, in Production. */
    protected function worker(array $data = []): Person
    {
        return Person::create($data + ['name' => 'Cardholder Only', 'kind' => 'employee', 'department_id' => $this->department('production')->id]);
    }

    protected function item(string $name): string
    {
        return 'item:'.CatalogItem::where('name', $name)->firstOrFail()->id;
    }

    protected function door(string $name): string
    {
        return 'door:'.Door::where('name', $name)->firstOrFail()->id;
    }

    protected function group(string $name): string
    {
        return 'group:'.DoorGroup::where('name', $name)->firstOrFail()->id;
    }

    protected function site(string $name): string
    {
        return 'site:'.Site::where('name', $name)->firstOrFail()->id;
    }

    protected function enableMail(): void
    {
        config(['mail.default' => 'smtp', 'mail.from.address' => 'gatekeeper@helios-foods.example']);
        app(Settings::class)->set('mail', ['sending_enabled' => true]);
        app(Settings::class)->flush();
    }
}
