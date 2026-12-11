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
        $now = now();
        $plans = [
            [
                'code' => 'basic',
                'name' => 'Basic',
                'description' => 'Core school operations for up to 200 students.',
                'monthly_price' => 99900,
                'annual_price' => 1198800,
                'features' => [
                    'admissions' => true,
                    'students' => true,
                    'attendance' => true,
                    'finance' => true,
                    'examinations' => true,
                    'transport' => false,
                    'payroll' => false,
                    'multiple_branches' => false,
                ],
                'limits' => ['students' => 200, 'branches' => 1],
            ],
            [
                'code' => 'standard',
                'name' => 'Standard',
                'description' => 'Expanded school operations for up to 1,000 students.',
                'monthly_price' => 249900,
                'annual_price' => 2998800,
                'features' => [
                    'admissions' => true,
                    'students' => true,
                    'attendance' => true,
                    'finance' => true,
                    'examinations' => true,
                    'transport' => true,
                    'payroll' => false,
                    'multiple_branches' => false,
                ],
                'limits' => ['students' => 1000, 'branches' => 1],
            ],
            [
                'code' => 'premium',
                'name' => 'Premium',
                'description' => 'Full school operations for up to 3,000 students with payroll and multiple branches.',
                'monthly_price' => 499900,
                'annual_price' => 5998800,
                'features' => [
                    'admissions' => true,
                    'students' => true,
                    'attendance' => true,
                    'finance' => true,
                    'examinations' => true,
                    'transport' => true,
                    'payroll' => true,
                    'multiple_branches' => true,
                ],
                'limits' => ['students' => 3000],
            ],
        ];

        DB::transaction(function () use ($now, $plans): void {
            DB::table('subscription_plans')->where('code', 'starter')->update([
                'is_active' => false,
                'updated_at' => $now,
            ]);

            foreach ($plans as $definition) {
                $planAttributes = collect($definition)->except(['features', 'limits'])->all() + [
                    'currency' => 'INR',
                    'trial_days' => 14,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                DB::table('subscription_plans')->upsert([$planAttributes], ['code'], [
                    'name', 'description', 'monthly_price', 'annual_price', 'currency', 'trial_days', 'is_active', 'updated_at',
                ]);
                $planId = DB::table('subscription_plans')->where('code', $definition['code'])->value('id');

                DB::table('plan_features')->where('subscription_plan_id', $planId)->delete();
                DB::table('plan_features')->insert(collect($definition['features'])->map(fn (bool $enabled, string $feature): array => [
                    'subscription_plan_id' => $planId,
                    'feature' => $feature,
                    'enabled' => $enabled,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all());

                DB::table('plan_limits')->where('subscription_plan_id', $planId)->delete();
                DB::table('plan_limits')->insert(collect($definition['limits'])->map(fn (int $quantity, string $metric): array => [
                    'subscription_plan_id' => $planId,
                    'metric' => $metric,
                    'quantity' => $quantity,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all());
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['basic', 'standard', 'premium'] as $code) {
            $plan = DB::table('subscription_plans')->where('code', $code)->first();
            if (! $plan || DB::table('subscriptions')->where('subscription_plan_id', $plan->id)->exists()) {
                continue;
            }

            DB::table('plan_features')->where('subscription_plan_id', $plan->id)->delete();
            DB::table('plan_limits')->where('subscription_plan_id', $plan->id)->delete();
            DB::table('subscription_plans')->where('id', $plan->id)->delete();
        }
    }
};
