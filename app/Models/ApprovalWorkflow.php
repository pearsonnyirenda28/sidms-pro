<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ApprovalWorkflow extends Model {
    use HasFactory;
    protected $fillable = ['reference_code','title','description','department_id','submitted_by','workflow_type','current_stage','status','priority','subject_type','subject_id','data','due_date'];
    protected $casts    = ['data'=>'array','due_date'=>'date'];
    public function department()  { return $this->belongsTo(Department::class); }
    public function submittedBy() { return $this->belongsTo(User::class,'submitted_by'); }
    public function approvals()   { return $this->hasMany(WorkflowApproval::class,'workflow_id'); }
    public function subject()     { return $this->morphTo(); }
}
