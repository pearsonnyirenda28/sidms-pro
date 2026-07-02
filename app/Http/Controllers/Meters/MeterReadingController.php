<?php
namespace App\Http\Controllers\Meters;

use App\Http\Controllers\Controller;
use App\Models\MeterReading;
use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MeterReadingController extends Controller
{
    public function __construct() { $this->middleware(['auth','permission:view_meters|manage_meters']); }

    public function index(Request $request)
    {
        $user = auth()->user();
        $readings = MeterReading::with(['department','reader'])
            ->when(!$user->canAccessDepartment(0), fn($q) => $q->where('department_id',$user->department_id))
            ->when($request->status, fn($q) => $q->where('status',$request->status))
            ->latest('reading_date')->paginate(25);
        return Inertia::render('Meters/Index', ['readings'=>$readings,'filters'=>$request->only(['status'])]);
    }

    public function create()
    {
        return Inertia::render('Meters/Create', [
            'departments' => Department::where('is_active',true)->get(['id','name']),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'meter_number'   =>'required|string|max:60',
            'customer_name'  =>'required|string',
            'address'        =>'required|string',
            'department_id'  =>'required|exists:departments,id',
            'previous_reading'=>'required|numeric|min:0',
            'current_reading' =>'required|numeric|min:0|gte:previous_reading',
            'reading_date'   =>'required|date',
            'billing_period' =>'required|string',
        ]);
        $v['reader_id'] = auth()->id();
        $v['status']    = 'pending';
        $v['consumption']= $v['current_reading'] - $v['previous_reading'];
        $v['amount_due'] = $v['consumption'] * config('billing.rate',2.50);
        MeterReading::create($v);
        return redirect()->route('meters.index')->with('success','Meter reading submitted.');
    }

    public function show(MeterReading $meterReading)
    {
        return Inertia::render('Meters/Show', ['reading'=>$meterReading->load(['department','reader','approvedBy'])]);
    }

    public function approve(MeterReading $meterReading)
    {
        $meterReading->update(['status'=>'approved','approved_by'=>auth()->id()]);
        return response()->json(['message'=>'Reading approved.']);
    }

    public function export(Request $request)
    {
        $readings = MeterReading::with('department')
            ->when($request->billing_period, fn($q)=>$q->where('billing_period',$request->billing_period))->get();
        $csv = "Meter,Customer,Address,Department,Prev,Curr,Consumption,Amount,Date,Status\n";
        foreach ($readings as $r)
            $csv .= "{$r->meter_number},{$r->customer_name},{$r->address},{$r->department?->name},{$r->previous_reading},{$r->current_reading},{$r->consumption},{$r->amount_due},{$r->reading_date},{$r->status}\n";
        return response($csv)->header('Content-Type','text/csv')
            ->header('Content-Disposition','attachment; filename="meters_'.date('Y-m-d').'.csv"');
    }
}
