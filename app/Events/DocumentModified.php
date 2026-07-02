<?php
namespace App\Events;

use App\Models\OcrDocument;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentModified implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public OcrDocument $document,
        public User        $editor,
        public string      $action,
        public string      $description
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('department.' . $this->document->department_id),
            new PrivateChannel('super.global'),
        ];
    }

    public function broadcastAs(): string { return 'document.modified'; }

    public function broadcastWith(): array
    {
        return [
            'document_id'   => $this->document->id,
            'document_name' => $this->document->original_filename,
            'action'        => $this->action,
            'description'   => $this->description,
            'editor_name'   => $this->editor->full_name ?? $this->editor->name,
            'department_id' => $this->document->department_id,
            'timestamp'     => now()->toIso8601String(),
            'severity'      => $this->action === 'alerted' ? 'danger' : 'warning',
        ];
    }
}
