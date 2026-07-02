<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('ocr_documents')) {
            Schema::create('ocr_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('department_id')->constrained()->cascadeOnDelete();
                $table->foreignId('uploaded_by')->constrained('users');
                $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('file_path');
                $table->string('storage_name')->nullable();       // encrypted filename on disk
                $table->string('original_filename');
                $table->string('document_type', 60)->default('other')->index();
                $table->enum('ocr_status',['pending','processing','completed','failed'])->default('pending')->index();
                $table->longText('extracted_text')->nullable();
                $table->string('extracted_text_hash', 64)->nullable();  // SHA-256 of text (CIA-I)
                $table->text('ai_summary')->nullable();
                $table->string('classification', 100)->nullable();
                // CIA – Confidentiality
                $table->boolean('is_public')->default(false)->index();     // private by default
                $table->boolean('print_protected')->default(true);         // no printing by default
                $table->boolean('download_protected')->default(false);
                $table->boolean('is_searchable')->default(false);
                // CIA – Integrity
                $table->string('file_hash', 64)->nullable();               // SHA-256 of file on upload
                $table->unsignedSmallInteger('edit_count')->default(0);
                $table->unsignedSmallInteger('version')->default(1);
                $table->boolean('is_tampered')->default(false);            // set true if hash mismatch
                // File metadata
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('mime_type', 120)->nullable();
                $table->boolean('virus_scanned')->default(false);
                $table->string('virus_scan_result', 60)->nullable();
                $table->json('metadata')->nullable();
                $table->softDeletes();
                $table->timestamps();
                $table->index(['department_id','ocr_status','is_public']);
                $table->fullText('extracted_text');
            });
        }
        if (!Schema::hasTable('document_entities')) {
            Schema::create('document_entities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_id')->constrained('ocr_documents')->cascadeOnDelete();
                $table->string('entity_type', 60)->index();
                $table->string('entity_value', 600);
                $table->decimal('confidence', 5, 4)->default(0);
                $table->json('position')->nullable();
                $table->timestamps();
                $table->index(['document_id','entity_type']);
            });
        }
        if (!Schema::hasTable('document_edit_logs')) {
            Schema::create('document_edit_logs', function (Blueprint $table) {
                // CIA – Integrity: immutable append-only edit history
                $table->id();
                $table->foreignId('document_id')->constrained('ocr_documents')->cascadeOnDelete();
                $table->foreignId('edited_by')->constrained('users');
                $table->string('action', 40);          // 'upload','edit','view','download','share','delete'
                $table->string('field_changed', 120)->nullable();
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent')->nullable();
                $table->string('integrity_hash', 64)->nullable();  // hash of this log row
                $table->timestamp('logged_at')->useCurrent();
                // NO updated_at — logs are immutable
                $table->index(['document_id','action','logged_at']);
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('document_edit_logs');
        Schema::dropIfExists('document_entities');
        Schema::dropIfExists('ocr_documents');
    }
};
