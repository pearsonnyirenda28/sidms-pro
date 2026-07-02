<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentsSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name'=>'Finance',          'code'=>'FIN',    'color'=>'#10B981','description'=>'Municipal billing, revenue, accounts and financial records.'],
            ['name'=>'Water',            'code'=>'WATER',  'color'=>'#3B82F6','description'=>'Water distribution, meter readings and billing.'],
            ['name'=>'Municipal Police', 'code'=>'POLICE', 'color'=>'#EF4444','description'=>'Law enforcement, incident management and community safety.'],
            ['name'=>'Human Resources',  'code'=>'HR',     'color'=>'#F59E0B','description'=>'Staff management, payroll, recruitment and employee welfare.'],
            ['name'=>'Housing',          'code'=>'HOUSING','color'=>'#8B5CF6','description'=>'Housing allocations, development and maintenance.'],
            ['name'=>'ICT',              'code'=>'ICT',    'color'=>'#06B6D4','description'=>'Information and communication technology support.'],
        ];
        foreach ($departments as $d) {
            Department::firstOrCreate(['code' => $d['code']], $d);
        }
        $this->command->info('✅ Departments seeded: ' . count($departments));
    }
}
