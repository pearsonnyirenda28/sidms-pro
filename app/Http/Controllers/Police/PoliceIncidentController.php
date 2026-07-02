<?php
namespace App\Http\Controllers\Police;

use App\Http\Controllers\Controller;
use App\Models\PoliceIncident;
use App\Models\PoliceEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PoliceIncidentController extends Controller
{
    public function __construct() { $this->middleware(['auth','permission:view_police|manage_police']); }

    public function index(Request $request)
    {
        $user = auth()->user();
        $incidents = PoliceIncident::with(['officer','department'])
            ->when(!$user->isSuperUser() && !$user->hasRole(['executive_boss','auditor']),
                fn($q) => $q->where('department_id',$user->department_id))
            ->when(!$user->hasPermissionTo('view_confidential_incidents'), fn($q)=>$q->where('is_confidential',false))
            ->when($request->status, fn($q)=>$q->where('status',$request->status))
            ->when($request->priority, fn($q)=>$q->where('priority',$request->priority))
            ->latest()->paginate(20);
        return Inertia::render('Police/Index', ['incidents'=>$incidents,'filters'=>$request->only(['status','priority'])]);
    }

    public function create() { return Inertia::render('Police/Create'); }

    public function store(Request $request)
    {
        $v = $request->validate([
            'title'         =>'required|string|max:255',
            'description'   =>'required|string',
            'incident_type' =>'required|string',
            'location'      =>'required|string',
            'incident_date' =>'required|date',
            'priority'      =>'required|in:low,medium,high,critical',
            'is_confidential'=>'boolean',
        ]);
        $v['department_id'] = auth()->user()->department_id;
        $v['officer_id']    = auth()->id();
        $v['status']        = 'open';
        $incident = PoliceIncident::create($v);
        if ($request->hasFile('evidence_files')) {
            foreach ($request->file('evidence_files') as $file) {
                $path = $file->store('evidence/'.$incident->id,'local');
                PoliceEvidence::create([
                    'incident_id'=>$incident->id,'file_path'=>$path,
                    'file_name'=>$file->getClientOriginalName(),'file_type'=>$file->getMimeType(),
                    'uploaded_by'=>auth()->id(),
                ]);
            }
        }
        return redirect()->route('police.show',$incident)->with('success',"Incident {$incident->incident_number} created.");
    }

    public function show(PoliceIncident $policeIncident)
    {
        if ($policeIncident->is_confidential && !auth()->user()->hasPermissionTo('view_confidential_incidents')) abort(403);
        return Inertia::render('Police/Show', ['incident'=>$policeIncident->load(['officer','department','evidence','assignedTo'])]);
    }

    public function updateStatus(Request $request, PoliceIncident $policeIncident)
    {
        $request->validate(['status'=>'required|in:open,investigating,pending_review,resolved,closed']);
        $policeIncident->update([
            'status'=>$request->status,
            'closed_at'=>in_array($request->status,['closed','resolved'])?now():null,
        ]);
        return response()->json(['message'=>'Status updated.']);
    }

    public function approve(PoliceIncident $policeIncident)
    {
        $policeIncident->update(['approved_by'=>auth()->id()]);
        return response()->json(['message'=>'Incident approved.']);
    }
}
