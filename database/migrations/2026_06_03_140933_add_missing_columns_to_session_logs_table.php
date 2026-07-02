<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('session_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('session_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable();
            }
            if (!Schema::hasColumn('session_logs', 'user_agent')) {
                $table->text('user_agent')->nullable();
            }
            if (!Schema::hasColumn('session_logs', 'login_at')) {
                $table->timestamp('login_at')->nullable();
            }
            if (!Schema::hasColumn('session_logs', 'status')) {
                $table->string('status', 20)->default('active');
            }
            // Optional: if logout_at and duration are missing as well
            if (!Schema::hasColumn('session_logs', 'logout_at')) {
                $table->timestamp('logout_at')->nullable();
            }
            if (!Schema::hasColumn('session_logs', 'duration')) {
                $table->integer('duration')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('session_logs', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'user_agent', 'login_at', 'status', 'logout_at', 'duration']);
        });
    }
};