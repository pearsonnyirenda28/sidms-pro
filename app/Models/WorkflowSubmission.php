<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorkflowSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'file_id', 'workflow_id', 'current_step_id', 'status', 'submitted_by'
    ];

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function currentStep()
    {
        return $this->belongsTo(WorkflowStep::class, 'current_step_id');
    }

    public function submittedBy()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}