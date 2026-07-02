<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('meter_readings')) return;
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->string('meter_number', 60)->index();
            $table->string('customer_name');
            $table->string('customer_id', 60)->nullable();
            $table->string('address');
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->decimal('previous_reading', 14, 3)->default(0);
            $table->decimal('current_reading', 14, 3);
            $table->decimal('consumption', 14, 3)->nullable();
            $table->date('reading_date');
            $table->string('billing_period', 20)->index();
            $table->decimal('amount_due', 14, 2)->nullable();
            $table->enum('status',['pending','approved','rejected','billed','paid'])->default('pending')->index();
            $table->foreignId('reader_id')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['department_id','billing_period','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('meter_readings'); }
};
