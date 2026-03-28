<?php

namespace App\Services;

use App\Models\Project;
use App\Models\SiteSpeedPage;
use App\Models\SiteSpeedResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SiteSpeedService
{
    private const PSI_ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    /**
     * Test a single URL via PageSpeed Insights API.
     */
    public function testUrl(string $url, string $strategy = 'mobile'): array
    {
        $apiKey = config('services.google.pagespeed_api_key');

        $params = [
            'url' => $url,
            'category' => 'performance',
            'strategy' => strtoupper($strategy) === 'DESKTOP' ? 'DESKTOP' : 'MOBILE',
        ];

        if ($apiKey) {
            $params['key'] = $apiKey;
        }

        $response = Http::timeout(90)->get(self::PSI_ENDPOINT, $params);

        if (!$response->successful()) {
            throw new \RuntimeException(
                'PageSpeed Insights API error: ' . ($response->json('error.message') ?? $response->status())
            );
        }

        $data = $response->json();

        return $this->parsePsiResponse($data, $strategy);
    }

    /**
     * Test a URL and store the result.
     */
    public function testAndStore(Project $project, string $url, string $strategy = 'mobile'): SiteSpeedResult
    {
        $metrics = $this->testUrl($url, $strategy);

        $result = SiteSpeedResult::create([
            'project_id' => $project->id,
            'url' => $url,
            'strategy' => $strategy,
            'performance_score' => $metrics['performance_score'],
            'lcp' => $metrics['lcp'],
            'inp' => $metrics['inp'],
            'cls' => $metrics['cls'],
            'fcp' => $metrics['fcp'],
            'si' => $metrics['si'],
            'ttfb' => $metrics['ttfb'],
            'tbt' => $metrics['tbt'],
            'opportunities' => $metrics['opportunities'],
            'diagnostics' => $metrics['diagnostics'],
            'lighthouse_json' => $metrics['lighthouse_json'],
            'tested_at' => now(),
        ]);

        // Update last_tested_at on monitored page
        SiteSpeedPage::where('project_id', $project->id)
            ->where('url_hash', hash('sha256', $url))
            ->update(['last_tested_at' => now()]);

        return $result;
    }

    /**
     * Test all active monitored pages (both mobile & desktop).
     */
    public function testAllPages(Project $project): int
    {
        $pages = $project->siteSpeedPages()->active()->get();
        $tested = 0;

        foreach ($pages as $page) {
            foreach (['mobile', 'desktop'] as $strategy) {
                try {
                    $this->testAndStore($project, $page->url, $strategy);
                    $tested++;
                    Log::info("PSI tested: {$page->url} ({$strategy})");
                } catch (\Throwable $e) {
                    Log::warning("PSI test failed for {$page->url} ({$strategy}): {$e->getMessage()}");
                }

                // Rate limiting: 1 second delay between requests
                usleep(1500000);
            }
        }

        return $tested;
    }

    /**
     * Get dashboard summary stats from latest results per URL.
     */
    public function getDashboardStats(Project $project, string $strategy = 'mobile'): array
    {
        $latest = $this->getLatestResults($project, $strategy);

        if ($latest->isEmpty()) {
            return [
                'avg_score' => null,
                'total_pages' => 0,
                'avg_lcp' => null,
                'avg_inp' => null,
                'avg_cls' => null,
            ];
        }

        return [
            'avg_score' => round($latest->avg('performance_score')),
            'total_pages' => $latest->count(),
            'avg_lcp' => round($latest->avg('lcp')),
            'avg_inp' => round($latest->avg('inp')),
            'avg_cls' => round($latest->avg('cls'), 3),
        ];
    }

    /**
     * Get performance score trend for charting.
     */
    public function getScoreTrend(Project $project, string $strategy = 'mobile', int $days = 30): array
    {
        $since = now()->subDays($days)->toDateString();

        $rows = DB::table('site_speed_results')
            ->select([
                DB::raw('DATE(tested_at) as date'),
                DB::raw('ROUND(AVG(performance_score)) as avg_score'),
                DB::raw('COUNT(*) as tests'),
            ])
            ->where('project_id', $project->id)
            ->where('strategy', $strategy)
            ->where('tested_at', '>=', $since)
            ->groupBy(DB::raw('DATE(tested_at)'))
            ->orderBy('date')
            ->get();

        return $rows->map(fn($r) => [
            'date' => $r->date,
            'score' => (int) $r->avg_score,
            'tests' => (int) $r->tests,
        ])->toArray();
    }

    /**
     * Get the latest result per URL for a given strategy.
     */
    public function getLatestResults(Project $project, string $strategy = 'mobile'): Collection
    {
        // Subquery: max tested_at per url_hash + strategy
        $latestIds = DB::table('site_speed_results')
            ->select(DB::raw('MAX(id) as id'))
            ->where('project_id', $project->id)
            ->where('strategy', $strategy)
            ->groupBy('url_hash');

        return SiteSpeedResult::where('project_id', $project->id)
            ->whereIn('id', $latestIds)
            ->orderByDesc('performance_score')
            ->get();
    }

    /**
     * Get test history for a specific URL.
     */
    public function getPageHistory(Project $project, string $url, int $days = 90): Collection
    {
        $since = now()->subDays($days)->toDateString();
        $urlHash = hash('sha256', $url);

        return SiteSpeedResult::where('project_id', $project->id)
            ->where('url_hash', $urlHash)
            ->where('tested_at', '>=', $since)
            ->orderBy('tested_at')
            ->get();
    }

    /**
     * Get CWV distribution (good / needs-improvement / poor counts).
     */
    public function getCwvDistribution(Project $project, string $strategy = 'mobile'): array
    {
        $latest = $this->getLatestResults($project, $strategy);

        $dist = [
            'lcp' => ['good' => 0, 'needs-improvement' => 0, 'poor' => 0],
            'inp' => ['good' => 0, 'needs-improvement' => 0, 'poor' => 0],
            'cls' => ['good' => 0, 'needs-improvement' => 0, 'poor' => 0],
        ];

        foreach ($latest as $r) {
            if ($r->lcp !== null) $dist['lcp'][$r->getLcpStatus()]++;
            if ($r->inp !== null) $dist['inp'][$r->getInpStatus()]++;
            if ($r->cls !== null) $dist['cls'][$r->getClsStatus()]++;
        }

        return $dist;
    }

    /**
     * Get most common optimization opportunities across pages.
     */
    public function getOpportunitiesSummary(Project $project, string $strategy = 'mobile', int $limit = 10): array
    {
        $latest = $this->getLatestResults($project, $strategy);

        $oppCounts = [];
        foreach ($latest as $r) {
            foreach ($r->opportunities ?? [] as $opp) {
                $id = $opp['id'] ?? 'unknown';
                if (!isset($oppCounts[$id])) {
                    $oppCounts[$id] = [
                        'id' => $id,
                        'title' => $opp['title'] ?? $id,
                        'count' => 0,
                        'total_savings_ms' => 0,
                    ];
                }
                $oppCounts[$id]['count']++;
                $oppCounts[$id]['total_savings_ms'] += $opp['savings_ms'] ?? 0;
            }
        }

        // Sort by count descending
        usort($oppCounts, fn($a, $b) => $b['count'] <=> $a['count']);

        return array_slice($oppCounts, 0, $limit);
    }

    /**
     * Parse the raw PSI API response into structured metrics.
     */
    private function parsePsiResponse(array $data, string $strategy): array
    {
        $lighthouse = $data['lighthouseResult'] ?? [];
        $audits = $lighthouse['audits'] ?? [];
        $categories = $lighthouse['categories'] ?? [];

        // Performance score (0-1 → 0-100)
        $score = $categories['performance']['score'] ?? null;
        $performanceScore = $score !== null ? (int) round($score * 100) : null;

        // Core Web Vitals
        $lcp = $audits['largest-contentful-paint']['numericValue'] ?? null;
        $cls = $audits['cumulative-layout-shift']['numericValue'] ?? null;
        $fcp = $audits['first-contentful-paint']['numericValue'] ?? null;
        $si = $audits['speed-index']['numericValue'] ?? null;
        $tbt = $audits['total-blocking-time']['numericValue'] ?? null;
        $ttfb = $audits['server-response-time']['numericValue'] ?? null;

        // INP (Interaction to Next Paint) — may not exist in all Lighthouse versions
        $inp = $audits['interaction-to-next-paint']['numericValue']
            ?? $audits['max-potential-fid']['numericValue']
            ?? null;

        // Extract opportunities (audits with savings)
        $opportunities = [];
        foreach ($audits as $id => $audit) {
            $savingsMs = $audit['details']['overallSavingsMs'] ?? 0;
            $savingsBytes = $audit['details']['overallSavingsBytes'] ?? 0;

            if ($savingsMs > 0 || $savingsBytes > 0) {
                $opportunities[] = [
                    'id' => $id,
                    'title' => $audit['title'] ?? $id,
                    'description' => $audit['description'] ?? '',
                    'savings_ms' => round($savingsMs),
                    'savings_bytes' => $savingsBytes,
                    'score' => $audit['score'] ?? null,
                ];
            }
        }

        // Sort opportunities by savings
        usort($opportunities, fn($a, $b) => $b['savings_ms'] <=> $a['savings_ms']);

        // Extract diagnostics (informational audits)
        $diagnostics = [];
        foreach ($audits as $id => $audit) {
            if (($audit['details']['type'] ?? '') === 'table'
                && !isset($audit['details']['overallSavingsMs'])
                && ($audit['score'] ?? 1) < 1
            ) {
                $diagnostics[] = [
                    'id' => $id,
                    'title' => $audit['title'] ?? $id,
                    'description' => $audit['description'] ?? '',
                    'displayValue' => $audit['displayValue'] ?? null,
                ];
            }
        }

        // Compress the full lighthouse JSON for storage
        $lighthouseJson = null;
        try {
            $encoded = json_encode($lighthouse);
            $compressed = gzcompress($encoded, 6);
            $lighthouseJson = base64_encode($compressed);
        } catch (\Throwable $e) {
            Log::warning("Failed to compress Lighthouse JSON: {$e->getMessage()}");
        }

        return [
            'performance_score' => $performanceScore,
            'lcp' => $lcp,
            'inp' => $inp,
            'cls' => $cls,
            'fcp' => $fcp,
            'si' => $si,
            'ttfb' => $ttfb,
            'tbt' => $tbt,
            'opportunities' => $opportunities,
            'diagnostics' => $diagnostics,
            'lighthouse_json' => $lighthouseJson,
        ];
    }
}
