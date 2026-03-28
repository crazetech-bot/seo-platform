<?php

namespace App\Services\Sitemap;

use App\Models\SitemapCrawlUrl;
use App\Models\SitemapFile;
use App\Models\SitemapGscComparison;
use App\Models\SitemapIssue;
use App\Models\SitemapProject;
use App\Models\SitemapSnapshot;
use App\Models\SitemapUrl;

class HealthScorerService
{
    /**
     * Calculate the overall health score (0-100).
     */
    public function calculate(SitemapProject $project): float
    {
        $categories = $this->calculateCategoryScores($project);

        $score = $categories['accessibility']['score']
            + $categories['url_quality']['score']
            + $categories['coverage']['score']
            + $categories['metadata']['score']
            + $categories['gsc_alignment']['score'];

        return round(min(100, max(0, $score)), 2);
    }

    /**
     * Calculate individual category scores.
     */
    public function calculateCategoryScores(SitemapProject $project): array
    {
        return [
            'accessibility' => $this->scoreAccessibility($project),
            'url_quality' => $this->scoreUrlQuality($project),
            'coverage' => $this->scoreCoverage($project),
            'metadata' => $this->scoreMetadata($project),
            'gsc_alignment' => $this->scoreGscAlignment($project),
        ];
    }

    /**
     * Accessibility (20 points max).
     */
    private function scoreAccessibility(SitemapProject $project): array
    {
        $score = 0;
        $max = 20;
        $details = [];

        $totalFiles = $project->files()->count();
        $validFiles = $project->files()->where('is_valid', true)->count();
        $reachableFiles = $project->files()->whereNotNull('http_status')->where('http_status', '<', 400)->count();

        // All sitemap files reachable (+10)
        if ($totalFiles > 0) {
            $reachableRatio = $reachableFiles / $totalFiles;
            $pts = round(10 * $reachableRatio, 2);
            $score += $pts;
            $details[] = "Reachable files: {$reachableFiles}/{$totalFiles} (+{$pts})";
        }

        // Sitemap in robots.txt (+5)
        $inRobots = $project->files()->where('discovery_method', 'robots_txt')->exists();
        if ($inRobots) {
            $score += 5;
            $details[] = 'Declared in robots.txt (+5)';
        }

        // Correct content-type (+3)
        $correctContentType = $project->files()
            ->where(function ($q) {
                $q->where('content_type', 'like', '%xml%')
                    ->orWhere('content_type', 'like', '%text/xml%');
            })
            ->count();
        if ($totalFiles > 0 && $correctContentType === $totalFiles) {
            $score += 3;
            $details[] = 'Correct content-type headers (+3)';
        }

        // Gzip compression (+2)
        $compressed = $project->files()->where('is_compressed', true)->count();
        if ($totalFiles > 0 && $compressed > 0) {
            $score += 2;
            $details[] = 'Gzip compression enabled (+2)';
        }

        return ['score' => round(min($max, $score), 2), 'max' => $max, 'details' => $details];
    }

    /**
     * URL Quality (30 points max).
     */
    private function scoreUrlQuality(SitemapProject $project): array
    {
        $score = 0;
        $max = 30;
        $details = [];

        $totalUrls = $project->crawlUrls()->count();
        if ($totalUrls === 0) {
            return ['score' => 0, 'max' => $max, 'details' => ['No URLs validated yet']];
        }

        // No broken URLs (+15, deduct 1pt per broken, max -15)
        $brokenCount = $project->crawlUrls()->broken()->count();
        $pts = max(0, 15 - $brokenCount);
        $score += $pts;
        $details[] = "Broken URLs: {$brokenCount} (+{$pts}/15)";

        // No redirected URLs (+8, deduct 0.5pt per redirect, max -8)
        $redirectCount = $project->crawlUrls()->redirected()->count();
        $pts = max(0, 8 - ($redirectCount * 0.5));
        $score += $pts;
        $details[] = "Redirected URLs: {$redirectCount} (+{$pts}/8)";

        // No noindex URLs (+7, deduct 1pt per noindex, max -7)
        $noindexCount = $project->crawlUrls()->nonIndexable()->count();
        $pts = max(0, 7 - $noindexCount);
        $score += $pts;
        $details[] = "Noindex URLs: {$noindexCount} (+{$pts}/7)";

        return ['score' => round(min($max, $score), 2), 'max' => $max, 'details' => $details];
    }

    /**
     * Coverage (25 points max).
     */
    private function scoreCoverage(SitemapProject $project): array
    {
        $score = 0;
        $max = 25;
        $details = [];

        $comparisons = SitemapGscComparison::where('sitemap_project_id', $project->id);
        $total = (clone $comparisons)->count();

        if ($total === 0) {
            return ['score' => 15, 'max' => $max, 'details' => ['No comparison data available']];
        }

        // All indexable pages in sitemap (+15)
        $inSitemap = (clone $comparisons)->where('in_sitemap', true)->count();
        $indexable = (clone $comparisons)->where(function ($q) {
            $q->where('in_crawl', true)->orWhere('in_gsc', true);
        })->count();

        if ($indexable > 0) {
            $coverageRatio = min(1, $inSitemap / $indexable);
            $pts = round(15 * $coverageRatio, 2);
            $score += $pts;
            $details[] = "Sitemap coverage: " . round($coverageRatio * 100) . "% (+{$pts}/15)";
        } else {
            $score += 15;
        }

        // No robots-blocked URLs in sitemap (+5)
        $blockedInSitemap = $project->crawlUrls()->where('is_blocked_by_robots', true)->count();
        if ($blockedInSitemap === 0) {
            $score += 5;
            $details[] = 'No robots-blocked URLs in sitemap (+5)';
        }

        // No duplicate URLs (+5)
        $duplicateIssues = $project->issues()->byType('duplicate_url')->open()->count();
        if ($duplicateIssues === 0) {
            $score += 5;
            $details[] = 'No duplicate URLs (+5)';
        }

        return ['score' => round(min($max, $score), 2), 'max' => $max, 'details' => $details];
    }

    /**
     * Metadata Quality (15 points max).
     */
    private function scoreMetadata(SitemapProject $project): array
    {
        $score = 0;
        $max = 15;
        $details = [];

        $totalUrls = $project->urls()->count();
        if ($totalUrls === 0) {
            return ['score' => 0, 'max' => $max, 'details' => ['No URLs found']];
        }

        // lastmod present on all URLs (+5)
        $withLastmod = $project->urls()->withLastmod()->count();
        $lastmodRatio = $withLastmod / $totalUrls;
        $pts = round(5 * $lastmodRatio, 2);
        $score += $pts;
        $details[] = "URLs with lastmod: " . round($lastmodRatio * 100) . "% (+{$pts}/5)";

        // lastmod values accurate — no future dates (+5)
        $futureLastmod = $project->urls()
            ->whereNotNull('lastmod')
            ->where('lastmod', '>', now())
            ->count();
        if ($futureLastmod === 0 && $withLastmod > 0) {
            $score += 5;
            $details[] = 'No future lastmod dates (+5)';
        } elseif ($withLastmod > 0) {
            $validRatio = 1 - ($futureLastmod / $withLastmod);
            $pts = round(5 * $validRatio, 2);
            $score += $pts;
            $details[] = "Valid lastmod dates: " . round($validRatio * 100) . "% (+{$pts}/5)";
        }

        // Priority values varied (+3)
        $distinctPriorities = $project->urls()
            ->whereNotNull('priority')
            ->distinct('priority')
            ->count('priority');
        if ($distinctPriorities > 1) {
            $score += 3;
            $details[] = "Priority variety: {$distinctPriorities} values (+3)";
        } elseif ($distinctPriorities === 1) {
            $details[] = 'All URLs have same priority (+0/3)';
        }

        // Changefreq values set (+2)
        $withChangefreq = $project->urls()->whereNotNull('changefreq')->count();
        if ($withChangefreq > 0) {
            $ratio = $withChangefreq / $totalUrls;
            $pts = round(2 * $ratio, 2);
            $score += $pts;
            $details[] = "URLs with changefreq: " . round($ratio * 100) . "% (+{$pts}/2)";
        }

        return ['score' => round(min($max, $score), 2), 'max' => $max, 'details' => $details];
    }

    /**
     * GSC Alignment (10 points max).
     */
    private function scoreGscAlignment(SitemapProject $project): array
    {
        $score = 0;
        $max = 10;
        $details = [];

        $gscSubmitted = $project->files()->where('discovery_method', 'gsc')->exists();

        // Sitemap submitted in GSC (+5)
        if ($gscSubmitted) {
            $score += 5;
            $details[] = 'Sitemap submitted in GSC (+5)';
        }

        // High GSC traffic pages in sitemap (+5)
        $highTrafficInGsc = SitemapGscComparison::where('sitemap_project_id', $project->id)
            ->where('in_gsc', true)
            ->where('gsc_clicks', '>', 0)
            ->count();

        $highTrafficInSitemap = SitemapGscComparison::where('sitemap_project_id', $project->id)
            ->where('in_gsc', true)
            ->where('in_sitemap', true)
            ->where('gsc_clicks', '>', 0)
            ->count();

        if ($highTrafficInGsc > 0) {
            $ratio = $highTrafficInSitemap / $highTrafficInGsc;
            $pts = round(5 * $ratio, 2);
            $score += $pts;
            $details[] = "High-traffic pages in sitemap: " . round($ratio * 100) . "% (+{$pts}/5)";
        } else {
            $details[] = 'No GSC data available';
        }

        return ['score' => round(min($max, $score), 2), 'max' => $max, 'details' => $details];
    }

    /**
     * Save a health snapshot.
     */
    public function saveSnapshot(SitemapProject $project, float $healthScore, array $categories): SitemapSnapshot
    {
        $crawlUrls = $project->crawlUrls();
        $issues = $project->issues()->open();
        $comparisons = SitemapGscComparison::where('sitemap_project_id', $project->id);

        return SitemapSnapshot::create([
            'sitemap_project_id' => $project->id,
            'health_score' => $healthScore,
            'total_urls' => $project->urls()->count(),
            'total_files' => $project->files()->count(),
            'total_issues' => (clone $issues)->count(),
            'critical_issues' => (clone $issues)->where('severity', 'critical')->count(),
            'warning_issues' => (clone $issues)->where('severity', 'warning')->count(),
            'info_issues' => (clone $issues)->where('severity', 'info')->count(),
            'urls_with_200' => (clone $crawlUrls)->where('http_status', 200)->count(),
            'urls_with_redirect' => (clone $crawlUrls)->redirected()->count(),
            'urls_with_error' => (clone $crawlUrls)->broken()->count(),
            'indexable_urls' => (clone $crawlUrls)->where('is_indexable', true)->count(),
            'non_indexable_urls' => (clone $crawlUrls)->where('is_indexable', false)->count(),
            'in_sitemap_and_crawl' => (clone $comparisons)->where('in_sitemap', true)->where('in_crawl', true)->count(),
            'in_sitemap_only' => (clone $comparisons)->inSitemapOnly()->count(),
            'in_crawl_only' => (clone $comparisons)->inCrawlOnly()->count(),
            'in_gsc_only' => (clone $comparisons)->inGscOnly()->count(),
            'accessibility_score' => $categories['accessibility']['score'],
            'url_quality_score' => $categories['url_quality']['score'],
            'coverage_score' => $categories['coverage']['score'],
            'metadata_score' => $categories['metadata']['score'],
            'gsc_alignment_score' => $categories['gsc_alignment']['score'],
            'snapshot_at' => now(),
        ]);
    }
}
