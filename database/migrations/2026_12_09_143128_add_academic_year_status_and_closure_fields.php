<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('academic_years', function (Blueprint $table): void {
            $table->string('status', 20)->default('open')->after('is_current');
            $table->timestamp('closed_at')->nullable()->after('status');
        });
        DB::table('academic_years')->whereNull('status')->update(['status' => 'open']);
        DB::table('academic_years')->where('is_current', true)->update(['status' => 'active']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_years', function (Blueprint $table): void {
            $table->dropColumn(['status', 'closed_at']);
        });
    }
};
