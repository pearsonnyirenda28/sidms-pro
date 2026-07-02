<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('files', function (Blueprint $table) {
            if (!Schema::hasColumn('files', 'parent_file_id')) {
                $table->unsignedBigInteger('parent_file_id')->nullable()->after('id');
                $table->foreign('parent_file_id')->references('id')->on('files')->onDelete('cascade');
            }
            if (!Schema::hasColumn('files', 'version_number')) {
                $table->integer('version_number')->default(1)->after('parent_file_id');
            }
        });
    }

    public function down()
    {
        Schema::table('files', function (Blueprint $table) {
            $table->dropForeign(['parent_file_id']);
            $table->dropColumn(['parent_file_id', 'version_number']);
        });
    }
};