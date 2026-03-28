<?php

namespace App\Services;

use App\Models\CrawlBatch;
use App\Models\SeoIssue;
use Illuminate\Support\Collection;

class RoadmapService
{
    /**
     * Severity multipliers for priority calculation.
     */
    protected array $severityMultiplier = [
        'critical' => 3,
        'warning' => 2,
        'info' => 1,
    ];

    /**
     * Generate a prioritized fix roadmap for a crawl batch.
     * Groups issues by code, ranks by priority (impact * severity).
     */
    public function generate(CrawlBatch $batch): array
    {
        $issues = SeoIssue::where('crawl_batch_id', $batch->id)
            ->where('status', 'open')
            ->get();

        if ($issues->isEmpty()) {
            return ['groups' => [], 'summary' => $this->emptySummary()];
        }

        // Group issues by issue_code
        $grouped = $issues->groupBy('issue_code')->map(function ($group) {
            $first = $group->first();
            $multiplier = $this->severityMultiplier[$first->severity] ?? 1;
            $priority = round($first->impact_score * $multiplier, 2);

            return [
                'issue_code' => $first->issue_code,
                'title' => $first->title,
                'severity' => $first->severity,
                'category' => $first->category,
                'description' => $first->description,
                'recommendation' => $first->recommendation,
                'impact_score' => $first->impact_score,
                'priority' => $priority,
                'affected_pages' => $group->count(),
                'affected_urls' => $group->pluck('url')->filter()->unique()->take(5)->values()->toArray(),
            ];
        })->sortByDesc('priority')->values()->toArray();

        return [
            'groups' => $grouped,
            'summary' => $this->getImpactSummary($batch),
        ];
    }

    /**
     * Group issues by priority tier: critical → warning → info.
     */
    public function groupByPriority(CrawlBatch $batch): array
    {
        $issues = SeoIssue::where('crawl_batch_id', $batch->id)
            ->where('status', 'open')
            ->get();

        return [
            'critical' => $this->buildPriorityGroup($issues->where('severity', 'critical')),
            'warning' => $this->buildPriorityGroup($issues->where('severity', 'warning')),
            'info' => $this->buildPriorityGroup($issues->where('severity', 'info')),
        ];
    }

    /**
     * Build grouped issue list for a severity tier.
     */
    protected function buildPriorityGroup(Collection $issues): array
    {
        if ($issues->isEmpty()) return [];

        return $issues->groupBy('issue_code')->map(function ($group) {
            $first = $group->first();
            return [
                'issue_code' => $first->issue_code,
                'title' => $first->title,
                'category' => $first->category,
                'recommendation' => $first->recommendation,
                'impact_score' => $first->impact_score,
                'affected_pages' => $group->count(),
            ];
        })->sortByDesc('impact_score')->values()->toArray();
    }

    /**
     * Get quick wins: high impact issues affecting many pages.
     * These are issues where fixing the template fixes all instances.
     */
    public function getQuickWins(CrawlBatch $batch, int $limit = 10): Collection
    {
        $issues = SeoIssue::where('crawl_batch_id', $batch->id)
            ->where('status', 'open')
            ->get();

        return $issues->groupBy('issue_code')->map(function ($group) {
            $first = $group->first();
            $count = $group->count();
            // Quick win score = impact * page count (fix once, fix many)
            $quickWinScore = $first->impact_score * log1p($count);

            return [
                'issue_code' => $first->issue_code,
                'title' => $first->title,
                'severity' => $first->severity,
                'category' => $first->category,
                'recommendation' => $first->recommendation,
                'impact_score' => $first->impact_score,
                'affected_pages' => $count,
                'quick_win_score' => round($quickWinScore, 2),
            ];
        })->sortByDesc('quick_win_score')
          ->take($limit)
          ->values();
    }

    /**
     * Estimated score improvement per fix category.
     */
    public function getImpactSummary(CrawlBatch $batch): array
    {
        $issues = SeoIssue::where('crawl_batch_id', $batch->id)
            ->where('status', 'open')
            ->get();

        $totalIssues = $issues->count();
        $criticalCount = $issues->where('severity', 'critical')->count();
        $warningCount = $issues->where('severity', 'warning')->count();
        $infoCount = $issues->where('severity', 'info')->count();

        $byCategory = $issues->groupBy('category')->map(function ($group, $category) {
            return [
                'category' => $category,
                'count' => $group->count(),
                'avg_impact' => round($group->avg('impact_score'), 1),
                'total_impact' => round($group->sum('impact_score'), 1),
            ];
        })->sortByDesc('total_impact')->values()->toArray();

        return [
            'total_issues' => $totalIssues,
            'critical' => $criticalCount,
            'warning' => $warningCount,
            'info' => $infoCount,
            'by_category' => $byCategory,
            'estimated_improvement' => $this->estimateImprovement($issues),
        ];
    }

    /**
     * Rough estimate of score improvement if all issues are fixed.
     */
    protected function estimateImprovement(Collection $issues): float
    {
        $improvement = 0;
        foreach ($issues as $issue) {
            $multiplier = match ($issue->severity) {
                'critical' => 0.15,
                'warning' => 0.08,
                'info' => 0.03,
                default => 0.05,
            };
            $improvement += $issue->impact_score * $multiplier;
        }

        return round(min($improvement, 40), 1); // Cap at 40 points improvement
    }

    protected function emptySummary(): array
    {
        return [
            'total_issues' => 0,
            'critical' => 0,
            'warning' => 0,
            'info' => 0,
            'by_category' => [],
            'estimated_improvement' => 0,
        ];
    }
}
