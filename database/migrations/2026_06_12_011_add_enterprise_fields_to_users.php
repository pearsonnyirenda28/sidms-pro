<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'full_name'))
                $table->string('full_name')->nullable()->after('name');
            if (!Schema::hasColumn('users', 'username'))
                $table->string('username', 80)->nullable()->unique()->after('full_name');
            if (!Schema::hasColumn('users', 'department_id'))
                $table->foreignId('department_id')->nullable()->after('username')
                      ->constrained('departments')->nullOnDelete();
            if (!Schema::hasColumn('users', 'manager_id'))
                $table->unsignedBigInteger('manager_id')->nullable()->after('department_id');
            if (!Schema::hasColumn('users', 'role_level'))
                $table->unsignedTinyInteger('role_level')->default(10)->after('manager_id');
            if (!Schema::hasColumn('users', 'employee_number'))
                $table->string('employee_number', 30)->nullable()->unique()->after('role_level');
            if (!Schema::hasColumn('users', 'phone'))
                $table->string('phone', 25)->nullable()->after('employee_number');
            if (!Schema::hasColumn('users', 'job_title'))
                $table->string('job_title', 120)->nullable()->after('phone');
            if (!Schema::hasColumn('users', 'is_admin'))
                $table->boolean('is_admin')->default(false)->after('job_title');
            if (!Schema::hasColumn('users', 'is_super_user'))
                $table->boolean('is_super_user')->default(false)->after('is_admin');
            if (!Schema::hasColumn('users', 'is_active'))
                $table->boolean('is_active')->default(true)->after('is_super_user');
            if (!Schema::hasColumn('users', 'last_login_at'))
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            if (!Schema::hasColumn('users', 'last_login_ip'))
                $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            if (!Schema::hasColumn('users', 'otp_enabled'))
                $table->boolean('otp_enabled')->default(false)->after('last_login_ip');
            if (!Schema::hasColumn('users', 'otp_secret'))
                $table->string('otp_secret')->nullable()->after('otp_enabled');
            if (!Schema::hasColumn('users', 'force_logout_at'))
                $table->timestamp('force_logout_at')->nullable()->after('otp_secret');
            if (!Schema::hasColumn('users', 'avatar_url'))
                $table->string('avatar_url')->nullable()->after('force_logout_at');
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $cols = ['full_name','username','department_id','manager_id','role_level',
                     'employee_number','phone','job_title','is_admin','is_super_user',
                     'is_active','last_login_at','last_login_ip','otp_enabled',
                     'otp_secret','force_logout_at','avatar_url'];
            foreach ($cols as $c) {
                if (Schema::hasColumn('users', $c)) {
                    try { $table->dropForeign([$c]); } catch (\Throwable $e) {}
                    $table->dropColumn($c);
                }
            }
        });
    }
};
