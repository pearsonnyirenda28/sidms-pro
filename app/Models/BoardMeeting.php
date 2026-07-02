<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class BoardMeeting extends Model {
    use HasFactory;
    protected $fillable = [
        'meeting_code','title','agenda','created_by','department_id','is_global',
        'status','scheduled_at','started_at','ended_at','duration_minutes',
        'is_recorded','require_password','meeting_password','waiting_room',
        'notes','invited_roles',
    ];
    protected $casts = [
        'scheduled_at'=>'datetime','started_at'=>'datetime','ended_at'=>'datetime',
        'is_global'=>'boolean','is_recorded'=>'boolean','require_password'=>'boolean',
        'waiting_room'=>'boolean','invited_roles'=>'array',
    ];
    protected $hidden = ['meeting_password'];

    protected static function booted(): void {
        static::creating(function ($m) {
            if (empty($m->meeting_code))
                $m->meeting_code = 'SIDMS-' . strtoupper(Str::random(8));
        });
    }
    public function creator()     { return $this->belongsTo(User::class,'created_by'); }
    public function department()  { return $this->belongsTo(Department::class); }
    public function attendees()   { return $this->hasMany(MeetingAttendee::class,'meeting_id'); }
    public function minutes()     { return $this->hasMany(MeetingMinute::class,'meeting_id'); }
    public function isLive(): bool { return $this->status === 'live'; }
    public function jitsiRoom(): string { return config('app.jitsi_server','https://meet.jit.si').'/'.$this->meeting_code; }
}
