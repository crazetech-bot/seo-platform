<?php

namespace App\Services;

use App\Models\CrawlBatch;
use App\Models\PageAudit;
use App\Models\Project;
use App\Models\SiteSpeedResult;

class HealthScoreService
{
    /**
     * Category weights for health score calculation.
     */
    protected array $weights = [
        'crawlability' => 0.30,
        'onpage_seo' => 0.25,
        'performance' => 0.20,
        'ai_readiness' => 0.15,
        'content_quality' => 0.10,
    ];

    /**
     * Calculate weighted health score for a crawl batch (0-100).
     * Saves result to crawl_batches.health_score.
     */
    public function calculate(CrawlBatch $batch): float
    {
        $breakdown = $this->getBreakdown($batch);

        $healthScore = 0;
        foreach ($breakdown as $category) {
            $healthScore += $category['score'] * $category['weight'];
        }

        $healthScore = round(max(0, min(100, $healthScore)), 2);

        $batch->update(['health_score' => $healthScore]);

        return $healthScore;
    }

    /**
     * Get per-category scores and weights.
     */
    public function getBreakdown(CrawlBatch $batch): array
    {
        return [
            'crawlability' => [
                'label' => 'Crawlability',
                'weight' => $this->weights['crawlability'],
                'score' => $this->getCrawlabilityScore($batch),
            ],
            'onpage_seo' => [
                'label' => 'On-page SEO',
                'weight' => $this->weights['onpage_seo'],
                'score' => $batch->avg_seo_score ?? 0,
            ],
            'performance' => [
                'label' => 'Performance',
                'weight' => $this->weights['performance'],
                'score' => $this->getPerformanceScore($batch->project),
            ],
            'ai_readiness' => [
                'label' => 'AI Readiness',
                'weight' => $this->weights['ai_readiness'],
                'score' => $batch->avg_ai_readiness_score ?? 0,
            ],
            'content_quality' => [
                'label' => 'Content Quality',
                'weight' => $this->weights['content_quality'],
                'score' => $batch->avg_content_score ?? 0,
            ],
        ];
    }

    /**
     * Calculate crawlability score:
     * % pages with 200 status, indexable, and no long redirect chains.
     */
    public function getCrawlabilityScore(CrawlBatch $batch): float
    {
        $audits = $batch->pageAudits;

        if ($audits->isEmpty()) return 0;

        $total = $audits->count();
        $healthy = 0;

        foreach ($audits as $audit) {
            $is200 = $audit->http_status === 200;
            $isIndexable = $audit->is_indexable ?? true;
            $noLongRedirects = ($audit->redirect_count ?? 0) <= 2;

            if ($is200 && $isIndexable && $noLongRedirects) {
                $healthy++;
            }
        }

        return round(($healthy / $total) * 100, 2);
    }

    /**
     * Get performance score from latest SiteSpeedResults (avg performance_score).
     */
    public function getPerformanceScore(Project $project): float
    {
        // Get latest speed result per URL (mobile strategy as default)
        $latestResults = SiteSpeedResult::where('project_id', $project->id)
            ->where('strategy', 'mobile')
            ->orderBy('tested_at', 'desc')
            ->get()
            ->unique('url');

        if ($latestResults->isEmpty()) {
            return 50; // Default neutral score if no speed tests exist
        }

        return round($latestResults->avg('performance_score'), 2);
    }

    /**
     * Get health score rating label.
     */
    public function getRating(float $score): string
    {
        if ($score >= 80) return 'good';
        if ($score >= 50) return 'needs-improvement';
        return 'poor';
    }

    /**
     * Get color class for health score.
     */
    public function getColor(float $score): string
    {
        if ($score >= 80) return 'emerald';
        if ($score >= 50) return 'amber';
        return 'rose';
    }
}
