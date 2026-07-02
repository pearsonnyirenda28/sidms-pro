<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class VirusScanService
{
    /**
     * Scan a file for viruses using ClamAV.
     *
     * @param string $filePath Full path to the file
     * @return bool True if clean, false if infected or scan fails
     */
    public function scan($filePath): bool
    {
        if (!env('ENABLE_VIRUS_SCAN', false)) {
            return true; // scanning disabled
        }

        // Check if clamscan is available
        $process = new Process(['clamscan', '--no-summary', '--infected', $filePath]);
        $process->run();

        if ($process->isSuccessful()) {
            // Output is empty => clean
            return true;
        }

        // If exit code is 1, virus found
        if ($process->getExitCode() === 1) {
            Log::warning('Virus detected in file: ' . $filePath);
            return false;
        }

        // Other error (clamscan not installed, etc.)
        Log::error('Virus scan failed: ' . $process->getErrorOutput());
        return false; // treat as unsafe
    }
}