<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('document_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 120);
            $table->json('allowed_mimes');
            $table->unsignedInteger('max_size_kb')->default(10240);
            $table->boolean('requires_expiry')->default(false);
            $table->boolean('is_restricted')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->createTable('documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('document_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('legacy_student_document_id')->nullable();
            $table->foreign('legacy_student_document_id', 'documents_legacy_student_fk')->references('id')->on('student_documents')->nullOnDelete();
            $table->unique('legacy_student_document_id', 'documents_legacy_student_unique');
            $table->string('title', 180);
            $table->string('type', 80)->index();
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->char('checksum', 64)->nullable();
            $table->string('disk', 50)->default('local');
            $table->string('path', 500);
            $table->string('status', 24)->default('pending')->index();
            $table->unsignedInteger('current_version')->default(1);
            $table->date('expires_on')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('review_note')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'created_at'], 'documents_school_status_created_index');
            $table->index(['school_id', 'student_id', 'type'], 'documents_school_student_type_index');
            $table->index(['school_id', 'user_id', 'type'], 'documents_school_user_type_index');
        });

        $this->createTable('document_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->char('checksum', 64)->nullable();
            $table->string('disk', 50)->default('local');
            $table->string('path', 500);
            $table->timestamps();
            $table->unique(['document_id', 'version'], 'document_version_unique');
        });

        $this->createTable('document_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->string('type', 30);
            $table->string('status', 20)->default('draft')->index();
            $table->json('content');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['school_id', 'code'], 'doc_template_school_code_unique');
            $table->index(['school_id', 'type', 'status'], 'doc_template_school_type_status_index');
        });

        $this->createTable('certificate_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('certificate_type', 50);
            $table->unsignedSmallInteger('sequence_year');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestamps();
            $table->unique(['school_id', 'certificate_type', 'sequence_year'], 'cert_sequence_scope_unique');
        });

        $this->createTable('certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('certificate_type', 50);
            $table->string('certificate_number', 80);
            $table->string('idempotency_key', 100);
            $table->char('verification_hash', 64)->unique('certificate_verification_hash_unique');
            $table->json('payload');
            $table->string('status', 20)->default('pending')->index();
            $table->string('disk', 50)->default('local');
            $table->string('path', 500)->nullable();
            $table->date('issued_on');
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'certificate_number'], 'certificate_school_number_unique');
            $table->unique(['school_id', 'idempotency_key'], 'certificate_school_idempotency_unique');
            $table->index(['school_id', 'student_id', 'issued_on'], 'certificate_school_student_date_index');
        });

        $this->createTable('file_access_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('certificate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['school_id', 'created_at'], 'file_access_school_created_index');
            $table->index(['document_id', 'created_at'], 'file_access_document_created_index');
        });

        DB::table('document_types')->insertOrIgnore([
            ['code' => 'student-record', 'name' => 'Student record', 'allowed_mimes' => json_encode(['pdf', 'jpg', 'jpeg', 'png']), 'max_size_kb' => 10240, 'requires_expiry' => false, 'is_restricted' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'identity', 'name' => 'Identity document', 'allowed_mimes' => json_encode(['pdf', 'jpg', 'jpeg', 'png']), 'max_size_kb' => 10240, 'requires_expiry' => true, 'is_restricted' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'medical', 'name' => 'Medical document', 'allowed_mimes' => json_encode(['pdf', 'jpg', 'jpeg', 'png']), 'max_size_kb' => 10240, 'requires_expiry' => false, 'is_restricted' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'staff-record', 'name' => 'Staff record', 'allowed_mimes' => json_encode(['pdf', 'jpg', 'jpeg', 'png']), 'max_size_kb' => 10240, 'requires_expiry' => false, 'is_restricted' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'other', 'name' => 'Other', 'allowed_mimes' => json_encode(['pdf', 'jpg', 'jpeg', 'png']), 'max_size_kb' => 10240, 'requires_expiry' => false, 'is_restricted' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->backfillStudentDocuments();
    }

    private function createTable(string $name, Closure $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }

    private function backfillStudentDocuments(): void
    {
        if (! Schema::hasTable('student_documents')) {
            return;
        }

        DB::table('student_documents as legacy')
            ->join('schools', 'schools.id', '=', 'legacy.school_id')
            ->select('legacy.*', 'schools.tenant_id')
            ->orderBy('legacy.id')
            ->chunkById(250, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('documents')->insertOrIgnore([
                        'tenant_id' => $row->tenant_id,
                        'school_id' => $row->school_id,
                        'student_id' => $row->student_id,
                        'uploaded_by' => $row->uploaded_by,
                        'legacy_student_document_id' => $row->id,
                        'title' => $row->original_name,
                        'type' => $row->type,
                        'original_name' => $row->original_name,
                        'mime_type' => $row->mime_type,
                        'size' => $row->size,
                        'disk' => $row->disk,
                        'path' => $row->path,
                        'status' => 'pending',
                        'current_version' => 1,
                        'expires_on' => $row->expires_on,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                    $documentId = DB::table('documents')->where('legacy_student_document_id', $row->id)->value('id');
                    if ($documentId) {
                        DB::table('document_versions')->insertOrIgnore([
                            'document_id' => $documentId,
                            'version' => 1,
                            'uploaded_by' => $row->uploaded_by,
                            'original_name' => $row->original_name,
                            'mime_type' => $row->mime_type,
                            'size' => $row->size,
                            'disk' => $row->disk,
                            'path' => $row->path,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]);
                    }
                }
            }, 'legacy.id', 'id');
    }

    public function down(): void
    {
        Schema::dropIfExists('file_access_logs');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('certificate_sequences');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_types');
    }
};
