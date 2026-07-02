<?php
namespace App\Events;

use App\Models\SystemNotification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewSystemNotification implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public SystemNotification $notification) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.' . $this->notification->user_id)];
    }

    public function broadcastAs(): string { return 'notification.new'; }

    public function broadcastWith(): array
    {
        return [
            'id'        => $this->notification->id,
            'type'      => $this->notification->type,
            'title'     => $this->notification->title,
            'body'      => $this->notification->body,
            'severity'  => $this->notification->severity,
            'icon'      => $this->notification->icon,
            'url'       => $this->notification->url,
            'timestamp' => $this->notification->created_at?->toIso8601String(),
        ];
    }
}
