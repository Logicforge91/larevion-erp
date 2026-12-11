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
        $plan = DB::table('subscription_plans')->where('code', 'starter')->first();

        if (! $plan) {
            return;
        }

        $planFeatures = DB::table('plan_features')
            ->where('subscription_plan_id', $plan->id)
            ->get(['feature', 'enabled']);
        $now = now();

        DB::table('tenants')
            ->where('status', 'active')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('schools')
                    ->whereColumn('schools.tenant_id', 'tenants.id')
                    ->where('schools.status', 'active');
            })
            ->orderBy('id')
            ->each(function (object $tenant) use ($plan, $planFeatures, $now): void {
                $school = DB::table('schools')
                    ->where('tenant_id', $tenant->id)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->first();

                if (! $school) {
                    return;
                }

                $subscription = DB::table('subscriptions')
                    ->where('tenant_id', $tenant->id)
                    ->latest('id')
                    ->first();
                $trialEndsAt = $plan->trial_days > 0 ? $now->copy()->addDays($plan->trial_days) : null;
                $status = $trialEndsAt ? 'trialing' : 'active';

                if (! $subscription) {
                    DB::table('subscriptions')->insert([
                        'tenant_id' => $tenant->id,
                        'school_id' => $school->id,
                        'subscription_plan_id' => $plan->id,
                        'billing_interval' => 'monthly',
                        'status' => $status,
                        'starts_at' => $now,
                        'trial_ends_at' => $trialEndsAt,
                        'current_period_start' => $now,
                        'current_period_end' => $trialEndsAt ?? $now->copy()->addMonth(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $limits = json_decode((string) $tenant->limits, true);
                $limits = is_array($limits) && $limits !== [] ? $limits : ['students' => 500, 'users' => 25, 'branches' => 1];
                DB::table('school_subscriptions')->updateOrInsert(
                    ['school_id' => $school->id],
                    [
                        'tenant_id' => $tenant->id,
                        'plan_code' => 'starter',
                        'status' => 'active',
                        'limits' => json_encode($limits),
                        'starts_at' => $now,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );

                foreach ($planFeatures as $feature) {
                    DB::table('tenant_features')->insertOrIgnore([
                        'tenant_id' => $tenant->id,
                        'feature' => $feature->feature,
                        'enabled' => $feature->enabled,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}
};
