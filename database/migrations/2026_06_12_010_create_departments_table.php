<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('departments')) return;
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 20)->unique();
            $table->text('description')->nullable();
            // hod_id / boss_id added after users table has department_id (avoids circular FK)
            $table->boolean('is_active')->default(true);
            $table->string('color', 7)->nullable()->default('#3B82F6');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('departments'); }
};
