<?php
namespace App\Services;

use App\Events\DocumentModified;
use App\Events\NewSystemNotification;
use App\Models\OcrDocument;
use App\Models\SystemNotification;
use App\Models\User;

class NotificationService
{
    public function documentModified(OcrDocument $doc, User $editor, string $action, string $desc): void
    {
        $recipients = User::active()->where(function ($q) use ($doc) {
            $q->where('department_id', $doc->department_id)
              ->orWhere('is_super_user', true)
              ->orWhereHas('roles', fn($r) => $r->whereIn('name', ['executive_boss','auditor']));
        })->where('id', '!=', $editor->id)->get();

        foreach ($recipients as $u) {
            $n = SystemNotification::create([
                'user_id'=>$u->id,'triggered_by'=>$editor->id,
                'type'=>'document_'.$action,
                'title'=>"📄 Document {$action}: {$doc->original_filename}",
                'body'=>$desc,'data'=>['document_id'=>$doc->id,'action'=>$action],
                'url'=>"/ocr/{$doc->id}",'icon'=>$action==='alerted'?'alert-triangle':'file-edit',
                'severity'=>$action==='alerted'?'danger':'warning',
            ]);
            event(new NewSystemNotification($n));
        }
        event(new DocumentModified($doc, $editor, $action, $desc));
    }

    public function sendToUser(User $user, string $type, string $title, string $body='', array $data=[], string $severity='info', ?string $url=null): SystemNotification
    {
        $n = SystemNotification::create([
            'user_id'=>$user->id,'type'=>$type,'title'=>$title,'body'=>$body,
            'data'=>$data,'url'=>$url,'icon'=>$this->icon($severity),'severity'=>$severity,
        ]);
        event(new NewSystemNotification($n));
        return $n;
    }

    public function broadcastGlobal(string $type, string $title, string $body='', string $severity='info', ?User $by=null): void
    {
        User::active()->chunk(100, function ($chunk) use ($type,$title,$body,$severity,$by) {
            foreach ($chunk as $u) {
                $n = SystemNotification::create([
                    'user_id'=>$u->id,'triggered_by'=>$by?->id,'type'=>$type,
                    'title'=>$title,'body'=>$body,'icon'=>$this->icon($severity),'severity'=>$severity,
                ]);
                event(new NewSystemNotification($n));
            }
        });
    }

    private function icon(string $s): string
    {
        return ['danger'=>'alert-octagon','warning'=>'alert-triangle','success'=>'check-circle'][$s] ?? 'bell';
    }
}
