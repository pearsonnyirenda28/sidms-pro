<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Department extends Model {
    use HasFactory, LogsActivity;
    protected $fillable = ['name','code','description','hod_id','boss_id','is_active','color'];
    protected $casts    = ['is_active'=>'boolean'];

    public function getActivitylogOptions(): LogOptions {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
    public function hod()           { return $this->belongsTo(User::class,'hod_id'); }
    public function boss()          { return $this->belongsTo(User::class,'boss_id'); }
    public function users()         { return $this->hasMany(User::class,'department_id'); }
    public function meterReadings() { return $this->hasMany(MeterReading::class); }
    public function policeIncidents(){ return $this->hasMany(PoliceIncident::class); }
    public function documents()     { return $this->hasMany(OcrDocument::class); }
    public function meetings()      { return $this->hasMany(BoardMeeting::class); }
    public function scopeActive($q) { return $q->where('is_active',true); }
}
