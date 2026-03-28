<?php

namespace App\Jobs\LocalSeo;

use App\Models\LocalSeoProject;
use App\Services\LocalSeo\NapConsistencyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScanNapConsistencyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(public LocalSeoProject $project) {}

    public function handle(NapConsistencyService $napService): void
    {
        try {
            $napService->scan($this->project);

            // Chain: run full audit after NAP scan
            RunLocalAuditJob::dispatch($this->project);
        } catch (\Throwable $e) {
            Log::error('NAP scan failed', [
                'project' => $this->project->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
