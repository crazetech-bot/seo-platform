<?php

namespace App\Services\Report;

use App\Models\SeoReport;
use App\Models\ReportSection;
use App\Models\Project;
use App\Models\Keyword;
use App\Models\Backlink;
use App\Models\PageAudit;
use App\Models\CrawlBatch;
use App\Models\RankTracking;
use App\Models\SiteSpeedResult;
use App\Models\SitemapProject;
use App\Models\SchemaProject;
use Illuminate\Support\Facades\Log;

class ReportDataService
{
    /**
     * Gather data for all sections of a report.
     */
    public function gatherAllData(SeoReport $report): void
    {
        foreach ($report->reportSections()->orderBy('sort_order')->get() as $section) {
            try {
                $data = $this->gatherSectionData($report, $section);
                $section->update(['data_snapshot' => json_encode($data)]);
            } catch (\Throwable $e) {
                Log::warning("Failed to gather data for section {$section->type}: {$e->getMessage()}");
                $section->update(['data_snapshot' => json_encode(['error' => $e->getMessage()])]);
            }
        }
    }

    public function gatherSectionData(SeoReport $report, ReportSection $section): array
    {
        return match ($section->type) {
            'overview' => $this->getOverviewData($report),
            'keywords' => $this->getKeywordData($report),
            'rankings' => $this->getRankingData($report),
            'backlinks' => $this->getBacklinkData($report),
            'audit' => $this->getAuditData($report),
            'speed' => $this->getSpeedData($report),
            'schema' => $this->getSchemaData($report),
            'sitemaps' => $this->getSitemapData($report),
            'gsc' => $this->getGscData($report),
            default => ['message' => 'No data available for this section type'],
        };
    }

    private function getOverviewData(SeoReport $report): array
    {
        $project = $report->project;
        if (!$project) return ['message' => 'No project linked'];

        return [
            'project_name' => $project->name,
            'domain' => $project->domain,
            'date_range' => $report->date_from->format('M d, Y') . ' — ' . $report->date_to->format('M d, Y'),
            'total_keywords' => Keyword::where('project_id', $project->id)->count(),
            'total_backlinks' => Backlink::where('project_id', $project->id)->count(),
            'latest_crawl_pages' => CrawlBatch::where('project_id', $project->id)->latest()->value('pages_crawled') ?? 0,
        ];
    }

    private function getKeywordData(SeoReport $report): array
    {
        $project = $report->project;
        if (!$project) return [];

        $keywords = Keyword::where('project_id', $project->id)
            ->orderByDesc('total_impressions')
            ->take(50)
            ->get(['keyword', 'search_volume', 'avg_position', 'total_clicks', 'total_impressions']);

        return [
            'total' => Keyword::where('project_id', $project->id)->count(),
            'top_keywords' => $keywords->toArray(),
            'avg_position' => round($keywords->avg('avg_position') ?? 0, 2),
            'total_clicks' => $keywords->sum('total_clicks'),
            'total_impressions' => $keywords->sum('total_impressions'),
        ];
    }

    private function getRankingData(SeoReport $report): array
    {
        $project = $report->project;
        if (!$project) return [];

        $keywordIds = Keyword::where('project_id', $project->id)->pluck('id');

        $history = RankTracking::whereIn('keyword_id', $keywordIds)
            ->whereBetween('tracked_at', [$report->date_from, $report->date_to])
            ->get();

        $distribution = [
            'top3' => $history->where('position', '<=', 3)->count(),
            'top10' => $history->whereBetween('position', [4, 10])->count(),
            'top20' => $history->whereBetween('position', [11, 20])->count(),
            'top50' => $history->whereBetween('position', [21, 50])->count(),
            'below50' => $history->where('position', '>', 50)->count(),
        ];

        return [
            'distribution' => $distribution,
            'total_tracked' => $keywordIds->count(),
        ];
    }

    private function getBacklinkData(SeoReport $report): array
    {
        $project = $report->project;
        if (!$project) return [];

        $backlinks = Backlink::where('project_id', $project->id);

        return [
            'total' => $backlinks->count(),
            'active' => (clone $backlinks)->where('is_active', true)->count(),
            'lost' => (clone $backlinks)->where('is_active', false)->count(),
            'avg_da' => round((clone $backlinks)->where('is_active', true)->avg('domain_authority') ?? 0, 1),
            'top_anchors' => (clone $backlinks)->selectRaw('anchor_text, COUNT(*) as count')
                ->groupBy('anchor_text')
                ->orderByDesc('count')
                ->take(10)
                ->pluck('count', 'anchor_text')
                ->toArray(),
        ];
    }

    private function getAuditData(SeoReport $report): array
    {
        $project = $report->project;
        if (!$project) return [];

        $latestBatch = CrawlBatch::where('project_id', $project->id)
            ->where('status', 'completed')
            ->latest()
            ->first();

        if (!$latestBatch) return ['message' => 'No completed crawl found'];

        $audits = PageAudit::where('crawl_batch_id', $latestBatch->id);

        return [
            'total_pages' => (clone $audits)->count(),
            'status_distribution' => [
                '2xx' => (clone $audits)->whereBetween('http_status', [200, 299])->count(),
                '3xx' => (clone $audits)->whereBetween('http_status', [300, 399])->count(),
                '4xx' => (clone $audits)->whereBetween('http_status', [400, 499])->count(),
                '5xx' => (clone $audits)->whereBetween('http_status', [500, 599])->count(),
            ],
            'avg_word_count' => round((clone $audits)->avg('word_count') ?? 0),
            'missing_titles' => (clone $audits)->where(fn($q) => $q->whereNull('title')->orWhere('title', ''))->count(),
            'missing_descriptions' => (clone $audits)->where(fn($q) => $q->whereNull('meta_description')->orWhere('meta_description', ''))->count(),
            'crawl_date' => $latestBatch->created_at->format('M d, Y'),
        ];
    }

    private function getSpeedData(SeoReport $report): array
    {
        $user = $report->user;
        $results = SiteSpeedResult::whereHas('project', fn($q) => $q->where('user_id', $user->id))
            ->latest()
            ->take(20)
            ->get();

        if ($results->isEmpty()) return ['message' => 'No speed data'];

        return [
            'avg_performance' => round($results->avg('performance_score') ?? 0),
            'avg_lcp' => round($results->avg('lcp') ?? 0),
            'avg_cls' => round($results->avg('cls') ?? 0, 3),
            'pages_tested' => $results->count(),
            'top_pages' => $results->map(fn($r) => [
                'url' => $r->url,
                'score' => $r->performance_score,
                'lcp' => $r->lcp,
                'cls' => $r->cls,
            ])->toArray(),
        ];
    }

    private function getSchemaData(SeoReport $report): array
    {
        $user = $report->user;
        $projects = SchemaProject::where('user_id', $user->id)->get();

        return [
            'total_projects' => $projects->count(),
            'total_pages' => $projects->sum('pages_scanned'),
            'schemas_found' => $projects->sum('schemas_found'),
        ];
    }

    private function getSitemapData(SeoReport $report): array
    {
        $user = $report->user;
        $projects = SitemapProject::where('user_id', $user->id)->get();

        return [
            'total_projects' => $projects->count(),
            'avg_health' => round($projects->avg('health_score') ?? 0, 1),
            'total_urls' => $projects->sum('total_urls'),
        ];
    }

    private function getGscData(SeoReport $report): array
    {
        $project = $report->project;
        if (!$project) return ['message' => 'No project linked'];

        $keywords = Keyword::where('project_id', $project->id);

        return [
            'total_queries' => (clone $keywords)->count(),
            'total_clicks' => (clone $keywords)->sum('total_clicks'),
            'total_impressions' => (clone $keywords)->sum('total_impressions'),
            'avg_position' => round((clone $keywords)->avg('avg_position') ?? 0, 2),
        ];
    }
}
