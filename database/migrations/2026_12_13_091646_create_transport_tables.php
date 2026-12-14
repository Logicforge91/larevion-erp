<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('registration_number', 30);
            $table->string('type', 40)->default('bus');
            $table->string('make')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('fuel_type', 20)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->date('insurance_expiry')->nullable();
            $table->date('fitness_expiry')->nullable();
            $table->unsignedInteger('odometer_km')->default(0);
            $table->string('gps_device_id', 80)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['school_id', 'registration_number']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('transport_drivers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('license_number', 60)->nullable();
            $table->date('license_expiry')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'license_number']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('transport_routes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('transport_drivers')->nullOnDelete();
            $table->string('name');
            $table->string('code', 30);
            $table->string('start_point')->nullable();
            $table->string('end_point')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedInteger('estimated_minutes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['driver_id', 'status']);
        });

        Schema::create('route_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sequence')->default(1);
            $table->time('pickup_time')->nullable();
            $table->time('drop_time')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->timestamps();
            $table->index(['transport_route_id', 'sequence']);
        });

        Schema::create('student_transport_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_stop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('pickup_address')->nullable();
            $table->string('drop_address')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
            $table->index(['student_id', 'status']);
            $table->index(['transport_route_id', 'status']);
        });

        Schema::create('vehicle_maintenance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->default('service');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('vendor')->nullable();
            $table->unsignedInteger('odometer_km')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->date('serviced_on')->nullable();
            $table->date('next_due_on')->nullable()->index();
            $table->string('status', 20)->default('scheduled')->index();
            $table->timestamps();
            $table->index(['school_id', 'status']);
            $table->index(['vehicle_id', 'serviced_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_maintenance');
        Schema::dropIfExists('student_transport_allocations');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('transport_drivers');
        Schema::dropIfExists('vehicles');
    }
};
