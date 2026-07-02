<?php
namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    public function __construct() { $this->middleware(['auth','permission:manage_departments|view_departments']); }

    public function index()
    {
        return Inertia::render('Departments/Index', [
            'departments' => Department::with(['hod','users'])->withCount('users')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name'=>'required|string|unique:departments','code'=>'required|string|unique:departments|max:20',
            'description'=>'nullable|string','color'=>'nullable|string|max:7',
            'hod_id'=>'nullable|exists:users,id','boss_id'=>'nullable|exists:users,id',
        ]);
        $dept = Department::create($v);
        activity()->causedBy(auth()->user())->performedOn($dept)->log("Department created: {$dept->name}");
        return back()->with('success', "Department {$dept->name} created.");
    }

    public function update(Request $request, Department $department)
    {
        $v = $request->validate([
            'name'=>"required|string|unique:departments,name,{$department->id}",
            'description'=>'nullable|string','color'=>'nullable|string|max:7',
            'hod_id'=>'nullable|exists:users,id','boss_id'=>'nullable|exists:users,id',
            'is_active'=>'boolean',
        ]);
        $department->update($v);
        return back()->with('success', "Department updated.");
    }

    public function show(Department $department)
    {
        $department->load(['hod','boss','users.roles']);
        return Inertia::render('Departments/Show', ['department' => $department]);
    }
}
