<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run in STRICT order:
     * 1. Roles & permissions (Spatie tables must exist first)
     * 2. Departments (no FK to users yet at this point, just name/code)
     * 3. Users (needs departments)
     * The migration 2026_06_12_012 adds hod_id/boss_id after both tables exist.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DepartmentsSeeder::class,
            EnterpriseUsersSeeder::class,
        ]);
    }
}
