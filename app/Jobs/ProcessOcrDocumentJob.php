<?php
namespace App\Jobs;

use App\Models\OcrDocument;
use App\Services\OCR\OcrService;
use App\Services\DocumentIntegrityService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessOcrDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 180;
    public int $backoff = 30;

    public function __construct(public OcrDocument $document) {}

    public function handle(OcrService $ocr, DocumentIntegrityService $integrity): void
    {
        Log::info("OCR processing doc #{$this->document->id}");
        $ok = $ocr->process($this->document);
        if ($ok && $this->document->fresh()->extracted_text) {
            $text    = $this->document->fresh()->extracted_text;
            $summary = $ocr->generateSummary($text);
            $this->document->update([
                'ai_summary'          => $summary,
                'extracted_text_hash' => $integrity->hashText($text), // CIA-I
            ]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error("OCR failed doc #{$this->document->id}: " . $e->getMessage());
        $this->document->update(['ocr_status' => 'failed']);
    }
}
