<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('system_notifications')) {
            Schema::create('system_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 80)->index();  // 'document_edited','document_alerted','meeting_started', etc.
                $table->string('title', 200);
                $table->text('body')->nullable();
                $table->json('data')->nullable();      // extra context payload
                $table->string('url')->nullable();     // click-through URL
                $table->string('icon', 40)->default('bell');
                $table->string('severity', 20)->default('info'); // info|warning|danger|success
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index(['user_id','is_read','created_at']);
            });
        }
    }
    public function down(): void { Schema::dropIfExists('system_notifications'); }
};
