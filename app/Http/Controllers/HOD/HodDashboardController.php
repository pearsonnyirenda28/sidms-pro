<?php

namespace App\Http\Controllers\HOD;

use App\Http\Controllers\Controller;
use App\Models\MeterReading;
use App\Models\PoliceIncident;
use App\Models\OcrDocument;
use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HodDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:hod']);
    }

    public function index()
    {
        $user = auth()->user();
        $deptId = $user->department_id;

        $stats = Cache::remember("hod_dashboard_{$deptId}", 60, function () use ($deptId) {
            return [
                'staff_count'       => User::where('department_id', $deptId)->active()->count(),
                'pending_readings'  => MeterReading::where('department_id', $deptId)->where('status', 'pending')->count(),
                'open_incidents'    => PoliceIncident::where('department_id', $deptId)->whereNotIn('status', ['closed', 'resolved'])->count(),
                'pending_docs'      => OcrDocument::where('department_id', $deptId)->where('ocr_status', 'pending')->count(),
                'pending_workflows' => ApprovalWorkflow::where('department_id', $deptId)->whereNotIn('status', ['completed', 'rejected'])->count(),
                'this_month_readings' => MeterReading::where('department_id', $deptId)
                    ->whereMonth('reading_date', now()->month)->count(),
            ];
        });

        $recentReadings = MeterReading::where('department_id', $deptId)
            ->with('reader')->latest('reading_date')->limit(10)->get();

        $recentIncidents = PoliceIncident::where('department_id', $deptId)
            ->with('officer')->latest()->limit(10)->get();

        $pendingApprovals = ApprovalWorkflow::where('department_id', $deptId)
            ->where('status', 'hod_review')
            ->with('submittedBy')->latest()->limit(10)->get();

        $staff = User::where('department_id', $deptId)->with('roles')->active()->get();

        return view('hod.dashboard', compact('stats', 'recentReadings', 'recentIncidents', 'pendingApprovals', 'staff'));
    }

    public function approveWorkflow(ApprovalWorkflow $workflow, Request $request)
    {
        if ($workflow->department_id !== auth()->user()->department_id) {
            abort(403);
        }

        $request->validate([
            'decision' => 'required|in:approved,rejected,returned',
            'comments' => 'nullable|string',
        ]);

        $workflow->approvals()->create([
            'approver_id' => auth()->id(),
            'stage'       => 'hod_review',
            'decision'    => $request->decision,
            'comments'    => $request->comments,
            'decided_at'  => now(),
        ]);

        $newStatus = $request->decision === 'approved' ? 'boss_review' : $request->decision;
        $workflow->update(['status' => $newStatus, 'current_stage' => $newStatus]);

        activity('hod')->causedBy(auth()->user())->performedOn($workflow)
            ->log("Workflow {$request->decision} at HOD stage: {$workflow->title}");

        return response()->json(['message' => "Workflow {$request->decision} successfully."]);
    }
}
