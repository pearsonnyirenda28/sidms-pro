<?php
namespace App\Services\OCR;

use App\Models\OcrDocument;
use App\Models\DocumentEntity;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class OcrService
{
    public function process(OcrDocument $document): bool
    {
        try {
            $document->update(['ocr_status' => 'processing']);
            $path = Storage::disk('local')->path($document->file_path);
            if (!file_exists($path)) throw new \Exception("File missing: {$path}");

            $text = $this->extractText($path, $document->mime_type ?? '');
            if (empty(trim($text))) throw new \Exception("Empty OCR result");

            $entities = $this->extractEntities($text);
            $document->update([
                'extracted_text' => $text,
                'ocr_status'     => 'completed',
                'is_searchable'  => true,
            ]);
            $this->saveEntities($document->id, $entities);
            return true;
        } catch (\Throwable $e) {
            Log::error("OCR failed doc #{$document->id}: " . $e->getMessage());
            $document->update(['ocr_status' => 'failed']);
            return false;
        }
    }

    protected function extractText(string $path, string $mime): string
    {
        if (str_contains($mime, 'pdf')) return $this->pdfToText($path);
        if (str_starts_with($mime, 'image/')) return $this->imageToText($path);
        if ($mime === 'text/plain') return file_get_contents($path);
        return $this->imageToText($path); // fallback
    }

    protected function pdfToText(string $path): string
    {
        $out = []; exec('pdftotext ' . escapeshellarg($path) . ' - 2>/dev/null', $out, $code);
        if ($code === 0 && !empty($out)) return implode("\n", $out);
        // Fallback: rasterise pages and OCR
        $tmp = sys_get_temp_dir() . '/sidms_ocr_' . uniqid();
        mkdir($tmp, 0755, true);
        try {
            exec("pdftoppm -r 200 " . escapeshellarg($path) . " {$tmp}/p 2>/dev/null");
            $text = '';
            foreach (glob("{$tmp}/p*.ppm") as $img) $text .= $this->imageToText($img) . "\n\n";
            return trim($text);
        } finally {
            array_map('unlink', glob("{$tmp}/*")); rmdir($tmp);
        }
    }

    protected function imageToText(string $path): string
    {
        $out = []; exec('tesseract ' . escapeshellarg($path) . ' stdout -l eng 2>/dev/null', $out);
        return implode("\n", $out);
    }

    protected function extractEntities(string $text): array
    {
        $entities = [];
        // Invoice number
        if (preg_match('/(?:invoice|inv|ref)\s*[#:]?\s*([A-Z0-9\-]{4,20})/i', $text, $m))
            $entities[] = ['type'=>'invoice_number','value'=>$m[1],'confidence'=>0.85];
        // Amounts
        if (preg_match_all('/(?:USD|ZWL|\$|amount|total|due|balance)\s*[:\$]?\s*([\d,]+(?:\.\d{2})?)/i', $text, $ms))
            foreach (array_unique($ms[1]) as $v)
                $entities[] = ['type'=>'amount','value'=>str_replace(',','',$v),'confidence'=>0.80];
        // Dates
        if (preg_match_all('/\b(\d{1,2}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4}|\d{4}-\d{2}-\d{2})\b/', $text, $ms))
            foreach (array_unique($ms[1]) as $v)
                $entities[] = ['type'=>'date','value'=>$v,'confidence'=>0.90];
        // Zimbabwe National ID
        if (preg_match_all('/\b\d{2}-\d{6,7}[A-Z]-\d{2}\b/', $text, $ms))
            foreach (array_unique($ms[0]) as $v)
                $entities[] = ['type'=>'id_number','value'=>$v,'confidence'=>0.92];
        // Phone
        if (preg_match_all('/(?:\+263|0)[0-9 \-]{8,12}/', $text, $ms))
            foreach (array_unique($ms[0]) as $v)
                $entities[] = ['type'=>'phone','value'=>preg_replace('/\s+/','',$v),'confidence'=>0.75];
        // Case ref
        if (preg_match('/(?:case|cr|ref|incident)\s*[#:]?\s*([A-Z0-9\-]{4,20})/i', $text, $m))
            $entities[] = ['type'=>'case_reference','value'=>$m[1],'confidence'=>0.80];
        return $entities;
    }

    protected function saveEntities(int $docId, array $entities): void
    {
        foreach ($entities as $e)
            DocumentEntity::create(['document_id'=>$docId,'entity_type'=>$e['type'],'entity_value'=>$e['value'],'confidence'=>$e['confidence']]);
    }

    public function generateSummary(string $text, int $max = 300): string
    {
        $sentences = array_filter(array_map('trim', preg_split('/[.!?]+/', $text) ?: []));
        $summary = '';
        foreach ($sentences as $s) {
            if (strlen($summary) + strlen($s) > $max) break;
            $summary .= $s . '. ';
        }
        return trim($summary) ?: mb_substr($text, 0, $max) . '…';
    }
}
