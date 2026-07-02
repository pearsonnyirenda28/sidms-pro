<?php
namespace App\Http\Controllers\Meetings;

use App\Http\Controllers\Controller;
use App\Events\MeetingStarted;
use App\Models\BoardMeeting;
use App\Models\Department;
use App\Models\User;
use App\Models\MeetingAttendee;
use App\Models\MeetingMinute;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BoardMeetingController extends Controller
{
    public function __construct(private NotificationService $notifications)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = auth()->user();
        $meetings = BoardMeeting::with(['creator','department'])
            ->when(!$user->isSuperUser(), fn($q) => $q->where(fn($i) =>
                $i->where('is_global', true)
                  ->orWhere('department_id', $user->department_id)
                  ->orWhere('created_by', $user->id)
            ))
            ->orderByDesc('scheduled_at')
            ->paginate(20);

        return Inertia::render('Meetings/Index', [
            'meetings'  => $meetings,
            'canCreate' => $user->hasRole(['super_user','executive_boss','hod','personal_assistant']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Meetings/Create', [
            'departments' => Department::where('is_active',true)->get(['id','name','code']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'agenda'           => 'nullable|string',
            'department_id'    => 'nullable|exists:departments,id',
            'is_global'        => 'boolean',
            'scheduled_at'     => 'required|date|after:now',
            'invited_roles'    => 'nullable|array',
            'require_password' => 'boolean',
            'meeting_password' => 'nullable|string|min:4',
            'waiting_room'     => 'boolean',
        ]);

        $meeting = BoardMeeting::create(array_merge($data, [
            'created_by' => auth()->id(),
            'status'     => 'scheduled',
        ]));

        if (!empty($data['invited_roles'])) {
            User::active()
                ->whereHas('roles', fn($r) => $r->whereIn('name', $data['invited_roles']))
                ->each(function ($u) use ($meeting) {
                    MeetingAttendee::firstOrCreate(
                        ['meeting_id' => $meeting->id, 'user_id' => $u->id],
                        ['status' => 'invited']
                    );
                    $this->notifications->sendToUser(
                        $u, 'meeting_invitation',
                        "📅 You are invited: {$meeting->title}",
                        "Scheduled " . $meeting->scheduled_at->format('D d M Y H:i'),
                        ['meeting_id' => $meeting->id], 'info', "/meetings/{$meeting->id}"
                    );
                });
        }

        return redirect()->route('meetings.show', $meeting);
    }

    public function show(BoardMeeting $meeting)
    {
        $meeting->load(['creator','department','attendees.user','minutes.recorder']);
        return Inertia::render('Meetings/Show', [
            'meeting'   => $meeting,
            'canManage' => auth()->user()->isSuperUser() || $meeting->created_by === auth()->id(),
        ]);
    }

    public function startRoom(BoardMeeting $meeting)
    {
        if (!auth()->user()->isSuperUser() && $meeting->created_by !== auth()->id()) abort(403);
        $meeting->update(['status' => 'live', 'started_at' => now()]);
        event(new MeetingStarted($meeting));
        return $this->roomResponse($meeting);
    }

    public function joinRoom(BoardMeeting $meeting)
    {
        if (!$meeting->isLive() && !auth()->user()->isSuperUser())
            return back()->with('error', 'This meeting has not started yet.');

        MeetingAttendee::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => auth()->id()],
            ['status' => 'attended', 'joined_at' => now()]
        );
        return $this->roomResponse($meeting);
    }

    private function roomResponse(BoardMeeting $meeting)
    {
        return Inertia::render('Meetings/Room', [
            'meeting'     => $meeting->fresh(['creator']),
            'jitsiServer' => rtrim(config('app.jitsi_server', 'https://meet.jit.si'), '/'),
            'userName'    => auth()->user()->full_name ?? auth()->user()->name,
            'userEmail'   => auth()->user()->email,
        ]);
    }

    public function endMeeting(BoardMeeting $meeting)
    {
        if (!auth()->user()->isSuperUser() && $meeting->created_by !== auth()->id()) abort(403);
        $duration = (int) ($meeting->started_at ? $meeting->started_at->diffInMinutes(now()) : 0);
        $meeting->update(['status' => 'ended', 'ended_at' => now(), 'duration_minutes' => $duration]);
        MeetingAttendee::where('meeting_id', $meeting->id)
            ->where('status', 'attended')->whereNull('left_at')->update(['left_at' => now()]);
        return response()->json(['message' => 'Meeting ended.', 'duration' => $duration]);
    }

    public function saveMinutes(Request $request, BoardMeeting $meeting)
    {
        $data = $request->validate([
            'content'      => 'required|string',
            'action_items' => 'nullable|array',
            'decisions'    => 'nullable|array',
        ]);
        MeetingMinute::updateOrCreate(
            ['meeting_id' => $meeting->id, 'recorded_by' => auth()->id()],
            $data
        );
        return response()->json(['message' => 'Minutes saved.']);
    }
}
