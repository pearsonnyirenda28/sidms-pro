<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('files', function (Blueprint $table) {
            if (!Schema::hasColumn('files', 'public_link_token')) {
                $table->string('public_link_token', 64)->nullable()->unique();
                $table->timestamp('public_link_expires_at')->nullable();
                $table->string('public_link_password', 255)->nullable(); // store hashed password
            }
        });
    }

    public function down()
    {
        Schema::table('files', function (Blueprint $table) {
            $table->dropColumn(['public_link_token', 'public_link_expires_at', 'public_link_password']);
        });
    }
};