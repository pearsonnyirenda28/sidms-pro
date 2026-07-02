<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, LogsActivity;

    protected $fillable = [
        'name','full_name','username','email','password',
        'department_id','manager_id','role_level','employee_number',
        'phone','job_title','is_admin','is_super_user','is_active',
        'last_login_at','last_login_ip','otp_enabled','otp_secret',
        'force_logout_at','avatar_url','department',
    ];

    protected $hidden = ['password','remember_token','otp_secret'];

    protected $casts = [
        'email_verified_at'=>'datetime','password'=>'hashed',
        'is_active'=>'boolean','otp_enabled'=>'boolean',
        'last_login_at'=>'datetime','is_admin'=>'boolean',
        'is_super_user'=>'boolean','force_logout_at'=>'datetime',
    ];

    const ROLE_LEVEL_SUPER_USER     = 100;
    const ROLE_LEVEL_EXECUTIVE_BOSS = 70;
    const ROLE_LEVEL_PA             = 60;
    const ROLE_LEVEL_HOD            = 50;
    const ROLE_LEVEL_AUDITOR        = 45;
    const ROLE_LEVEL_STAFF          = 10;

    public function getActivitylogOptions(): LogOptions {
        return LogOptions::defaults()
            ->logOnly(['username','email','full_name','is_active','is_super_user','department_id'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    // ── Relationships ─────────────────────────────────────────────────────
    public function departmentModel()  { return $this->belongsTo(Department::class,'department_id'); }
    public function manager()          { return $this->belongsTo(User::class,'manager_id'); }
    public function subordinates()     { return $this->hasMany(User::class,'manager_id'); }
    public function systemNotifications() { return $this->hasMany(SystemNotification::class); }
    public function ocrDocuments()     { return $this->hasMany(OcrDocument::class,'uploaded_by'); }
    public function meterReadings()    { return $this->hasMany(MeterReading::class,'reader_id'); }
    public function policeIncidents()  { return $this->hasMany(PoliceIncident::class,'officer_id'); }
    public function meetings()         { return $this->hasMany(BoardMeeting::class,'created_by'); }
    public function meetingAttendances(){ return $this->hasMany(MeetingAttendee::class); }

    // ── Scopes ────────────────────────────────────────────────────────────
    public function scopeActive($q)              { return $q->where('is_active',true); }
    public function scopeInDepartment($q,int $id){ return $q->where('department_id',$id); }

    // ── Helpers ───────────────────────────────────────────────────────────
    public function isAdmin(): bool      { return (bool)$this->is_admin; }
    public function isSuperUser(): bool  { return (bool)$this->is_super_user; }

    public function canAccessDepartment(int $deptId): bool {
        if ($this->isSuperUser() || $this->isAdmin()) return true;
        if ($this->hasRole(['executive_boss','auditor'])) return true;
        if ($deptId === 0) return false;  // 0 = "global" — only supers
        return $this->department_id === $deptId;
    }

    public function getDashboardRoute(): string {
        if ($this->isSuperUser())            return '/super/dashboard';
        if ($this->hasRole('executive_boss'))return '/executive/dashboard';
        if ($this->hasRole('personal_assistant')) return '/assistant/dashboard';
        if ($this->hasRole('hod'))           return '/hod/dashboard';
        if ($this->hasRole('auditor'))       return '/auditor/dashboard';
        return '/dashboard';
    }

    public function updateLastLogin(?string $ip=null): void {
        $this->update(['last_login_at'=>now(),'last_login_ip'=>$ip ?? request()->ip()]);
    }

    public function generateOTP(): string {
        $otp = (string)rand(100000,999999);
        cache()->put("otp:{$this->id}", $otp, 300);
        return $otp;
    }

    public function verifyOTP(string $otp): bool {
        $cached = cache()->get("otp:{$this->id}");
        if (!$cached || $cached !== $otp) return false;
        cache()->forget("otp:{$this->id}");
        return true;
    }
}
