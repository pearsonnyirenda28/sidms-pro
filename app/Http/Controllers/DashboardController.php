<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\File;
use App\Models\User;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends BaseController
{
    public function index(): Response
    {
        $user = Auth::user();

        $stats = [
            'total_files' => File::where('uploaded_by', $user->id)->count(),
            'total_size' => File::where('uploaded_by', $user->id)->sum('file_size'),
            'shared_files' => File::where('uploaded_by', $user->id)->where('is_public', true)->count(),
            'access_today' => AccessLog::whereHas('file', fn ($q) => $q->where('uploaded_by', $user->id))
                ->whereDate('created_at', today())->count(),
        ];

        $recentFiles = File::where('uploaded_by', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard/Index', [
            'stats' => $stats,
            'recentFiles' => $recentFiles,
        ]);
    }
}