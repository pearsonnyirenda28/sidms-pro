<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Department;
use Illuminate\Support\Facades\Hash;

class EnterpriseUsersSeeder extends Seeder
{
    public function run(): void
    {
        $depts = Department::all()->keyBy('code');

        $this->makeSuperUsers();
        $bosses = $this->makeExecutiveBosses();
        $this->makePersonalAssistants($bosses);
        $this->makeHODs($depts);
        $this->makeStaff($depts);
        $this->makeAuditor();

        $this->command->info('✅ Enterprise users seeded.');
        $this->printCredentials();
    }

    private function makeSuperUsers(): void
    {
        foreach ([
            ['superuser1@sidms.local','Super User One','superuser1','SU-001','SuperUser@1234!'],
            ['superuser2@sidms.local','Super User Two','superuser2','SU-002','SuperUser@5678!'],
        ] as [$email,$name,$uname,$empNo,$pass]) {
            $u = User::firstOrCreate(['email'=>$email],[
                'name'=>$name,'full_name'=>$name,'username'=>$uname,
                'password'=>Hash::make($pass),'is_super_user'=>true,'is_admin'=>true,
                'is_active'=>true,'role_level'=>100,'job_title'=>'System Governor',
                'employee_number'=>$empNo,
            ]);
            $u->syncRoles(['super_user']);
        }
    }

    private function makeExecutiveBosses(): array
    {
        $bosses = [];
        foreach ([
            ['boss1@sidms.local','Executive Boss One','boss1','EB-001','Boss@1234!','Executive Director'],
            ['boss2@sidms.local','Executive Boss Two','boss2','EB-002','Boss@5678!','Executive Director'],
        ] as [$email,$name,$uname,$empNo,$pass,$title]) {
            $u = User::firstOrCreate(['email'=>$email],[
                'name'=>$name,'full_name'=>$name,'username'=>$uname,
                'password'=>Hash::make($pass),'is_active'=>true,
                'role_level'=>70,'job_title'=>$title,'employee_number'=>$empNo,
            ]);
            $u->syncRoles(['executive_boss']);
            $bosses[] = $u;
        }
        return $bosses;
    }

    private function makePersonalAssistants(array $bosses): void
    {
        foreach ([
            ['pa1@sidms.local','Personal Assistant One','pa1','PA-001','PA@1234!'],
            ['pa2@sidms.local','Personal Assistant Two','pa2','PA-002','PA@1234!'],
        ] as $i => [$email,$name,$uname,$empNo,$pass]) {
            $u = User::firstOrCreate(['email'=>$email],[
                'name'=>$name,'full_name'=>$name,'username'=>$uname,
                'password'=>Hash::make($pass),'is_active'=>true,'role_level'=>60,
                'job_title'=>'Personal Assistant','employee_number'=>$empNo,
                'manager_id'=>$bosses[$i]->id ?? null,
            ]);
            $u->syncRoles(['personal_assistant']);
        }
    }

    private function makeHODs(object $depts): void
    {
        $hodData = [
            ['hod.finance@sidms.local','HOD Finance','hod_fin','HOD-001','HOD@1234!','FIN','Head of Finance'],
            ['hod.water@sidms.local','HOD Water','hod_water','HOD-002','HOD@1234!','WATER','Head of Water Department'],
            ['hod.police@sidms.local','HOD Police','hod_pol','HOD-003','HOD@1234!','POLICE','Chief Municipal Police Officer'],
            ['hod.hr@sidms.local','HOD HR','hod_hr','HOD-004','HOD@1234!','HR','Head of Human Resources'],
            ['hod.housing@sidms.local','HOD Housing','hod_house','HOD-005','HOD@1234!','HOUSING','Head of Housing'],
            ['hod.ict@sidms.local','HOD ICT','hod_ict','HOD-006','HOD@1234!','ICT','Head of ICT'],
        ];
        foreach ($hodData as [$email,$name,$uname,$empNo,$pass,$code,$title]) {
            $dept = $depts[$code] ?? null;
            $u = User::firstOrCreate(['email'=>$email],[
                'name'=>$name,'full_name'=>$name,'username'=>$uname,
                'password'=>Hash::make($pass),'is_active'=>true,'role_level'=>50,
                'job_title'=>$title,'employee_number'=>$empNo,
                'department_id'=>$dept?->id,
            ]);
            $u->syncRoles(['hod']);
            if ($dept && !$dept->hod_id) $dept->update(['hod_id'=>$u->id]);
        }
    }

    private function makeStaff(object $depts): void
    {
        $staffData = [
            ['staff.finance@sidms.local','Finance Officer','staff_fin','STF-001','Staff@1234!','FIN','Finance Officer'],
            ['staff.water@sidms.local','Meter Reader','meter_reader1','STF-002','Staff@1234!','WATER','Meter Reader'],
            ['staff.police@sidms.local','Police Officer','officer1','STF-003','Staff@1234!','POLICE','Police Officer'],
            ['staff.hr@sidms.local','HR Officer','staff_hr','STF-004','Staff@1234!','HR','HR Officer'],
            ['staff.housing@sidms.local','Housing Clerk','staff_hse','STF-005','Staff@1234!','HOUSING','Housing Clerk'],
            ['staff.ict@sidms.local','ICT Technician','staff_ict','STF-006','Staff@1234!','ICT','ICT Technician'],
        ];
        foreach ($staffData as [$email,$name,$uname,$empNo,$pass,$code,$title]) {
            $dept = $depts[$code] ?? null;
            $u = User::firstOrCreate(['email'=>$email],[
                'name'=>$name,'full_name'=>$name,'username'=>$uname,
                'password'=>Hash::make($pass),'is_active'=>true,'role_level'=>10,
                'job_title'=>$title,'employee_number'=>$empNo,'department_id'=>$dept?->id,
            ]);
            $u->syncRoles(['department_staff']);
        }
    }

    private function makeAuditor(): void
    {
        $u = User::firstOrCreate(['email'=>'auditor@sidms.local'],[
            'name'=>'Internal Auditor','full_name'=>'Internal Auditor','username'=>'auditor1',
            'password'=>Hash::make('Auditor@1234!'),'is_active'=>true,
            'role_level'=>45,'job_title'=>'Internal Auditor','employee_number'=>'AUD-001',
        ]);
        $u->syncRoles(['auditor']);
    }

    private function printCredentials(): void
    {
        $this->command->table(
            ['Role','Email','Password'],
            [
                ['Super User 1',   'superuser1@sidms.local',  'SuperUser@1234!'],
                ['Super User 2',   'superuser2@sidms.local',  'SuperUser@5678!'],
                ['Exec Boss 1',    'boss1@sidms.local',       'Boss@1234!'],
                ['Exec Boss 2',    'boss2@sidms.local',       'Boss@5678!'],
                ['PA 1 & 2',       'pa1/pa2@sidms.local',     'PA@1234!'],
                ['All HODs',       'hod.{dept}@sidms.local',  'HOD@1234!'],
                ['All Staff',      'staff.{dept}@sidms.local','Staff@1234!'],
                ['Auditor',        'auditor@sidms.local',     'Auditor@1234!'],
            ]
        );
    }
}
