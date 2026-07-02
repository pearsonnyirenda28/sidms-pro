<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('access_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('access_logs', 'file_id')) {
                // NULLABLE — avoids breaking existing rows; FK added only if files table exists
                $table->unsignedBigInteger('file_id')->nullable()->after('id');
                if (Schema::hasTable('files')) {
                    $table->foreign('file_id')->references('id')->on('files')->nullOnDelete();
                }
            }
        });
    }
    public function down(): void {
        Schema::table('access_logs', function (Blueprint $table) {
            if (Schema::hasColumn('access_logs', 'file_id')) {
                try { $table->dropForeign(['file_id']); } catch (\Throwable $e) {}
                $table->dropColumn('file_id');
            }
        });
    }
};
