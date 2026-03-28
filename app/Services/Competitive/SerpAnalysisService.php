<?php

namespace App\Services\Competitive;

use App\Models\AiKeywordCache;
use App\Models\Competitor;
use App\Models\CompetitorSerpFeature;
use Illuminate\Support\Facades\Log;

class SerpAnalysisService
{
    private const CACHE_DAYS = 7;
    private const DAILY_LIMIT = 100;

    /**
     * Detect SERP features for a competitor's keywords.
     * Uses AI estimation since we don't have direct SERP API access.
     */
    public function analyzeSerpFeatures(Competitor $competitor, AiCompetitorService $aiService): int
    {
        $keywords = $competitor->keywords()
            ->whereNotNull('position')
            ->where('position', '<=', 20)
            ->pluck('keyword')
            ->toArray();

        if (empty($keywords)) {
            return 0;
        }

        // Process in batches of 20
        $stored = 0;
        foreach (array_chunk($keywords, 20) as $chunk) {
            $cacheKey = md5('serp_features:' . $competitor->id . ':' . implode('|', $chunk));
            $cached = AiKeywordCache::getCached($cacheKey);

            if ($cached) {
                $features = $cached;
            } else {
                $features = $aiService->detectSerpFeatures($competitor, $chunk);
                if (!empty($features)) {
                    AiKeywordCache::store($cacheKey, 'serp_features', $features, self::CACHE_DAYS);
                }
            }

            foreach ($features as $feature) {
                CompetitorSerpFeature::updateOrCreate(
                    [
                        'competitor_id' => $competitor->id,
                        'keyword' => $feature['keyword'],
                        'feature_type' => $feature['feature_type'],
                    ],
                    [
                        'url' => $feature['url'] ?? null,
                        'checked_at' => now(),
                    ]
                );
                $stored++;
            }
        }

        Log::info("Stored {$stored} SERP features for competitor {$competitor->domain}");

        return $stored;
    }

    /**
     * Get SERP feature summary for a competitor.
     *
     * @return array<string, int>
     */
    public function getFeatureSummary(Competitor $competitor): array
    {
        return $competitor->serpFeatures()
            ->select('feature_type')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('feature_type')
            ->pluck('count', 'feature_type')
            ->toArray();
    }

    /**
     * Get keywords with a specific SERP feature.
     */
    public function getKeywordsForFeature(Competitor $competitor, string $featureType)
    {
        return $competitor->serpFeatures()
            ->where('feature_type', $featureType)
            ->orderByDesc('checked_at')
            ->get();
    }

    /**
     * Compare SERP features between two competitors.
     *
     * @return array{ours: array, theirs: array, shared: array}
     */
    public function compareSerpFeatures(Competitor $competitor, array $ourFeatures): array
    {
        $theirFeatures = $this->getFeatureSummary($competitor);

        $allTypes = array_unique(array_merge(array_keys($ourFeatures), array_keys($theirFeatures)));
        $comparison = [];

        foreach ($allTypes as $type) {
            $comparison[$type] = [
                'ours' => $ourFeatures[$type] ?? 0,
                'theirs' => $theirFeatures[$type] ?? 0,
            ];
        }

        return $comparison;
    }
}
