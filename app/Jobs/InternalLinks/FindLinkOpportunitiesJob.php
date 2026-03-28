<?php

namespace App\Jobs\InternalLinks;

use App\Models\InternalLinkProject;
use App\Services\InternalLinks\LinkOpportunityService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FindLinkOpportunitiesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    public function __construct(
        protected InternalLinkProject $project,
    ) {}

    public function handle(LinkOpportunityService $service): void
    {
        try {
            $count = $service->findOpportunities($this->project);
            Log::info("Found {$count} opportunities for project {$this->project->id}");
        } catch (\Exception $e) {
            Log::error("Opportunity detection failed for project {$this->project->id}: {$e->getMessage()}");
        }
    }
}
