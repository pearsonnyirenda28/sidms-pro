<?php

namespace App\Notifications;

use App\Models\File;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class FileSharedNotification extends Notification
{
    use Queueable;

    protected $file;
    protected $sharedBy;

    public function __construct(File $file, User $sharedBy)
    {
        $this->file = $file;
        $this->sharedBy = $sharedBy;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $url = route('files.show', $this->file);
        return (new MailMessage)
            ->subject('File Shared with You')
            ->line("{$this->sharedBy->name} shared a file with you.")
            ->line("File: {$this->file->original_name}")
            ->action('View File', $url)
            ->line('Thank you for using SIDMS Pro!');
    }
}