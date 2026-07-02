<?php
namespace App\Services;

use App\Models\OcrDocument;
use Illuminate\Support\Facades\Log;

class DocumentIntegrityService
{
    public function hashFile(string $path): string  { return hash_file('sha256', $path); }
    public function hashText(string $text): string  { return hash('sha256', $text); }

    public function recordUploadHash(OcrDocument $doc, string $path): void
    {
        $doc->update(['file_hash' => $this->hashFile($path), 'is_tampered' => false]);
    }

    public function verifyFileHash(OcrDocument $doc, string $path): bool
    {
        if (!$doc->file_hash) return true;
        $ok = $this->hashFile($path) === $doc->file_hash;
        if (!$ok) {
            $doc->update(['is_tampered' => true]);
            Log::critical("CIA-INTEGRITY: Document #{$doc->id} hash mismatch — possible tampering");
            activity('security')->performedOn($doc)->log('File integrity violation detected');
        }
        return $ok;
    }

    public function logEdit(OcrDocument $doc, int $editorId, string $action, array $changes = []): void
    {
        $row = [
            'document_id'=>$doc->id,'edited_by'=>$editorId,'action'=>$action,
            'field_changed'=>$changes['field']??null,
            'old_value'=>isset($changes['old'])?(string)$changes['old']:null,
            'new_value'=>isset($changes['new'])?(string)$changes['new']:null,
            'ip_address'=>request()->ip(),
            'user_agent'=>substr(request()->userAgent()??'',0,250),
        ];
        $row['integrity_hash'] = hash('sha256', json_encode($row).config('app.key'));
        \DB::table('document_edit_logs')->insert(array_merge($row, ['logged_at'=>now()]));

        $doc->increment('edit_count');
        if ($action === 'edit') { $doc->increment('version'); $doc->update(['last_edited_by'=>$editorId]); }
    }

    public function signedDownloadUrl(OcrDocument $doc, int $mins=15): string
    {
        return \URL::temporarySignedRoute('ocr.download', now()->addMinutes($mins), ['document'=>$doc->id]);
    }
}
