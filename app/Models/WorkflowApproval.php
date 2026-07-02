<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WorkflowApproval extends Model {
    protected $fillable = ['workflow_id','approver_id','stage','decision','comments','decided_at'];
    protected $casts    = ['decided_at'=>'datetime'];
    public function workflow() { return $this->belongsTo(ApprovalWorkflow::class,'workflow_id'); }
    public function approver() { return $this->belongsTo(User::class,'approver_id'); }
}
