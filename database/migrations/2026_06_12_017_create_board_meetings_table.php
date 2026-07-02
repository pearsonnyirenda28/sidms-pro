<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('board_meetings')) {
            Schema::create('board_meetings', function (Blueprint $table) {
                $table->id();
                $table->string('meeting_code', 40)->unique();   // Jitsi room name
                $table->string('title');
                $table->text('agenda')->nullable();
                $table->foreignId('created_by')->constrained('users');
                $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
                $table->boolean('is_global')->default(false);  // all departments invited
                $table->enum('status',['scheduled','live','ended','cancelled'])->default('scheduled')->index();
                $table->dateTime('scheduled_at')->index();
                $table->dateTime('started_at')->nullable();
                $table->dateTime('ended_at')->nullable();
                $table->unsignedSmallInteger('duration_minutes')->nullable();
                $table->boolean('is_recorded')->default(false);
                $table->boolean('require_password')->default(false);
                $table->string('meeting_password')->nullable();
                $table->boolean('waiting_room')->default(true);
                $table->text('notes')->nullable();           // pre-meeting notes
                $table->json('invited_roles')->nullable();   // ['super_user','hod',...]
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('meeting_attendees')) {
            Schema::create('meeting_attendees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_id')->constrained('board_meetings')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('status',['invited','accepted','declined','attended','absent'])->default('invited');
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('left_at')->nullable();
                $table->timestamps();
                $table->unique(['meeting_id','user_id']);
            });
        }
        if (!Schema::hasTable('meeting_minutes')) {
            Schema::create('meeting_minutes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_id')->constrained('board_meetings')->cascadeOnDelete();
                $table->foreignId('recorded_by')->constrained('users');
                $table->text('content');
                $table->json('action_items')->nullable();
                $table->json('decisions')->nullable();
                $table->boolean('is_approved')->default(false);
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('meeting_minutes');
        Schema::dropIfExists('meeting_attendees');
        Schema::dropIfExists('board_meetings');
    }
};
