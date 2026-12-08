<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('suspension_reason', 50)->nullable()->after('status');
        });
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('monthly_price')->default(0);
            $table->unsignedBigInteger('annual_price')->default(0);
            $table->char('currency', 3)->default('USD');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
        Schema::create('plan_features', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 100);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['subscription_plan_id', 'feature']);
        });
        Schema::create('plan_limits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 100);
            $table->unsignedBigInteger('quantity');
            $table->unsignedBigInteger('overage_unit_amount')->nullable();
            $table->timestamps();
            $table->unique(['subscription_plan_id', 'metric']);
        });
        Schema::create('subscription_coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('discount_type', 20);
            $table->unsignedBigInteger('discount_amount');
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('redemptions')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['is_active', 'starts_at', 'expires_at']);
        });
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('pending_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained('subscription_coupons')->nullOnDelete();
            $table->string('billing_interval', 20);
            $table->string('pending_billing_interval', 20)->nullable();
            $table->string('status', 30)->default('pending_activation')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable()->index();
            $table->timestamp('grace_ends_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->boolean('suspended_by_billing')->default(false);
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['school_id', 'status']);
        });
        Schema::create('subscription_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('number', 60)->unique();
            $table->string('status', 30)->default('open')->index();
            $table->char('currency', 3);
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total');
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'period_start']);
            $table->unique(['subscription_id', 'period_start']);
        });
        Schema::create('subscription_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_invoice_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('description', 180);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount');
            $table->unsignedBigInteger('total_amount');
            $table->timestamps();
        });
        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('pending')->index();
            $table->string('provider', 60)->default('manual');
            $table->string('provider_reference', 150)->nullable()->unique();
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount');
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subscription_invoice_id', 'status']);
        });
        Schema::create('subscription_usage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 100);
            $table->unsignedBigInteger('quantity')->default(0);
            $table->date('period_start');
            $table->timestamps();
            $table->unique(['tenant_id', 'metric', 'period_start']);
        });

        $starterId = DB::table('subscription_plans')->insertGetId([
            'code' => 'starter',
            'name' => 'Starter',
            'description' => 'Starter school workspace',
            'monthly_price' => 0,
            'annual_price' => 0,
            'currency' => 'USD',
            'trial_days' => 14,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('plan_features')->insert(collect(['admissions', 'students', 'attendance', 'finance', 'marketplace'])->map(fn (string $feature): array => [
            'subscription_plan_id' => $starterId,
            'feature' => $feature,
            'enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all());
        DB::table('plan_limits')->insert([
            ['subscription_plan_id' => $starterId, 'metric' => 'students', 'quantity' => 500, 'created_at' => now(), 'updated_at' => now()],
            ['subscription_plan_id' => $starterId, 'metric' => 'users', 'quantity' => 25, 'created_at' => now(), 'updated_at' => now()],
            ['subscription_plan_id' => $starterId, 'metric' => 'branches', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $starter = DB::table('subscription_plans')->where('code', 'starter')->first();
        DB::table('schools')->whereNotNull('tenant_id')->orderBy('id')->each(function (object $school) use ($starter): void {
            $status = $school->status === 'active' ? 'active' : ($school->status === 'approved' ? 'pending_activation' : null);
            if (! $status || DB::table('subscriptions')->where('school_id', $school->id)->exists()) {
                return;
            }
            $now = now();
            DB::table('subscriptions')->insert([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->id,
                'subscription_plan_id' => $starter->id,
                'billing_interval' => 'monthly',
                'status' => $status,
                'starts_at' => $status === 'active' ? $now : null,
                'current_period_start' => $status === 'active' ? $now : null,
                'current_period_end' => $status === 'active' ? $now->copy()->addMonth() : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_usage');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_coupons');
        Schema::dropIfExists('plan_limits');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('subscription_plans');
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn('suspension_reason');
        });
    }
};
