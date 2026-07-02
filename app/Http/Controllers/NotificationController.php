<?php
namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $notifications = SystemNotification::forUser(auth()->id())
            ->with('triggeredBy')
            ->latest()
            ->paginate(40);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount'   => SystemNotification::forUser(auth()->id())->unread()->count(),
        ]);
    }

    public function markRead(SystemNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) abort(403);
        $notification->markRead();
        return response()->json(['ok' => true]);
    }

    public function markAllRead()
    {
        SystemNotification::forUser(auth()->id())->unread()
            ->update(['is_read' => true, 'read_at' => now()]);
        return response()->json(['ok' => true]);
    }

    public function destroy(SystemNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) abort(403);
        $notification->delete();
        return response()->json(['ok' => true]);
    }

    /** API endpoint — returns unread count + recent for bell badge */
    public function live()
    {
        $recent = SystemNotification::forUser(auth()->id())
            ->latest()->limit(10)->get(['id','type','title','severity','is_read','created_at','url']);
        return response()->json([
            'unread_count' => SystemNotification::forUser(auth()->id())->unread()->count(),
            'recent'       => $recent,
        ]);
    }
}
