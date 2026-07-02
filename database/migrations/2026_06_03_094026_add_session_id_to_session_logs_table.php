<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('session_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('session_logs', 'session_id')) {
                $table->string('session_id')->nullable()->after('user_id');
            }
        });
    }

    public function down()
    {
        Schema::table('session_logs', function (Blueprint $table) {
            $table->dropColumn('session_id');
        });
    }
};