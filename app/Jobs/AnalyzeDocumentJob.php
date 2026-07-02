<?php

namespace App\Jobs;

use App\Models\File as FileModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public FileModel $file;

    /**
     * Create a new job instance.
     */
    public function __construct(FileModel $file)
    {
        $this->file = $file;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('AnalyzeDocumentJob dispatched for file', [
            'file_id' => $this->file->id,
            'file_uuid' => $this->file->uuid,
            'original_name' => $this->file->original_name,
        ]);
    }
}
