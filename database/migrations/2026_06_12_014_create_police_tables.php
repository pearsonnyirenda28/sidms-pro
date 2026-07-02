<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('police_incidents')) {
            Schema::create('police_incidents', function (Blueprint $table) {
                $table->id();
                $table->string('incident_number', 40)->unique();
                $table->string('title');
                $table->text('description');
                $table->string('incident_type', 60)->index();
                $table->string('location');
                $table->dateTime('incident_date')->index();
                $table->foreignId('department_id')->constrained()->cascadeOnDelete();
                $table->foreignId('officer_id')->constrained('users');
                $table->enum('status',['open','investigating','pending_review','resolved','closed'])->default('open')->index();
                $table->enum('priority',['low','medium','high','critical'])->default('medium')->index();
                $table->text('suspects')->nullable();
                $table->text('witnesses')->nullable();
                $table->text('evidence_notes')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->boolean('is_confidential')->default(false);
                $table->timestamps();
                $table->index(['department_id','status','priority']);
            });
        }
        if (!Schema::hasTable('police_evidence')) {
            Schema::create('police_evidence', function (Blueprint $table) {
                $table->id();
                $table->foreignId('incident_id')->constrained('police_incidents')->cascadeOnDelete();
                $table->string('file_path');
                $table->string('file_name');
                $table->string('file_type', 100);
                $table->text('description')->nullable();
                $table->foreignId('uploaded_by')->constrained('users');
                $table->text('chain_of_custody')->nullable();
                $table->timestamps();
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('police_evidence');
        Schema::dropIfExists('police_incidents');
    }
};
