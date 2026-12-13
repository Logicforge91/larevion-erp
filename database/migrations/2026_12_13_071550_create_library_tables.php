<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('isbn', 20)->nullable()->index();
            $table->string('publisher')->nullable();
            $table->string('edition')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('shelf_location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['school_id', 'title']);
        });

        Schema::create('book_copies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('accession_number', 60);
            $table->string('barcode', 60)->nullable();
            $table->string('status', 20)->default('available')->index();
            $table->string('condition', 20)->nullable();
            $table->date('purchased_on')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'accession_number']);
            $table->unique(['school_id', 'barcode']);
            $table->index(['school_id', 'status']);
            $table->index(['book_id', 'status']);
        });

        Schema::create('book_loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained()->cascadeOnDelete();
            $table->string('borrower_type', 10);
            $table->unsignedBigInteger('borrower_id');
            $table->string('borrower_name');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('due_at');
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('issued')->index();
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->decimal('fine_paid_amount', 10, 2)->default(0);
            $table->boolean('fine_waived')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'due_at']);
            $table->index(['borrower_type', 'borrower_id']);
        });

        Schema::create('book_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('borrower_type', 10);
            $table->unsignedBigInteger('borrower_id');
            $table->string('borrower_name');
            $table->dateTime('reserved_at');
            $table->dateTime('expires_at')->nullable();
            $table->string('status', 20)->default('waiting')->index();
            $table->foreignId('fulfilled_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
            $table->foreignId('fulfilled_loan_id')->nullable()->constrained('book_loans')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
            $table->index(['borrower_type', 'borrower_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reservations');
        Schema::dropIfExists('book_loans');
        Schema::dropIfExists('book_copies');
        Schema::dropIfExists('books');
    }
};
