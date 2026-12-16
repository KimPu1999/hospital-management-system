<?php

namespace App\Jobs;

use App\Models\StoredFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Queueable;
use Illuminate\SerializesModels;

class ScanStoredFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;
    public string $queue = 'maintenance';

    public function __construct(public readonly string $storedFileId) {}

    public function handle(): void
    {
        $file = StoredFile::find($this->storedFileId);
        if (! $file || $file->scan_status !== 'pending') return;
        // Fail closed until an approved scanner is configured; never mark a file clean by assumption.
        $file->update(['scan_status' => 'scan_failed', 'storage_status' => 'quarantined']);
    }
}
