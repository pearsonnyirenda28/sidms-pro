<?php

namespace App\Jobs;

use App\Models\File;
use App\Services\AIService;
use App\Services\EncryptionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProcessDocumentAI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    protected File $file;

    public function __construct(File $file)
    {
        $this->file = $file;
    }

    public function handle(AIService $aiService, EncryptionService $encryptionService)
    {
        try {
            $text = $this->extractText($encryptionService);
            if (strlen($text) < 50) {
                Log::info("File {$this->file->id} has insufficient text for AI processing.");
                return;
            }

            // Generate summary
            $summary = $aiService->summarizeDocument($text);
            $this->file->ai_summary = $summary;

            // Recommend category
            $category = $aiService->recommendCategory($text);
            if ($category && $category !== 'other' && empty($this->file->category)) {
                $this->file->category = $category;
            }

            // Generate tags
            $tags = $aiService->generateTags($text);
            if (!empty($tags)) {
                $this->file->ai_tags = $tags;
            }

            $this->file->save();
            Log::info("AI processing completed for file {$this->file->id}");
        } catch (\Exception $e) {
            Log::error("AI job failed for file {$this->file->id}: " . $e->getMessage());
            $this->fail($e);
        }
    }

    private function extractText(EncryptionService $encryptionService): string
    {
        $tempPath = storage_path('app/temp_' . Str::uuid());
        $encryptionService->decryptFile(
            $this->file->encrypted_name,
            $tempPath,
            $this->file->encryption_iv,
            $this->file->encryption_auth_tag
        );

        $extension = strtolower(pathinfo($this->file->original_name, PATHINFO_EXTENSION));
        $content = '';

        if ($extension === 'txt' || str_contains($this->file->mime_type, 'text/plain')) {
            $content = file_get_contents($tempPath);
        } elseif ($extension === 'docx' || str_contains($this->file->mime_type, 'word')) {
            $zip = new \ZipArchive();
            if ($zip->open($tempPath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    $content = strip_tags($xml);
                    $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5);
                    $content = trim(preg_replace('/\s+/', ' ', $content));
                }
            }
        }

        @unlink($tempPath);
        return $content ?: '';
    }
}