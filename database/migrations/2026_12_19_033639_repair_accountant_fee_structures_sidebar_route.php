<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('workspace_menu_items') || ! Schema::hasColumn('workspace_menu_items', 'item_key')) {
            return;
        }

        DB::table('workspace_menu_items')
            ->where('item_key', 'accountant.fee-structures')
            ->update(['params' => json_encode(['screen' => 'structure'], JSON_THROW_ON_ERROR)]);

        DB::table('workspace_menu_items')
            ->where('item_key', 'accountant.discounts')
            ->update([
                'label' => 'Scholarships & Discounts',
                'params' => json_encode(['screen' => 'scholarships'], JSON_THROW_ON_ERROR),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('workspace_menu_items') || ! Schema::hasColumn('workspace_menu_items', 'item_key')) {
            return;
        }

        DB::table('workspace_menu_items')
            ->where('item_key', 'accountant.fee-structures')
            ->update(['params' => json_encode(['screen' => 'structures'], JSON_THROW_ON_ERROR)]);

        DB::table('workspace_menu_items')
            ->where('item_key', 'accountant.discounts')
            ->update([
                'label' => 'Fee Discounts',
                'params' => json_encode(['screen' => 'discounts'], JSON_THROW_ON_ERROR),
            ]);
    }
};
