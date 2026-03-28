<?php

namespace App\Jobs\LocalSeo;

use App\Models\LocalSeoProject;
use App\Services\LocalSeo\LocalAuditService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunLocalAuditJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(public LocalSeoProject $project) {}

    public function handle(LocalAuditService $auditService): void
    {
        try {
            $auditService->runAudit($this->project);
            $this->project->update(['status' => 'completed']);
        } catch (\Throwable $e) {
            Log::error('Local audit failed', [
                'project' => $this->project->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
