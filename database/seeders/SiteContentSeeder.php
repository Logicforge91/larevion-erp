<?php

namespace Database\Seeders;

use App\Models\SiteContent;
use App\Services\SiteContentService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Copy every config/site-content.php default into site_contents so
     * public copy is database-backed (and editable) from first install.
     * Safe to re-run: existing edited values are preserved.
     */
    public function run(): void
    {
        $sortOrder = 0;

        foreach (app(SiteContentService::class)->defaults() as $key => $value) {
            SiteContent::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'is_active' => true, 'sort_order' => $sortOrder],
            );
            $sortOrder++;
        }
    }
}
