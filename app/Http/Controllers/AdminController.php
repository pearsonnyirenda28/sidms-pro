<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\File;
use App\Models\AuditLog;
use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AdminController extends Controller
{
    // Admin dashboard with statistics
    public function dashboard()
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_files' => File::count(),
            'total_storage' => File::sum('file_size'),
            'shared_files' => File::where('is_public', true)->count(),
            'today_access' => \App\Models\AccessLog::whereDate('created_at', today())->count(),
        ];

        $recentUsers = User::latest()->limit(10)->get();
        $recentFiles = File::with('uploader')->latest()->limit(10)->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'recentUsers' => $recentUsers,
            'recentFiles' => $recentFiles,
        ]);
    }

    // List all users with pagination and roles
    public function users()
    {
        $users = User::with('roles')->paginate(15);
        // Attach a single role name for simplicity
        $users->getCollection()->transform(function ($user) {
            $user->role_name = $user->roles->first()?->name ?? 'user';
            return $user;
        });
        return Inertia::render('Admin/Users', ['users' => $users]);
    }

    // Update user permissions (admin, active, role)
    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
            'role' => 'nullable|string|in:admin,hod,user',
        ]);

        if ($request->has('name')) $user->name = $request->name;
        if ($request->has('email')) $user->email = $request->email;
        if ($request->has('is_active')) $user->is_active = $request->is_active;
        if ($request->has('is_admin')) $user->is_admin = $request->is_admin;
        $user->save();

        if ($request->filled('role')) {
            // Remove all existing roles and assign the new one
            $user->syncRoles([$request->role]);
        }

        return back()->with('success', 'User updated successfully.');
    }

    // Delete a user (prevent self-deletion)
    public function deleteUser(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        $user->delete();
        return back()->with('success', 'User deleted.');
    }

    // List all files (admin view)
    public function files()
    {
        $files = File::with('uploader')->latest()->paginate(20);
        return Inertia::render('Admin/Files', ['files' => $files]);
    }

    // Admin delete any file
    public function deleteFile(File $file)
    {
        $file->delete();
        return back()->with('success', 'File deleted.');
    }

    // View audit logs
    public function logs()
    {
        $logs = AuditLog::with('user')->latest()->paginate(30);
        return Inertia::render('Admin/Logs', ['logs' => $logs]);
    }

    // View system alerts
    public function alerts()
    {
        $alerts = Alert::with('user')->latest()->paginate(20);
        return Inertia::render('Admin/Alerts', ['alerts' => $alerts]);
    }

    // Mark an alert as read
    public function markAlertRead(Alert $alert)
    {
        $alert->markAsRead();
        return back()->with('success', 'Alert marked as read.');
    }
}