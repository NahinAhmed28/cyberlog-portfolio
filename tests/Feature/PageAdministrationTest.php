<?php

namespace Tests\Feature;

use App\Content\FrontendContentOrder;
use App\Models\ContentEntry;
use App\Models\MediaAsset;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Pages\CareerPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        $this->actingAs($admin);
    }

    public function test_all_pages_footer_and_navigation_are_accessible_and_shared_content_is_not_duplicated(): void
    {
        $this->withoutExceptionHandling();
        foreach (Page::all() as $page) {
            $this->get(route('admin.pages.show', $page))->assertOk();
        }
        $this->get('/admin/navigation')->assertOk()->assertSee('Services');
        $this->get('/admin/navigation/create')->assertOk();
        $shared = PageSection::where('key', 'shared_clients_clients')->firstOrFail();
        $this->assertTrue($shared->pages->contains('slug', 'home'));
        $this->assertTrue($shared->pages->contains('slug', 'clients'));
        $this->assertSame(1, PageSection::where('key', 'shared_clients_clients')->count());
        $this->withExceptionHandling()->get('/admin/pages/unknown')->assertNotFound();
    }

    public function test_career_page_handles_a_missing_video_field_in_cached_configuration(): void
    {
        $definition = config('content_modules.page_career');
        unset($definition['fields']['hero_video']);
        config(['content_modules.page_career' => $definition]);

        $this->get('/career')->assertOk()->assertDontSee('<video controls', false);
    }

    public function test_career_video_upgrade_backfills_old_defaults_and_preserves_custom_videos(): void
    {
        $entry = ContentEntry::forModule('page_career')->newQuery()->firstOrFail();
        $migration = require database_path('migrations/2026_10_19_000001_use_bundled_career_video.php');

        foreach ([null, '', 'https://drive.google.com/file/d/1O482j1mSCDpoTKVkEdNu1A61ZFO-U9Eh/view', 'storage/media/custom.mp4'] as $oldVideo) {
            $data = $entry->fresh()->data;
            unset($data['hero_video']);
            if ($oldVideo !== null) {
                $data['hero_video'] = $oldVideo;
            }
            $entry->data = $data;
            $entry->save();
            $migration->up();
            $this->assertSame($oldVideo === 'storage/media/custom.mp4' ? $oldVideo : 'assets/video/career.mp4', $entry->fresh()->data['hero_video']);
        }

        MediaAsset::where('path', 'assets/video/career.mp4')->delete();
        $this->seed(CareerPageSeeder::class);
        $this->assertDatabaseHas('media_assets', ['path' => 'assets/video/career.mp4']);
        $this->assertSame('storage/media/custom.mp4', $entry->fresh()->data['hero_video']);
    }

    public function test_career_video_is_playable_and_can_be_replaced_from_page_media(): void
    {
        $this->assertFileExists(public_path('assets/video/career.mp4'));
        $this->assertDatabaseHas('media_assets', [
            'path' => 'assets/video/career.mp4',
            'mime_type' => 'video/mp4',
            'size' => filesize(public_path('assets/video/career.mp4')),
            'is_uploaded' => false,
        ]);
        // The video is the hero background: it covers the section behind the text and loops silently.
        $this->get('/career')->assertOk()
            ->assertSee('assets/video/career.mp4')
            ->assertSeeInOrder(['cl-hero--video-bg', 'cl-hero-film', '<video autoplay muted loop playsinline', 'cl-hero-film-shade', 'cl-hero-copy-over', '<h1', 'data-hero-sound'], false)
            ->assertDontSee('<video controls', false)
            ->assertSee('preload="auto"', false);
        $this->get('/admin/pages/career')->assertOk()->assertSee('hero_video');
        $entry = ContentEntry::forModule('page_career')->newQuery()->firstOrFail();
        $page = Page::where('slug', 'career')->firstOrFail();
        $this->put(route('admin.pages.media', [$page, $entry]), [
            'field_path' => 'hero_video',
            'media_value' => 'storage/media/career.webm',
            'version' => $entry->editVersion(),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/career')->assertOk()->assertSee('<video autoplay muted loop', false)
            ->assertSee('storage/media/career.webm')
            ->assertDontSee('assets/video/career.mp4');
    }

    public function test_page_sections_and_edit_fields_follow_frontend_order(): void
    {
        $this->get('/admin/pages/home')->assertOk()->assertSeeInOrder([
            'id="section-home_hero"',
            'id="section-shared_clients"',
            'id="section-clients_deck"',
            'id="section-home_tech_diagram"',
            'id="section-home_solutions"',
            'id="section-home_our_story"',
        ], false);
        $entry = ContentEntry::forModule('page_career')->newQuery()->firstOrFail();
        $this->get(route('admin.content.edit', ['page_career', $entry->id, 'page' => 'career']))
            ->assertOk()->assertSeeInOrder([
                'name="data[hero_video]"',
                'name="data[eyebrow]"',
                'name="data[heading]"',
                'name="data[subheading]"',
                'name="data[hero_icon]"',
                'name="data[paragraph]"',
                'name="data[heading_2]"',
            ], false);
        $order = app(FrontendContentOrder::class);
        foreach (config('content_modules') as $module => $definition) {
            $expected = array_keys($definition['fields']);
            $actual = array_keys($order->fields($module, $definition));
            sort($expected);
            sort($actual);
            $this->assertSame($expected, $actual, 'All editable fields remain available for '.$module);
        }
    }

    public function test_admin_can_add_edit_hide_reorder_and_delete_a_dropdown_and_submenu(): void
    {
        $this->withoutExceptionHandling();
        $root = ['label' => 'Resources', 'url' => '#', 'type' => 'dropdown', 'parent_id' => null, 'sort_order' => 15, 'is_visible' => 1, 'new_tab' => 0];
        $this->post('/admin/navigation', $root)->assertSessionHasNoErrors()->assertRedirect('/admin/navigation');
        $menu = NavigationItem::where('label', 'Resources')->firstOrFail();
        $child = ['label' => 'Security guides', 'url' => '/about', 'type' => 'link', 'parent_id' => $menu->id, 'sort_order' => 10, 'is_visible' => 1, 'new_tab' => 1];
        $this->post('/admin/navigation', $child)->assertSessionHasNoErrors()->assertRedirect();
        $link = NavigationItem::where('label', 'Security guides')->firstOrFail();
        $this->get('/')->assertSee('Resources')->assertSee('Security guides');
        $this->get(route('admin.navigation.edit', $link))->assertOk();
        $child['label'] = 'Research library';
        $child['sort_order'] = 5;
        $this->put(route('admin.navigation.update', $link), $child)->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/')->assertSee('Research library')->assertDontSee('Security guides');
        $root['is_visible'] = 0;
        $this->put(route('admin.navigation.update', $menu), $root)->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/')->assertDontSee('Research library');
        $this->delete(route('admin.navigation.destroy', $menu))->assertRedirect();
        $this->assertSoftDeleted('navigation_items', ['id' => $menu->id]);
        $this->assertSoftDeleted('navigation_items', ['id' => $link->id]);
    }

    public function test_menu_links_reject_unsafe_urls_and_parent_cycles_and_seeders_preserve_edits(): void
    {
        $menu = NavigationItem::where('seed_key', 'services')->firstOrFail();
        $data = ['label' => 'Our services', 'url' => '#', 'type' => 'dropdown', 'parent_id' => $menu->id, 'sort_order' => 10, 'is_visible' => 1, 'new_tab' => 0];
        $this->put(route('admin.navigation.update', $menu), $data)->assertSessionHasErrors('parent_id');
        $data['parent_id'] = null;
        $data['url'] = 'javascript:alert(1)';
        $this->put(route('admin.navigation.update', $menu), $data)->assertSessionHasErrors('url');
        $data['url'] = '#';
        $this->put(route('admin.navigation.update', $menu), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame('Our services', $menu->fresh()->label);
    }

    public function test_page_copy_can_be_deleted_and_restored_without_default_seeding_resurrecting_it(): void
    {
        $entry = ContentEntry::forModule('home_hero')->newQuery()->firstOrFail();
        $this->delete(route('admin.content.destroy', ['home_hero', $entry->id]))->assertRedirect();
        $this->get('/')->assertOk()->assertDontSee('Join our');
        $this->get('/admin/pages/home')->assertOk()->assertSee('In trash');
        $this->seed(DatabaseSeeder::class);
        $this->assertTrue($entry->fresh()->trashed());
        $this->post(route('admin.content.restore', ['home_hero', $entry->id]))->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Join our');
    }
}
