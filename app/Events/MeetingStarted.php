<?php
namespace App\Events;

use App\Models\BoardMeeting;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MeetingStarted implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public BoardMeeting $meeting) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('super.global')];
        if ($this->meeting->is_global)
            $channels[] = new Channel('meetings.public');
        elseif ($this->meeting->department_id)
            $channels[] = new PrivateChannel('department.' . $this->meeting->department_id);
        return $channels;
    }

    public function broadcastAs(): string { return 'meeting.started'; }

    public function broadcastWith(): array
    {
        return [
            'meeting_id' => $this->meeting->id,
            'title'      => $this->meeting->title,
            'room_url'   => $this->meeting->jitsiRoom(),
            'host'       => $this->meeting->creator->full_name ?? '',
            'started_at' => now()->toIso8601String(),
        ];
    }
}
