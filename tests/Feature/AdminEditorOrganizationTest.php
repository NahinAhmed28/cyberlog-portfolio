<?php

namespace Tests\Feature;

use App\Models\ContentAudit;
use App\Models\ContentEntry;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminEditorOrganizationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_calculators_have_separate_content_and_settings_editors(): void
    {
        $calculators = [
            'soc' => ['soc_calculator', '/services/soc', ['Endpoints / devices', 'Log volume (GB / day)', 'Coverage options', 'Pricing calculation', 'Quote button'], 'base_cost', 'BASE = 2345'],
            'vapt' => ['vapt_calculator', '/services/vapt', ['Web applications', 'APIs', 'Mobile applications', 'Network assets / IPs', 'Testing approach (Black, Grey, White box)', 'Pricing & estimated analyst days', 'Quote button'], 'day_rate', 'DAY_RATE_BDT = 2345'],
        ];
        foreach ($calculators as $slug => [$module, $url, $panels, $priceField, $rendered]) {
            $response = $this->get('/admin/pages/'.$slug)->assertOk()
                ->assertSeeInOrder(['Calculator content', 'Calculator settings'])
                ->assertDontSee('Earlier layouts');
            $block = $response->viewData('blocks')->firstWhere('anchor', 'calculator');
            $parts = $response->viewData('blockSections')[$block->id]->where('key', $module);
            $this->assertSame(['calculator-content', 'calculator-settings'], $parts->pluck('editor_part')->all(), $slug);
            $this->assertSame(['paragraph', 'heading', 'label', 'paragraph_2'], $parts->first()->editor_field_keys, $slug);
            $this->assertContains($priceField, $parts->last()->editor_field_keys, $slug);
            $this->assertNotContains('heading', $parts->last()->editor_field_keys, $slug);

            $entry = ContentEntry::forModule($module)->newQuery()->firstOrFail();
            $scope = ['page' => $slug, 'section_anchor' => 'calculator'];
            $settings = $this->get(route('admin.content.edit', [$module, $entry->id] + $scope + ['section_part' => 'calculator-settings']))->assertOk();
            $this->assertSame('Calculator settings', $settings->viewData('definition')['title']);
            $fields = $settings->viewData('definition')['fields'];
            $this->assertSame($panels, array_values(array_unique(array_column($fields, 'editor_group'))), $slug);
            $this->assertArrayNotHasKey('heading', $fields);
            $content = $this->get(route('admin.content.edit', [$module, $entry->id] + $scope + ['section_part' => 'calculator-content']))->assertOk();
            $this->assertSame(['paragraph', 'heading', 'label', 'paragraph_2'], array_keys($content->viewData('definition')['fields']));

            // Saving one part never changes the other.
            $before = $entry->data;
            $this->put(route('admin.content.update', [$module, $entry->id]), $scope + ['section_part' => 'calculator-settings', 'version' => $entry->editVersion(), 'sort_order' => $entry->sort_order, 'is_visible' => 1, 'data' => [$priceField => 2345, 'heading' => 'Ignored']])
                ->assertSessionHasNoErrors()->assertRedirect();
            $entry->refresh();
            $this->assertSame($before['heading'], $entry->data['heading']);
            $this->assertEquals(2345, $entry->data[$priceField]);
            $this->put(route('admin.content.update', [$module, $entry->id]), $scope + ['section_part' => 'calculator-content', 'version' => $entry->editVersion(), 'sort_order' => $entry->sort_order, 'is_visible' => 1, 'data' => ['heading' => 'Work out your', $priceField => 1]])
                ->assertSessionHasNoErrors();
            $entry->refresh();
            $this->assertSame('Work out your', $entry->data['heading']);
            $this->assertEquals(2345, $entry->data[$priceField]);
            $this->get($url)->assertOk()->assertSee('Work out your')->assertSee($rendered, false);
        }
    }

    public function test_service_pages_list_only_their_own_content_and_shared_content_lives_on_home(): void
    {
        foreach (Page::where('kind', 'page')->where('slug', '!=', 'home')->get() as $page) {
            $response = $this->get(route('admin.pages.show', $page))->assertOk()
                ->assertDontSee('Earlier layouts')->assertDontSee('Shared website content')->assertDontSee('Page settings');
            $this->assertEmpty($response->viewData('otherSections')->where('editor_category', '!=', 'SEO settings')->all(), $page->slug);
        }
        $this->get('/admin/pages/soc')->assertDontSee('Legacy Pages SOC')->assertDontSee('SOC Sensor')
            ->assertSeeInOrder(['SEO settings', 'Default browser tab title']);
        $home = $this->get('/admin/pages/home')->assertOk()->assertSee('Shared website content');
        $this->assertContains('nav', $home->viewData('otherSections')->where('editor_category', 'Shared website content')->pluck('key')->all());
    }

    public function test_offensive_and_defensive_services_are_edited_added_and_reordered_in_their_own_section(): void
    {
        foreach (['offensive-security' => ['page_offensive_security_services_items', '/services/offensive-security-services'], 'defensive-security' => ['page_defensive_security_services_items', '/services/defensive-security-services']] as $slug => [$module, $url]) {
            $items = ContentEntry::forModule($module)->newQuery()->orderBy('sort_order')->get();
            $this->assertNotEmpty($items);
            foreach ($items as $item) {
                foreach (['title', 'kicker', 'icon', 'desc'] as $field) {
                    $this->assertNotSame('', $item->data[$field] ?? '', $slug.' item '.$item->id.' has no '.$field);
                }
                $this->assertNotEmpty($item->data['tags']);
            }
            $page = Page::where('slug', $slug)->firstOrFail();
            $this->assertFalse($page->sections()->where('key', 'services')->exists(), $slug.' no longer depends on the service catalogue.');
            $response = $this->get('/admin/pages/'.$slug)->assertOk()->assertSee('Edit title');
            $block = $response->viewData('blocks')->firstWhere('anchor', 'security-services');
            $this->assertSame('Security Services', $block->title);
            $section = $response->viewData('blockSections')[$block->id]->firstWhere('key', $module);
            $this->assertNotNull($section);
            foreach (['title', 'kicker', 'icon', 'desc', 'tags', 'lead', 'points', 'image'] as $field) {
                $this->assertContains($field, $section->editor_field_keys, $slug);
            }
            $form = $this->get(route('admin.content.edit', [$module, $items[0]->id, 'page' => $slug, 'section_anchor' => 'security-services']))->assertOk();
            $form->assertSee('name="data[route]"', false)->assertSee('type="hidden" name="data[route]"', false);

            // Edit the description and icon of an existing service.
            $data = $items[0]->data;
            $data['desc'] = 'A fully editable description.';
            $data['icon'] = 'fa-bug';
            $data['image'] = '';
            $this->put(route('admin.content.update', [$module, $items[0]->id]), ['page' => $slug, 'section_anchor' => 'security-services', 'version' => $items[0]->editVersion(), 'sort_order' => $items[0]->sort_order, 'is_visible' => 1, 'data' => $data])->assertSessionHasNoErrors();
            $this->get($url)->assertOk()->assertSee('A fully editable description.')->assertSee('fas fa-bug', false);

            // Add a brand-new service that is not in the catalogue.
            $this->post(route('admin.content.store', $module), ['page' => $slug, 'section_anchor' => 'security-services', 'sort_order' => 1, 'is_visible' => 1, 'data' => ['title' => 'Cloud Posture Review', 'kicker' => 'New', 'desc' => 'Brand new service.', 'icon' => 'fa-cloud', 'tags' => ['Cloud'], 'lead' => 'Lead', 'points' => ['Point one']]])
                ->assertSessionHasNoErrors();
            $this->get($url)->assertOk()->assertSeeInOrder(['Cloud Posture Review', $items[0]->data['title']]);

            // Reorder: the new service moves to the end.
            $ids = ContentEntry::forModule($module)->newQuery()->orderBy('sort_order')->pluck('id')->all();
            $this->postJson(route('admin.content.reorder', $module), ['ids' => [...array_slice($ids, 1), $ids[0]]])->assertOk();
            $this->get($url)->assertOk()->assertSeeInOrder([$items[0]->data['title'], 'Cloud Posture Review']);
        }
    }

    public function test_quick_title_edit_changes_only_the_title(): void
    {
        $entry = ContentEntry::forModule('page_offensive_security_services_items')->newQuery()->orderBy('sort_order')->firstOrFail();
        $before = $entry->data;
        $this->from('/admin/pages/offensive-security')
            ->put(route('admin.content.title', ['page_offensive_security_services_items', $entry->id]), ['title' => 'Adversary Simulation', 'version' => $entry->editVersion()])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/pages/offensive-security')->assertSessionHas('status');
        $entry->refresh();
        $this->assertEquals(['title' => 'Adversary Simulation'] + $before, $entry->data);
        $this->assertTrue(ContentAudit::where('module', 'page_offensive_security_services_items')->where('entry_id', $entry->id)->where('action', 'updated')->exists());
        $this->get('/services/offensive-security-services')->assertSee('Adversary')->assertSee('Simulation');

        // A stale form is rejected rather than overwriting a newer edit.
        $this->put(route('admin.content.title', ['page_offensive_security_services_items', $entry->id]), ['title' => 'Stale', 'version' => 'old'])->assertStatus(409);
        $this->put(route('admin.content.title', ['page_offensive_security_services_items', $entry->id]), ['title' => '', 'version' => $entry->editVersion()])->assertSessionHasErrors('title');
        $this->assertSame('Adversary Simulation', $entry->fresh()->data['title']);
        // Modules without a plain-text name have no quick title edit.
        $single = ContentEntry::forModule('soc_calculator')->newQuery()->firstOrFail();
        $this->put(route('admin.content.title', ['soc_calculator', $single->id]), ['title' => 'x', 'version' => $single->editVersion()])->assertNotFound();
    }

    public function test_migration_copies_catalogue_text_into_existing_service_items(): void
    {
        $entry = ContentEntry::forModule('page_defensive_security_services_items')->newQuery()->orderBy('sort_order')->firstOrFail();
        $expected = $entry->data;
        $old = collect($expected)->only(['route', 'image', 'imageAlt', 'lead', 'points'])->all();
        DB::table('page_contents')->where('id', $entry->id)->update(['data' => json_encode($old)]);
        $orphan = $entry->replicate();
        $orphan->seed_key = 'orphan';
        $orphan->data = ['route' => 'retired-service'] + $old;
        $orphan->save();
        $page = Page::where('slug', 'defensive-security')->firstOrFail();
        $page->sections()->attach(DB::table('page_sections')->where('key', 'services')->value('id'), ['sort_order' => 99]);

        (require database_path('migrations/2026_12_16_000000_make_service_group_items_self_contained.php'))->up();

        $this->assertEquals(collect($expected)->only(['kicker', 'title', 'icon', 'desc', 'tags'])->all(), collect($entry->fresh()->data)->only(['kicker', 'title', 'icon', 'desc', 'tags'])->all());
        $this->assertFalse($orphan->fresh()->is_visible, 'An item whose catalogue entry is gone stays hidden, as before.');
        $this->assertFalse($page->sections()->where('key', 'services')->exists());
    }
}
