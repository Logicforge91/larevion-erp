<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (DB::table('subscription_plans')->pluck('id') as $planId) {
            DB::table('plan_features')->updateOrInsert(
                ['subscription_plan_id' => $planId, 'feature' => 'examinations'],
                ['enabled' => true, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }

    public function down(): void
    {
        DB::table('plan_features')->where('feature', 'examinations')->delete();
    }
};
