<?php

namespace App\Events;

use App\Models\File;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FileShared implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $file;
    public $sharedBy;
    public $sharedWith;

    public function __construct(File $file, User $sharedBy, User $sharedWith)
    {
        $this->file = $file;
        $this->sharedBy = $sharedBy;
        $this->sharedWith = $sharedWith;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('user.' . $this->sharedWith->id);
    }

    public function broadcastAs()
    {
        return 'file-shared';
    }

    public function broadcastWith()
    {
        return [
            'file_id' => $this->file->id,
            'file_name' => $this->file->original_name,
            'shared_by' => $this->sharedBy->name,
            'message' => "{$this->sharedBy->name} shared a file with you: {$this->file->original_name}",
        ];
    }
}