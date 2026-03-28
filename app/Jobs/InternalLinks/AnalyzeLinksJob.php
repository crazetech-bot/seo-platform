<?php

namespace App\Jobs\InternalLinks;

use App\Models\InternalLinkProject;
use App\Models\InternalLinkSnapshot;
use App\Models\InternalLinkPage;
use App\Models\InternalLink;
use App\Services\InternalLinks\AuthorityScoreService;
use App\Services\InternalLinks\LinkGraphService;
use App\Services\InternalLinks\LinkIssueDetectorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeLinksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(
        protected InternalLinkProject $project,
    ) {}

    public function handle(
        LinkIssueDetectorService $issueDetector,
        AuthorityScoreService $authorityService,
        LinkGraphService $graphService,
    ): void {
        try {
            // 1. Detect issues
            $issueDetector->detect($this->project);

            // 2. Calculate authority scores
            $authorityService->calculate($this->project);

            // 3. Build graph
            $graphService->build($this->project);

            // 4. Store snapshot
            $pages = InternalLinkPage::where('project_id', $this->project->id);
            $links = InternalLink::where('project_id', $this->project->id);

            InternalLinkSnapshot::create([
                'project_id' => $this->project->id,
                'total_links' => $links->count(),
                'total_pages' => $pages->count(),
                'orphan_count' => (clone $pages)->where('is_orphan', true)->count(),
                'sink_count' => (clone $pages)->where('is_sink', true)->count(),
                'broken_count' => InternalLink::where('project_id', $this->project->id)->where('is_broken', true)->count(),
                'avg_depth' => (clone $pages)->avg('depth_from_homepage') ?? 0,
                'link_score' => $this->calculateLinkScore(),
                'recorded_at' => now(),
            ]);

            // 5. Update project status
            $this->project->update([
                'status' => 'complete',
                'last_crawled_at' => now(),
            ]);

            // 6. Dispatch AI opportunities (background)
            FindLinkOpportunitiesJob::dispatch($this->project);

            Log::info("Link analysis completed for project {$this->project->id}");
        } catch (\Exception $e) {
            Log::error("Link analysis failed for project {$this->project->id}: {$e->getMessage()}");
            $this->project->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 255),
            ]);
            throw $e;
        }
    }

    /**
     * Calculate overall link health score (0-100).
     */
    protected function calculateLinkScore(): float
    {
        $pages = InternalLinkPage::where('project_id', $this->project->id);
        $totalPages = $pages->count();

        if ($totalPages === 0) return 0;

        $orphanPenalty = ((clone $pages)->where('is_orphan', true)->count() / $totalPages) * 30;
        $sinkPenalty = ((clone $pages)->where('is_sink', true)->count() / $totalPages) * 15;
        $brokenPenalty = min(25, InternalLink::where('project_id', $this->project->id)->where('is_broken', true)->count() * 2);
        $deepPenalty = ((clone $pages)->where('depth_from_homepage', '>', 4)->count() / $totalPages) * 15;

        $score = 100 - $orphanPenalty - $sinkPenalty - $brokenPenalty - $deepPenalty;

        return max(0, min(100, round($score, 1)));
    }
}
