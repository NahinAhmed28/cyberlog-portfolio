<?php

use App\Content\ServiceGroupItems;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Offensive and Defensive Security items now store their own title, kicker, icon, description and
     * tags, copied from the service catalogue entry they referenced, so the page editor can change them.
     * The pages no longer render the catalogue, so their editors stop listing it.
     */
    public function up(): void
    {
        ServiceGroupItems::backfill();
        $catalogue = DB::table('page_sections')->where('key', 'services')->value('id');
        $pages = DB::table('pages')->whereIn('slug', ['offensive-security', 'defensive-security'])->pluck('id');
        if ($catalogue && $pages->isNotEmpty()) {
            DB::table('page_page_section')->where('page_section_id', $catalogue)->whereIn('page_id', $pages)->delete();
        }
    }

    public function down(): void
    {
        // The copied values are ordinary item content; the catalogue link is restored by PageSeeder if configured.
    }
};
