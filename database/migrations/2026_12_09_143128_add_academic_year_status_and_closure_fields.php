<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('academic_years')->whereNull('status')->update(['status' => 'open']);
        DB::table('academic_years')
            ->where('is_current', true)
            ->where('status', 'open')
            ->update(['status' => 'active']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}
};
