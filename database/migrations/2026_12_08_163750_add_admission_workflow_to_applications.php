<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->foreignId('student_id')->nullable()->unique()->after('academic_year_id')->constrained()->nullOnDelete();
            $table->decimal('admission_fee_amount', 12, 2)->default(0)->after('payment_status');
            $table->decimal('admission_fee_paid', 12, 2)->default(0)->after('admission_fee_amount');
            $table->decimal('admission_fee_refunded', 12, 2)->default(0)->after('admission_fee_paid');
            $table->json('form_data')->nullable()->after('metadata');
            $table->timestamp('cancelled_at')->nullable()->after('submitted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('student_id');
            $table->dropColumn(['admission_fee_amount', 'admission_fee_paid', 'admission_fee_refunded', 'form_data', 'cancelled_at']);
        });
    }
};
