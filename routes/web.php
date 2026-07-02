<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use Inertia\Inertia;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\Admin\AnalyticsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Welcome / landing page
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

// Guest authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
});

// OTP verification (optional)
Route::get('/verify-otp', [AuthController::class, 'showVerifyOTP'])->name('auth.verify-otp');
Route::post('/verify-otp', [AuthController::class, 'verifyOTP'])->name('auth.verify-otp.post');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // File management
    Route::prefix('files')->group(function () {
        // Core CRUD
        Route::get('/', [FileController::class, 'index'])->name('files.index');
        Route::get('/upload', [FileController::class, 'showUpload'])->name('files.upload');
        Route::post('/upload', [FileController::class, 'upload'])
            ->middleware('throttle:'.env('RATE_LIMIT_PER_MINUTE', 60))
            ->name('files.upload.post');
        Route::get('/search', [FileController::class, 'search'])->name('files.search');

        // Single file actions
        Route::get('/{file}/download', [FileController::class, 'download'])->name('files.download');
        Route::get('/{file}/preview', [FileController::class, 'preview'])->name('files.preview');
        Route::get('/{file}/summary', [FileController::class, 'getSummary'])->name('files.summary');
        Route::get('/{file}', [FileController::class, 'show'])->name('files.show');
        Route::delete('/{file}', [FileController::class, 'delete'])->name('files.delete');

        // AI Chat
        Route::post('/{file}/ai-chat', [FileController::class, 'aiChat'])->name('files.ai-chat');

        // Smart Search (natural language)
        Route::post('/smart-search', [FileController::class, 'smartSearch'])->name('files.smart-search');

        // Versioning
        Route::get('/{file}/versions', [FileController::class, 'versions'])->name('files.versions');

        // Public links
        Route::post('/{file}/public-link', [FileController::class, 'generatePublicLink'])->name('files.public-link');
        Route::delete('/{file}/public-link', [FileController::class, 'revokePublicLink'])->name('files.public-link.revoke');

        // Sharing
        Route::get('/{file}/share-users', [FileController::class, 'searchUsers'])->name('files.share-users');
        Route::post('/{file}/share', [FileController::class, 'share'])->name('files.share');
        Route::delete('/{file}/unshare/{user}', [FileController::class, 'unshare'])->name('files.unshare');

        // Bulk operations
        Route::post('/bulk/delete', [FileController::class, 'bulkDelete'])->name('files.bulk.delete');
        Route::post('/bulk/share', [FileController::class, 'bulkShare'])->name('files.bulk.share');
        Route::post('/bulk/category', [FileController::class, 'bulkCategory'])->name('files.bulk.category');
    });

    // Workflow routes
    Route::resource('workflows', WorkflowController::class)->only(['index', 'store']);
    Route::post('/files/{file}/submit-workflow', [WorkflowController::class, 'submit'])->name('workflows.submit');
    Route::post('/workflow-submissions/{submission}/approve', [WorkflowController::class, 'approve'])->name('workflows.approve');
    Route::post('/workflow-submissions/{submission}/reject', [WorkflowController::class, 'reject'])->name('workflows.reject');

    // Admin panel (protected by admin middleware)
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('admin.users.delete');
        Route::get('/files', [AdminController::class, 'files'])->name('admin.files');
        Route::delete('/files/{file}', [AdminController::class, 'deleteFile'])->name('admin.files.delete');
        Route::get('/logs', [AdminController::class, 'logs'])->name('admin.logs');
        Route::get('/alerts', [AdminController::class, 'alerts'])->name('admin.alerts');
        Route::post('/alerts/{alert}/read', [AdminController::class, 'markAlertRead'])->name('admin.alerts.read');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('admin.analytics');
    });
});

// Public download route (no authentication, for public links)
// Now supports both GET (show password form) and POST (verify password)
Route::match(['get', 'post'], '/s/{token}', [FileController::class, 'publicDownload'])
    ->name('files.public-download');