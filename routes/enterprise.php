<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuperAdmin\SuperDashboardController;
use App\Http\Controllers\SuperAdmin\SuperUserManagementController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\OcrDocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Meetings\BoardMeetingController;
use App\Http\Controllers\Meters\MeterReadingController;
use App\Http\Controllers\Police\PoliceIncidentController;

/*
|--------------------------------------------------------------------------
| SIDMS-PRO v2 — Enterprise Routes
| CIA Triad: all routes are auth-gated; sensitive routes have permission checks
|--------------------------------------------------------------------------
*/

// ── Smart home redirect based on role ──────────────────────────────────────
Route::get('/home', fn() => redirect(auth()->user()->getDashboardRoute()))
    ->middleware('auth')->name('home');

// ── SUPER USER ─────────────────────────────────────────────────────────────
Route::prefix('super')->name('super.')->middleware(['auth','super.user'])->group(function () {
    Route::get('/dashboard',             [SuperDashboardController::class, 'index'])->name('dashboard');
    Route::get('/audit-logs',            [SuperDashboardController::class, 'auditLogs'])->name('audit-logs');
    Route::get('/system-health',         [SuperDashboardController::class, 'systemHealth'])->name('system-health');

    // Emergency controls
    Route::post('/users/{user}/force-logout',       [SuperDashboardController::class, 'forceLogout'])->name('users.force-logout');
    Route::post('/users/{user}/toggle-status',      [SuperDashboardController::class, 'toggleUserStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/reset-otp',          [SuperDashboardController::class, 'resetOtp'])->name('users.reset-otp');
    Route::post('/departments/{department}/toggle',  [SuperDashboardController::class, 'toggleDepartmentStatus'])->name('departments.toggle');

    // User Management
    Route::resource('users', SuperUserManagementController::class)->except(['destroy']);
    Route::post('/users/{user}/permissions', [SuperUserManagementController::class, 'assignPermissions'])->name('users.permissions');
});

// ── DEPARTMENTS ────────────────────────────────────────────────────────────
Route::resource('departments', DepartmentController::class)
    ->middleware(['auth','permission:manage_departments|view_departments']);

// ── OCR DOCUMENTS ─────────────────────────────────────────────────────────
Route::prefix('ocr')->name('ocr.')->middleware(['auth','permission:view_ocr_documents|upload_ocr_documents'])->group(function () {
    Route::get('/',                         [OcrDocumentController::class, 'index'])->name('index');
    Route::post('/upload',                  [OcrDocumentController::class, 'upload'])->name('upload');
    Route::get('/{document}',               [OcrDocumentController::class, 'show'])->name('show');
    Route::put('/{document}',               [OcrDocumentController::class, 'update'])->name('update');
    Route::post('/{document}/alert',        [OcrDocumentController::class, 'alert'])->name('alert');
    Route::post('/{document}/toggle-privacy',[OcrDocumentController::class,'togglePrivacy'])->name('toggle-privacy');
    Route::post('/{document}/toggle-print', [OcrDocumentController::class, 'togglePrint'])->name('toggle-print');
    Route::get('/{document}/signed-url',    [OcrDocumentController::class, 'getSignedUrl'])->name('signed-url');
    Route::get('/{document}/download',      [OcrDocumentController::class, 'download'])->name('download');
    Route::post('/{document}/reprocess',    [OcrDocumentController::class, 'reprocess'])->name('reprocess');
    Route::delete('/{document}',            [OcrDocumentController::class, 'destroy'])->name('destroy');
});

// ── NOTIFICATIONS ─────────────────────────────────────────────────────────
Route::prefix('notifications')->name('notifications.')->middleware('auth')->group(function () {
    Route::get('/',                             [NotificationController::class, 'index'])->name('index');
    Route::get('/live',                         [NotificationController::class, 'live'])->name('live');
    Route::post('/{notification}/read',         [NotificationController::class, 'markRead'])->name('read');
    Route::post('/read-all',                    [NotificationController::class, 'markAllRead'])->name('read-all');
    Route::delete('/{notification}',            [NotificationController::class, 'destroy'])->name('destroy');
});

// ── BOARD MEETINGS ─────────────────────────────────────────────────────────
Route::prefix('meetings')->name('meetings.')->middleware('auth')->group(function () {
    Route::get('/',                       [BoardMeetingController::class, 'index'])->name('index');
    Route::get('/create',                 [BoardMeetingController::class, 'create'])->name('create');
    Route::post('/',                      [BoardMeetingController::class, 'store'])->name('store');
    Route::get('/{meeting}',              [BoardMeetingController::class, 'show'])->name('show');
    Route::post('/{meeting}/start',       [BoardMeetingController::class, 'startRoom'])->name('start');
    Route::post('/{meeting}/join',        [BoardMeetingController::class, 'joinRoom'])->name('join');
    Route::post('/{meeting}/end',         [BoardMeetingController::class, 'endMeeting'])->name('end');
    Route::post('/{meeting}/minutes',     [BoardMeetingController::class, 'saveMinutes'])->name('minutes');
    Route::get('/{meeting}/room',         [BoardMeetingController::class, 'joinRoom'])->name('room');
});

// ── METER READINGS ─────────────────────────────────────────────────────────
Route::prefix('meters')->name('meters.')->middleware(['auth','permission:view_meters|manage_meters'])->group(function () {
    Route::get('/',                    [MeterReadingController::class, 'index'])->name('index');
    Route::get('/create',              [MeterReadingController::class, 'create'])->name('create');
    Route::post('/',                   [MeterReadingController::class, 'store'])->name('store');
    Route::get('/{meterReading}',      [MeterReadingController::class, 'show'])->name('show');
    Route::post('/{meterReading}/approve', [MeterReadingController::class, 'approve'])->name('approve');
    Route::get('/export/csv',          [MeterReadingController::class, 'export'])->name('export');
});

// ── POLICE INCIDENTS ───────────────────────────────────────────────────────
Route::prefix('police')->name('police.')->middleware(['auth','permission:view_police|manage_police'])->group(function () {
    Route::get('/',                         [PoliceIncidentController::class, 'index'])->name('index');
    Route::get('/create',                   [PoliceIncidentController::class, 'create'])->name('create');
    Route::post('/',                        [PoliceIncidentController::class, 'store'])->name('store');
    Route::get('/{policeIncident}',         [PoliceIncidentController::class, 'show'])->name('show');
    Route::patch('/{policeIncident}/status',[PoliceIncidentController::class, 'updateStatus'])->name('status');
    Route::post('/{policeIncident}/approve',[PoliceIncidentController::class, 'approve'])->name('approve');
});
