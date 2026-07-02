<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Department;
use App\Models\OcrDocument;
use App\Models\ApprovalWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class SuperDashboardController extends Controller
{
    public function __construct() { $this->middleware(['auth','super.user']); }

    public function index()
    {
        $stats = Cache::remember('super_dash', 60, fn() => [
            'total_users'      => User::count(),
            'active_users'     => User::where('is_active', true)->count(),
            'total_departments'=> Department::count(),
            'pending_approvals'=> ApprovalWorkflow::whereNotIn('status',['completed','rejected'])->count(),
            'total_documents'  => OcrDocument::count(),
            'pending_ocr'      => OcrDocument::where('ocr_status','pending')->count(),
            'failed_ocr'       => OcrDocument::where('ocr_status','failed')->count(),
            'tampered_docs'    => OcrDocument::where('is_tampered',true)->count(),
        ]);

        $departmentStats = Department::withCount('users')->get()
            ->map(fn($d) => ['id'=>$d->id,'name'=>$d->name,'code'=>$d->code,'users_count'=>$d->users_count]);

        $recentActivity = \Spatie\Activitylog\Models\Activity::with('causer')
            ->latest()->limit(25)->get();

        $loginActivity = User::whereNotNull('last_login_at')
            ->orderByDesc('last_login_at')->limit(15)
            ->get(['id','full_name','email','last_login_at','last_login_ip']);

        return Inertia::render('SuperAdmin/Dashboard', compact('stats','departmentStats','recentActivity','loginActivity'));
    }

    public function auditLogs(Request $request)
    {
        $logs = \Spatie\Activitylog\Models\Activity::with('causer')
            ->when($request->search, fn($q) => $q->where('description','LIKE',"%{$request->search}%"))
            ->when($request->from, fn($q) => $q->whereDate('created_at','>=',$request->from))
            ->when($request->to,   fn($q) => $q->whereDate('created_at','<=',$request->to))
            ->latest()->paginate(50);
        return Inertia::render('SuperAdmin/AuditLogs', compact('logs'));
    }

    public function systemHealth()
    {
        $health = [
            'database' => $this->dbHealth(),
            'storage'  => $this->storageHealth(),
            'ocr'      => $this->ocrHealth(),
            'queue'    => $this->queueHealth(),
            'integrity'=> ['tampered_docs' => OcrDocument::where('is_tampered',true)->count()],
        ];
        return Inertia::render('SuperAdmin/SystemHealth', compact('health'));
    }

    public function forceLogout(Request $request, User $user)
    {
        $user->update(['force_logout_at' => now()]);
        $user->tokens()->delete();
        \DB::table('sessions')->where('user_id', $user->id)->delete();
        activity('super_user')->causedBy(auth()->user())->performedOn($user)->log("Force logout applied");
        return response()->json(['message' => "User {$user->full_name} force-logged out."]);
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activated' : 'deactivated';
        activity('super_user')->causedBy(auth()->user())->performedOn($user)->log("Account {$status}");
        return response()->json(['message' => "User {$status}.", 'is_active' => $user->is_active]);
    }

    public function toggleDepartmentStatus(Request $request, Department $department)
    {
        $department->update(['is_active' => !$department->is_active]);
        $status = $department->is_active ? 'reactivated' : 'frozen';
        activity('super_user')->causedBy(auth()->user())->performedOn($department)->log("Department {$status}");
        return response()->json(['message' => "Department {$status}.", 'is_active' => $department->is_active]);
    }

    public function resetOtp(Request $request, User $user)
    {
        cache()->forget("otp:{$user->id}");
        $user->update(['otp_enabled' => false]);
        activity('super_user')->causedBy(auth()->user())->performedOn($user)->log("OTP reset");
        return response()->json(['message' => "OTP reset for {$user->full_name}."]);
    }

    private function dbHealth(): array
    {
        try { \DB::select('SELECT 1'); return ['status'=>'healthy','message'=>'OK']; }
        catch (\Throwable $e) { return ['status'=>'error','message'=>$e->getMessage()]; }
    }
    private function storageHealth(): array
    {
        $free = disk_free_space(storage_path());
        $total = disk_total_space(storage_path());
        $used = round((1-$free/$total)*100, 1);
        return ['status'=>$used<90?'healthy':'warning','used_percent'=>$used,'free_gb'=>round($free/1073741824,2)];
    }
    private function ocrHealth(): array
    {
        exec('tesseract --version 2>&1', $out, $code);
        return ['status'=>$code===0?'available':'unavailable','version'=>$out[0]??'Not installed'];
    }
    private function queueHealth(): array
    {
        $pending = \DB::table('jobs')->count();
        $failed  = \DB::table('failed_jobs')->count();
        return ['status'=>$failed>10?'warning':'healthy','pending'=>$pending,'failed'=>$failed];
    }
}
