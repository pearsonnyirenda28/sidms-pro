<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // Resolves circular FK: users->departments (011) then departments->users (this)
    public function up(): void {
        Schema::table('departments', function (Blueprint $table) {
            if (!Schema::hasColumn('departments', 'hod_id'))
                $table->foreignId('hod_id')->nullable()->after('code')
                      ->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('departments', 'boss_id'))
                $table->foreignId('boss_id')->nullable()->after('hod_id')
                      ->constrained('users')->nullOnDelete();
        });
    }
    public function down(): void {
        Schema::table('departments', function (Blueprint $table) {
            foreach (['hod_id','boss_id'] as $c) {
                if (Schema::hasColumn('departments', $c)) {
                    try { $table->dropForeign([$c]); } catch (\Throwable $e) {}
                    $table->dropColumn($c);
                }
            }
        });
    }
};
