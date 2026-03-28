<?php

namespace App\Services\Redirect;

use App\Models\RedirectProject;
use App\Models\RedirectRule;
use App\Models\RedirectChain;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RedirectCrawlerService
{
    /**
     * Crawl all redirect rules and record actual HTTP status + final destination.
     */
    public function crawlRedirects(RedirectProject $project): void
    {
        $rules = $project->rules()->where('is_active', true)->get();

        foreach ($rules->chunk(50) as $batch) {
            foreach ($batch as $rule) {
                try {
                    $startTime = microtime(true);

                    $response = Http::timeout(15)
                        ->withOptions([
                            'allow_redirects' => [
                                'max' => 10,
                                'track_redirects' => true,
                            ],
                        ])
                        ->get($rule->source_url);

                    $responseTime = (int) ((microtime(true) - $startTime) * 1000);

                    // Get redirect history from headers
                    $redirectHistory = $response->header('X-Guzzle-Redirect-History');
                    $statusHistory = $response->header('X-Guzzle-Redirect-Status-History');

                    $rule->update([
                        'http_status' => $response->status(),
                        'final_url' => $response->effectiveUri() ?? $rule->source_url,
                        'response_time_ms' => $responseTime,
                        'last_checked_at' => now(),
                    ]);
                } catch (\Throwable $e) {
                    $rule->update([
                        'http_status' => 0,
                        'last_checked_at' => now(),
                    ]);
                    Log::warning("Redirect check failed for {$rule->source_url}: {$e->getMessage()}");
                }
            }
            usleep(100000); // 100ms between batches
        }

        // Update project totals
        $project->update([
            'total_issues' => $project->rules()->where(function($q) {
                $q->where('http_status', '>=', 400)->orWhere('http_status', 0);
            })->count(),
        ]);
    }

    /**
     * Detect redirect chains and loops from existing rules.
     */
    public function detectChains(RedirectProject $project): void
    {
        // Clear old chains
        $project->chains()->delete();

        $rules = $project->rules()->where('is_active', true)->get()->keyBy('source_url');
        $chains = [];

        foreach ($rules as $sourceUrl => $rule) {
            $visited = [$sourceUrl];
            $current = $rule->target_url;
            $isLoop = false;

            while ($current && isset($rules[$current])) {
                if (in_array($current, $visited)) {
                    $isLoop = true;
                    $visited[] = $current;
                    break;
                }
                $visited[] = $current;
                $current = $rules[$current]->target_url;
            }

            if (count($visited) > 2 || $isLoop) {
                $chainKey = implode('|', array_slice($visited, 0, 2));
                if (!isset($chains[$chainKey])) {
                    $chains[$chainKey] = [
                        'start_url' => $sourceUrl,
                        'chain_urls' => $visited,
                        'chain_length' => count($visited) - 1,
                        'final_url' => $isLoop ? null : end($visited),
                        'final_status' => $isLoop ? null : ($rules[end($visited)]->http_status ?? null),
                        'is_loop' => $isLoop,
                        'severity' => $isLoop || count($visited) > 4 ? 'critical' : 'warning',
                    ];
                }
            }
        }

        foreach ($chains as $chain) {
            RedirectChain::create(array_merge($chain, [
                'redirect_project_id' => $project->id,
            ]));
        }

        $project->update(['total_chains' => count($chains)]);
    }

    /**
     * Check all monitors for health.
     */
    public function checkMonitors(RedirectProject $project): void
    {
        $monitors = $project->monitors()->get();

        foreach ($monitors as $monitor) {
            try {
                $response = Http::timeout(15)
                    ->withOptions(['allow_redirects' => false])
                    ->get($monitor->url);

                $actualStatus = $response->status();
                $actualTarget = $response->header('Location');

                $isHealthy = $actualStatus === $monitor->expected_status
                    && rtrim($actualTarget ?? '', '/') === rtrim($monitor->expected_target, '/');

                $monitor->update([
                    'actual_status' => $actualStatus,
                    'actual_target' => $actualTarget,
                    'is_healthy' => $isHealthy,
                    'last_checked_at' => now(),
                ]);
            } catch (\Throwable $e) {
                $monitor->update([
                    'actual_status' => 0,
                    'is_healthy' => false,
                    'last_checked_at' => now(),
                ]);
            }
        }
    }
}
