<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('file_shares', function (Blueprint $table) {
            // Add user_id if missing
            if (!Schema::hasColumn('file_shares', 'user_id')) {
                $table->unsignedBigInteger('user_id')->after('id');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            }
            // Add file_id if missing
            if (!Schema::hasColumn('file_shares', 'file_id')) {
                $table->unsignedBigInteger('file_id')->after('id');
                $table->foreign('file_id')->references('id')->on('files')->onDelete('cascade');
            }
            // Add permission if missing
            if (!Schema::hasColumn('file_shares', 'permission')) {
                $table->string('permission')->default('read');
            }
            // Add expires_at if missing
            if (!Schema::hasColumn('file_shares', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('file_shares', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['file_id']);
            $table->dropColumn(['user_id', 'file_id', 'permission', 'expires_at']);
        });
    }
};