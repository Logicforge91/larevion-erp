<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_metrics', function (Blueprint $table) {
            $table->id();
            $table->timestamp('occurred_at')->index();
            $table->string('environment', 32)->index();
            $table->string('route', 191)->nullable();
            $table->string('method', 10);
            $table->unsignedSmallInteger('status');
            $table->decimal('duration_ms', 10, 2);
            $table->decimal('db_time_ms', 10, 2);
            $table->unsignedInteger('db_query_count')->default(0);
            $table->unsignedInteger('duplicate_query_count')->default(0);
            $table->decimal('memory_peak_mb', 10, 2)->default(0);
            $table->string('request_id', 100)->nullable();
            $table->json('query_signatures')->nullable();
            $table->json('slow_queries')->nullable();
            $table->boolean('is_slow')->default(false);
            $table->boolean('is_error')->default(false);

            $table->index(['route', 'occurred_at']);
            $table->index(['environment', 'occurred_at']);
            $table->index(['is_slow', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_metrics');
    }
};
