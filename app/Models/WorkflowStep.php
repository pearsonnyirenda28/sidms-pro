<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorkflowStep extends Model
{
    use HasFactory;

    protected $fillable = ['workflow_id', 'name', 'order', 'approver_role_id'];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function approverRole()
    {
        return $this->belongsTo(\Spatie\Permission\Models\Role::class, 'approver_role_id');
    }

    public function submissions()
    {
        return $this->hasMany(WorkflowSubmission::class, 'current_step_id');
    }
}