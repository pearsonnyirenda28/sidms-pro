<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class SuperUserManagementController extends Controller
{
    public function __construct() { $this->middleware(['auth','super.user']); }

    public function index(Request $request)
    {
        $users = User::with(['departmentModel','roles'])
            ->when($request->search, fn($q) => $q->where('full_name','LIKE',"%{$request->search}%")
                ->orWhere('email','LIKE',"%{$request->search}%"))
            ->when($request->department_id, fn($q) => $q->where('department_id',$request->department_id))
            ->orderByDesc('role_level')->paginate(25);
        return Inertia::render('SuperAdmin/Users/Index', [
            'users'       => $users,
            'departments' => Department::all(['id','name']),
            'roles'       => Role::all(['id','name']),
            'filters'     => $request->only(['search','department_id']),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'full_name'     => 'required|string|max:255',
            'username'      => 'required|string|unique:users|max:50',
            'email'         => 'required|email|unique:users',
            'password'      => 'required|string|min:8|confirmed',
            'department_id' => 'nullable|exists:departments,id',
            'role'          => 'required|exists:roles,name',
            'job_title'     => 'nullable|string',
            'phone'         => 'nullable|string',
            'is_super_user' => 'boolean',
        ]);
        $user = User::create([
            ...$v, 'name'=>$v['full_name'],
            'password'      => Hash::make($v['password']),
            'is_super_user' => $request->boolean('is_super_user'),
            'is_active'     => true,
            'role_level'    => $this->roleLevel($v['role']),
        ]);
        $user->syncRoles([$v['role']]);
        activity('super_user')->causedBy(auth()->user())->performedOn($user)->log("User created: {$user->email}");
        return back()->with('success', "User {$user->full_name} created.");
    }

    public function update(Request $request, User $user)
    {
        $v = $request->validate([
            'full_name'     => 'required|string',
            'email'         => "required|email|unique:users,email,{$user->id}",
            'department_id' => 'nullable|exists:departments,id',
            'role'          => 'required|exists:roles,name',
            'job_title'     => 'nullable|string',
            'is_super_user' => 'boolean',
            'is_active'     => 'boolean',
        ]);
        $user->update([...$v,'name'=>$v['full_name'],'role_level'=>$this->roleLevel($v['role']),
            'is_super_user'=>$request->boolean('is_super_user'),
            'is_active'=>$request->boolean('is_active',true)]);
        $user->syncRoles([$v['role']]);
        return back()->with('success', "User updated.");
    }

    public function assignPermissions(Request $request, User $user)
    {
        $request->validate(['permissions' => 'array']);
        $user->syncPermissions($request->permissions ?? []);
        return response()->json(['message' => 'Permissions updated.']);
    }

    private function roleLevel(string $role): int
    {
        return ['super_user'=>100,'executive_boss'=>70,'personal_assistant'=>60,
                'hod'=>50,'auditor'=>45,'department_staff'=>10][$role] ?? 10;
    }
}
