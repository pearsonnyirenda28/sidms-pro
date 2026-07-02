<?php

namespace App\Http\Controllers;

use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Models\WorkflowSubmission;
use App\Models\File;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = Workflow::with('steps')->get();
        return response()->json($workflows);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.name' => 'required|string',
            'steps.*.order' => 'required|integer',
            'steps.*.approver_role_id' => 'nullable|exists:roles,id',
        ]);

        $workflow = Workflow::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => true,
        ]);

        foreach ($request->steps as $step) {
            WorkflowStep::create([
                'workflow_id' => $workflow->id,
                'name' => $step['name'],
                'order' => $step['order'],
                'approver_role_id' => $step['approver_role_id'] ?? null,
            ]);
        }

        return response()->json($workflow, 201);
    }

    public function submit(Request $request, File $file)
    {
        $request->validate([
            'workflow_id' => 'required|exists:workflows,id',
        ]);

        $workflow = Workflow::findOrFail($request->workflow_id);
        $firstStep = $workflow->steps()->orderBy('order')->first();

        if (!$firstStep) {
            return back()->withErrors('Workflow has no steps.');
        }

        WorkflowSubmission::create([
            'file_id' => $file->id,
            'workflow_id' => $workflow->id,
            'current_step_id' => $firstStep->id,
            'status' => 'pending',
            'submitted_by' => Auth::id(),
        ]);

        return back()->with('success', 'File submitted for approval.');
    }

    public function approve(WorkflowSubmission $submission)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $step = $submission->currentStep;

        if ($step->approver_role_id && !$user->hasRole($step->approverRole->name)) {
            abort(403, 'You are not authorised to approve this step.');
        }

        $nextStep = $submission->workflow->steps()
            ->where('order', '>', $step->order)
            ->orderBy('order')
            ->first();

        if ($nextStep) {
            $submission->current_step_id = $nextStep->id;
            $submission->save();
        } else {
            $submission->status = 'approved';
            $submission->save();
        }

        return back()->with('success', 'Step approved.');
    }

    public function reject(WorkflowSubmission $submission)
    {
        $submission->status = 'rejected';
        $submission->save();
        return back()->with('success', 'Workflow rejected.');
    }
}