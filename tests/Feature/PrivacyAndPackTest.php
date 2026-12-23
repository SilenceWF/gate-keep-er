<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use App\Packs\PackException;
use App\Packs\PackLoader;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PrivacyAndPackTest extends TestCase
{
    public function test_installing_again_adds_nothing_and_keeps_admin_changes(): void
    {
        $this->installDemo();
        $before = CatalogItem::count();
        CatalogItem::where('name', 'VPN')->update(['is_active' => false]);
        $this->installDemo();

        $this->assertSame($before, CatalogItem::count());
        $this->assertFalse(CatalogItem::where('name', 'VPN')->first()->is_active);
    }

    public function test_the_skeleton_pack_is_valid_and_a_bad_door_group_is_refused(): void
    {
        app(PackLoader::class)->read(base_path('packs/_skeleton'));

        $dir = storage_path('framework/testing/bad-pack');
        File::deleteDirectory($dir);
        File::copyDirectory(base_path('packs/demo'), $dir);
        File::put($dir.'/doors.yaml', "sites:\n  - { name: A, doors: [Front] }\ngroups:\n  - { name: G, doors: [Back] }\n");
        try {
            app(PackLoader::class)->read($dir);
            $this->fail('expected the pack to be refused');
        } catch (PackException $e) {
            $this->assertStringContainsString('doors.yaml', implode(' ', $e->errors));
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
