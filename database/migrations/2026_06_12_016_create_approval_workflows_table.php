<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('approval_workflows')) {
            Schema::create('approval_workflows', function (Blueprint $table) {
                $table->id();
                $table->string('reference_code', 30)->unique()->nullable();
                $table->string('title');
                $table->text('description')->nullable();
                $table->foreignId('department_id')->constrained()->cascadeOnDelete();
                $table->foreignId('submitted_by')->constrained('users');
                $table->string('workflow_type', 60)->index();
                $table->string('current_stage', 60)->default('staff_submitted');
                $table->enum('status',['pending','hod_review','boss_review','super_review','completed','rejected'])->default('pending')->index();
                $table->enum('priority',['low','medium','high','urgent'])->default('medium');
                $table->nullableMorphs('subject');  // polymorphic link to any model
                $table->json('data')->nullable();
                $table->date('due_date')->nullable();
                $table->timestamps();
                $table->index(['department_id','status']);
                $table->index(['submitted_by','status']);
            });
        }
        if (!Schema::hasTable('workflow_approvals')) {
            Schema::create('workflow_approvals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
                $table->foreignId('approver_id')->constrained('users');
                $table->string('stage', 60);
                $table->enum('decision',['approved','rejected','returned'])->nullable();
                $table->text('comments')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('workflow_approvals');
        Schema::dropIfExists('approval_workflows');
    }
};
