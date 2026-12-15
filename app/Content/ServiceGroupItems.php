<?php

namespace App\Content;

use Illuminate\Support\Facades\DB;

/**
 * The Offensive and Defensive Security pages list their own services. Their items used to borrow the
 * name, icon, description and tags from the shared service catalogue through a hidden route key, so
 * those values could not be edited from the page. Each item now stores its own copy.
 */
class ServiceGroupItems
{
    public const MODULES = ['page_offensive_security_services_items', 'page_defensive_security_services_items'];

    private const FIELDS = ['kicker', 'title', 'icon', 'desc', 'tags'];

    /** Fill each item's empty fields from the catalogue entry it references. Returns the number of items changed. */
    public static function backfill(): int
    {
        $sections = DB::table('page_sections')->whereIn('key', [...self::MODULES, 'services'])->pluck('id', 'key');
        if (! isset($sections['services'])) {
            return 0;
        }
        $catalogue = [];
        // Live entries win over ones in the trash.
        foreach (DB::table('page_contents')->where('page_section_id', $sections['services'])->orderByRaw('deleted_at is null')->orderBy('id')->get(['data']) as $row) {
            $data = json_decode($row->data, true) ?: [];
            if (! empty($data['route'])) {
                $catalogue[$data['route']] = $data;
            }
        }
        $changed = 0;
        foreach (self::MODULES as $module) {
            if (! isset($sections[$module])) {
                continue;
            }
            foreach (DB::table('page_contents')->where('page_section_id', $sections[$module])->get(['id', 'data']) as $row) {
                $data = json_decode($row->data, true) ?: [];
                $source = $catalogue[$data['route'] ?? ''] ?? null;
                if (! $source) {
                    // The page used to skip items whose catalogue entry was missing; keep an untitled one hidden.
                    if (! empty($data['route']) && ($data['title'] ?? '') === '') {
                        $changed += DB::table('page_contents')->where('id', $row->id)->where('is_visible', true)->update(['is_visible' => false, 'updated_at' => now()]);
                    }

                    continue;
                }
                $before = $data;
                foreach (self::FIELDS as $field) {
                    if (($data[$field] ?? '') === '' || ($data[$field] ?? null) === [] || ! array_key_exists($field, $data)) {
                        $data[$field] = $source[$field] ?? ($field === 'tags' ? [] : '');
                    }
                }
                if ($data !== $before) {
                    DB::table('page_contents')->where('id', $row->id)->update(['data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now()]);
                    $changed++;
                }
            }
        }
        if ($changed) {
            app(ContentRepository::class)->invalidate();
        }

        return $changed;
    }
}
