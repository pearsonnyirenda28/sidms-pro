<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class PoliceIncident extends Model {
    use HasFactory;
    protected $fillable = ['incident_number','title','description','incident_type','location','incident_date','department_id','officer_id','status','priority','suspects','witnesses','evidence_notes','assigned_to','approved_by','closed_at','is_confidential'];
    protected $casts    = ['incident_date'=>'datetime','closed_at'=>'datetime','is_confidential'=>'boolean'];
    protected static function booted(): void {
        static::creating(fn($m) => $m->incident_number ??= 'INC-'.date('Y').'-'.str_pad(static::whereYear('created_at',date('Y'))->count()+1,5,'0',STR_PAD_LEFT));
    }
    public function department()  { return $this->belongsTo(Department::class); }
    public function officer()     { return $this->belongsTo(User::class,'officer_id'); }
    public function assignedTo()  { return $this->belongsTo(User::class,'assigned_to'); }
    public function approvedBy()  { return $this->belongsTo(User::class,'approved_by'); }
    public function evidence()    { return $this->hasMany(PoliceEvidence::class,'incident_id'); }
}
