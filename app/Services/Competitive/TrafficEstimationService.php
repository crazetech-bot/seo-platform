<?php

namespace App\Services\Competitive;

use App\Models\AiKeywordCache;
use App\Models\Competitor;
use App\Models\CompetitorTraffic;
use Illuminate\Support\Facades\Log;

class TrafficEstimationService
{
    /**
     * Estimate traffic distribution by country/continent for a competitor.
     */
    public function estimateTraffic(Competitor $competitor, AiCompetitorService $aiService): int
    {
        $cacheKey = md5("traffic_estimation:{$competitor->id}:{$competitor->domain}");
        $cached = AiKeywordCache::getCached($cacheKey);

        if ($cached) {
            $countries = $cached;
        } else {
            $countries = $this->getTrafficEstimateFromAi($competitor, $aiService);
            if (!empty($countries)) {
                AiKeywordCache::store($cacheKey, 'traffic_estimation', $countries, 14);
            }
        }

        $stored = 0;
        foreach ($countries as $country) {
            CompetitorTraffic::updateOrCreate(
                [
                    'competitor_id' => $competitor->id,
                    'country_code' => $country['country_code'],
                ],
                [
                    'country_name' => $country['country_name'],
                    'continent' => $country['continent'] ?? null,
                    'traffic_share' => $country['traffic_share'] ?? 0,
                    'estimated_visits' => $country['estimated_visits'] ?? 0,
                    'trend' => $country['trend'] ?? null,
                    'checked_at' => now(),
                ]
            );
            $stored++;
        }

        return $stored;
    }

    /**
     * Get traffic distribution grouped by continent.
     *
     * @return array<string, array{traffic_share: float, visits: int, countries: int}>
     */
    public function getContinentBreakdown(Competitor $competitor): array
    {
        $traffic = $competitor->traffic()
            ->orderByDesc('traffic_share')
            ->get();

        $continents = [];
        foreach ($traffic as $t) {
            $continent = $t->continent ?? 'Other';
            if (!isset($continents[$continent])) {
                $continents[$continent] = ['traffic_share' => 0, 'visits' => 0, 'countries' => 0];
            }
            $continents[$continent]['traffic_share'] += $t->traffic_share;
            $continents[$continent]['visits'] += $t->estimated_visits;
            $continents[$continent]['countries']++;
        }

        arsort($continents);
        return $continents;
    }

    /**
     * Get top countries by traffic for a competitor.
     */
    public function getTopCountries(Competitor $competitor, int $limit = 10)
    {
        return $competitor->traffic()
            ->orderByDesc('traffic_share')
            ->limit($limit)
            ->get();
    }

    /**
     * Compare traffic distribution between our domain and a competitor.
     *
     * @return array<string, array{ours: float, theirs: float, gap: float}>
     */
    public function compareTraffic(Competitor $competitor, array $ourTraffic): array
    {
        $theirTraffic = $competitor->traffic()
            ->pluck('traffic_share', 'country_code')
            ->toArray();

        $allCountries = array_unique(array_merge(array_keys($ourTraffic), array_keys($theirTraffic)));
        $comparison = [];

        foreach ($allCountries as $code) {
            $ours = $ourTraffic[$code] ?? 0;
            $theirs = $theirTraffic[$code] ?? 0;
            $comparison[$code] = [
                'ours' => round($ours, 3),
                'theirs' => round($theirs, 3),
                'gap' => round($theirs - $ours, 3),
            ];
        }

        uasort($comparison, fn($a, $b) => abs($b['gap']) <=> abs($a['gap']));
        return $comparison;
    }

    /**
     * Use Claude AI to estimate traffic distribution.
     */
    private function getTrafficEstimateFromAi(Competitor $competitor, AiCompetitorService $aiService): array
    {
        // Gather keyword context
        $topKeywords = $competitor->keywords()
            ->whereNotNull('position')
            ->orderBy('position')
            ->limit(30)
            ->pluck('keyword')
            ->implode(', ');

        $prompt = <<<PROMPT
You are a web traffic analysis expert. Estimate the geographic traffic distribution for this domain.

Domain: {$competitor->domain}
Top ranking keywords: {$topKeywords}

Estimate the top 10 countries by traffic share. Consider:
- The domain TLD and language
- The types of keywords they rank for
- Industry and market patterns

Return ONLY valid JSON array:
[{
  "country_code": "US",
  "country_name": "United States",
  "continent": "North America",
  "traffic_share": 0.35,
  "estimated_visits": 35000,
  "trend": [30000, 32000, 33000, 34000, 35000, 35000]
}]

traffic_share should sum to approximately 1.0 across all countries.
trend is last 6 months of estimated monthly visits.
PROMPT;

        // Use the AI service's internal call method via a public wrapper
        if (!$aiService->isConfigured()) {
            return $this->getDefaultEstimate($competitor->domain);
        }

        // We need to use Http directly since callClaude is private
        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'x-api-key' => config('services.anthropic.api_key') ?? '',
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model') ?? 'claude-sonnet-4-20250514',
                'max_tokens' => 4096,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if ($response->successful()) {
                $text = $response->json('content.0.text') ?? '[]';
                $text = trim($text);
                if (str_starts_with($text, '```')) {
                    $text = preg_replace('/^```(?:json)?\s*/', '', $text);
                    $text = preg_replace('/\s*```$/', '', $text);
                }
                $decoded = json_decode(trim($text), true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
            Log::error('Traffic estimation AI failed', ['error' => $e->getMessage()]);
        }

        return $this->getDefaultEstimate($competitor->domain);
    }

    /**
     * Fallback default traffic estimate based on domain TLD.
     */
    private function getDefaultEstimate(string $domain): array
    {
        $tld = pathinfo($domain, PATHINFO_EXTENSION);

        // Basic TLD-based estimation
        $primary = match ($tld) {
            'my' => ['MY', 'Malaysia', 'Asia'],
            'uk', 'co.uk' => ['GB', 'United Kingdom', 'Europe'],
            'de' => ['DE', 'Germany', 'Europe'],
            'jp' => ['JP', 'Japan', 'Asia'],
            'au' => ['AU', 'Australia', 'Oceania'],
            default => ['US', 'United States', 'North America'],
        };

        return [
            ['country_code' => $primary[0], 'country_name' => $primary[1], 'continent' => $primary[2], 'traffic_share' => 0.45, 'estimated_visits' => 0, 'trend' => null],
            ['country_code' => 'US', 'country_name' => 'United States', 'continent' => 'North America', 'traffic_share' => 0.20, 'estimated_visits' => 0, 'trend' => null],
            ['country_code' => 'GB', 'country_name' => 'United Kingdom', 'continent' => 'Europe', 'traffic_share' => 0.10, 'estimated_visits' => 0, 'trend' => null],
            ['country_code' => 'IN', 'country_name' => 'India', 'continent' => 'Asia', 'traffic_share' => 0.08, 'estimated_visits' => 0, 'trend' => null],
            ['country_code' => 'CA', 'country_name' => 'Canada', 'continent' => 'North America', 'traffic_share' => 0.05, 'estimated_visits' => 0, 'trend' => null],
        ];
    }
}
