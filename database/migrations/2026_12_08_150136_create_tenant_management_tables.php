<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 30)->default('active')->index();
            $table->json('limits')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamps();
        });
        Schema::table('schools', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });
        Schema::create('tenant_domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('domain')->unique();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tenant_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->json('value')->nullable();
            $table->boolean('is_sensitive')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'key']);
        });
        Schema::create('tenant_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 50);
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
        Schema::create('tenant_features', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 100);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'feature']);
        });
        Schema::create('tenant_usage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 100);
            $table->unsignedBigInteger('quantity')->default(0);
            $table->date('period_start');
            $table->timestamps();
            $table->unique(['tenant_id', 'metric', 'period_start']);
        });

        DB::table('schools')->orderBy('id')->each(function (object $school): void {
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => $school->name,
                'slug' => $school->slug,
                'status' => $school->status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('schools')->where('id', $school->id)->update(['tenant_id' => $tenantId]);
            DB::table('tenant_domains')->insert([
                'tenant_id' => $tenantId,
                'domain' => $school->slug.'.'.parse_url(config('app.url'), PHP_URL_HOST),
                'is_primary' => true,
                'verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('users')->where('school_id', $school->id)->orderBy('id')->each(function (object $user) use ($tenantId): void {
                DB::table('tenant_memberships')->insert([
                    'tenant_id' => $tenantId,
                    'user_id' => $user->id,
                    'role' => $user->role,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_usage');
        Schema::dropIfExists('tenant_features');
        Schema::dropIfExists('tenant_memberships');
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('tenant_domains');
        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'tenant_id')) {
            $hasTenantForeignKey = Schema::hasForeignKey('schools', 'schools_tenant_id_foreign');

            Schema::table('schools', function (Blueprint $table) use ($hasTenantForeignKey): void {
                if ($hasTenantForeignKey) {
                    $table->dropForeign('schools_tenant_id_foreign');
                }

                $table->dropColumn('tenant_id');
            });
        }
        Schema::dropIfExists('tenants');
    }
};
