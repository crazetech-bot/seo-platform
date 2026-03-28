<?php

namespace App\Services\Keywords;

use App\Models\AiKeywordCache;
use App\Models\Keyword;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiKeywordService
{
    private string $apiKey;
    private string $model;
    private string $apiUrl = 'https://api.anthropic.com/v1/messages';

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.api_key') ?? '';
        $this->model = config('services.anthropic.model', 'claude-sonnet-4-20250514');
    }

    /**
     * Feature A — Generate keyword ideas from a seed keyword or topic.
     *
     * @return array<int, array{keyword: string, estimated_intent: string, why_you_can_win: string, suggested_content_type: string, priority: string}>
     */
    public function generateKeywordIdeas(string $seedKeyword, Project $project, int $count = 20): array
    {
        $cacheKey = md5("ideas:{$project->id}:{$seedKeyword}:{$count}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $existingKeywords = Keyword::where('project_id', $project->id)
            ->pluck('keyword')
            ->take(50)
            ->implode(', ');

        $prompt = <<<PROMPT
You are an expert SEO keyword researcher. Generate {$count} keyword ideas based on the seed keyword/topic.

Seed keyword: "{$seedKeyword}"
Domain: {$project->domain}
Existing keywords the site already ranks for: {$existingKeywords}

For each keyword idea, provide:
1. keyword — the exact search query users would type
2. estimated_intent — one of: informational, navigational, commercial, transactional
3. why_you_can_win — a brief reasoning why this domain could rank for it
4. suggested_content_type — one of: blog, landing_page, faq, comparison, guide, tool
5. priority — one of: high, medium, low

Focus on:
- Long-tail keywords with commercial or transactional intent
- Questions users ask (for featured snippet opportunities)
- Keywords where the domain's existing content gives topical authority
- Gaps the domain isn't covering yet

Return ONLY a valid JSON array with no other text. Example:
[{"keyword":"example query","estimated_intent":"informational","why_you_can_win":"reasoning","suggested_content_type":"blog","priority":"high"}]
PROMPT;

        $result = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($result);

        if (!empty($parsed)) {
            AiKeywordCache::store($cacheKey, 'keyword_ideas', $parsed, 30);
        }

        return $parsed;
    }

    /**
     * Feature B — Classify search intent for a batch of keywords.
     *
     * @param array<string> $keywords
     * @return array<string, string> keyword => intent mapping
     */
    public function classifyIntent(array $keywords): array
    {
        if (empty($keywords)) return [];

        // Process in batches of 50
        $results = [];
        foreach (array_chunk($keywords, 50) as $chunk) {
            $cacheKey = md5('intent:' . implode('|', $chunk));
            $cached = AiKeywordCache::getCached($cacheKey);

            if ($cached) {
                $results = array_merge($results, $cached);
                continue;
            }

            $keywordList = implode("\n", array_map(fn($k) => "- {$k}", $chunk));

            $prompt = <<<PROMPT
Classify the search intent for each keyword below. Intent types:
- informational: user wants to learn something
- navigational: user wants a specific website or page
- commercial: user is researching/comparing before buying
- transactional: user is ready to buy, sign up, or take action

Keywords:
{$keywordList}

Return ONLY a valid JSON object mapping each keyword to its intent. Example:
{"how to audit a website":"informational","best seo tools":"commercial"}
PROMPT;

            $response = $this->callClaude($prompt);
            $parsed = $this->parseJsonResponse($response);

            if (is_array($parsed) && !empty($parsed)) {
                AiKeywordCache::store($cacheKey, 'intent_classification', $parsed, 30);
                $results = array_merge($results, $parsed);
            }
        }

        return $results;
    }

    /**
     * Feature C — Estimate keyword difficulty when no third-party data available.
     *
     * @return array{difficulty: float, confidence: string, reasoning: string}
     */
    public function estimateDifficulty(string $keyword, ?float $currentPosition = null, ?float $ctr = null): array
    {
        $cacheKey = md5("difficulty:{$keyword}:{$currentPosition}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $signals = "Keyword: \"{$keyword}\"";
        if ($currentPosition !== null) {
            $signals .= "\nCurrent ranking position: {$currentPosition}";
        }
        if ($ctr !== null) {
            $signals .= "\nCurrent CTR: " . round($ctr * 100, 2) . "%";
        }

        $prompt = <<<PROMPT
Estimate the SEO keyword difficulty (0-100) for ranking on page 1 of Google.

{$signals}

Consider:
- Keyword length (shorter = usually harder)
- Commercial intent keywords are more competitive
- Branded terms are near-impossible for non-brand sites
- Long-tail keywords (3+ words) are typically easier
- Question-based keywords often have lower competition
- If already ranking, current position indicates competitive ability

Return ONLY a valid JSON object:
{"difficulty": 45, "confidence": "medium", "reasoning": "Brief explanation"}

Confidence levels: "high" (has GSC data), "medium" (AI estimate with some signals), "low" (seed only, no data)
PROMPT;

        $response = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($response);

        if (is_array($parsed) && isset($parsed['difficulty'])) {
            AiKeywordCache::store($cacheKey, 'difficulty_estimate', $parsed, 30);
            return $parsed;
        }

        return ['difficulty' => 50, 'confidence' => 'low', 'reasoning' => 'Default estimate'];
    }

    /**
     * Feature D — Forecast traffic potential for a keyword at a target position.
     *
     * @return array{current_traffic: int, forecasted_traffic: int, traffic_gain: int, ctr_at_target: float}
     */
    public function forecastTraffic(
        string $keyword,
        int $searchVolume,
        ?int $currentPosition = null,
        int $targetPosition = 1
    ): array {
        // Standard CTR curve (Google organic)
        $ctrCurve = [
            1 => 0.28, 2 => 0.15, 3 => 0.11,
            4 => 0.07, 5 => 0.05, 6 => 0.04,
            7 => 0.035, 8 => 0.03, 9 => 0.025, 10 => 0.02,
        ];

        $currentCtr = 0;
        if ($currentPosition !== null && $currentPosition > 0) {
            $currentCtr = $ctrCurve[min((int)$currentPosition, 10)] ?? 0.01;
            if ($currentPosition > 10) {
                $currentCtr = max(0.005, 0.02 - ($currentPosition - 10) * 0.001);
            }
        }

        $targetCtr = $ctrCurve[min($targetPosition, 10)] ?? 0.01;

        $currentTraffic = (int) round($searchVolume * $currentCtr);
        $forecastedTraffic = (int) round($searchVolume * $targetCtr);

        return [
            'keyword' => $keyword,
            'search_volume' => $searchVolume,
            'current_position' => $currentPosition,
            'target_position' => $targetPosition,
            'current_ctr' => round($currentCtr, 4),
            'target_ctr' => round($targetCtr, 4),
            'current_traffic' => $currentTraffic,
            'forecasted_traffic' => $forecastedTraffic,
            'traffic_gain' => $forecastedTraffic - $currentTraffic,
        ];
    }

    /**
     * Feature E — Build a topic cluster around a pillar topic.
     *
     * @return array{pillar: array, clusters: array, linking_structure: array, total_volume: int}
     */
    public function buildTopicCluster(string $pillarTopic, Project $project): array
    {
        $cacheKey = md5("cluster:{$project->id}:{$pillarTopic}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $prompt = <<<PROMPT
You are an SEO content strategist. Build a topic cluster around the pillar topic for this domain.

Pillar topic: "{$pillarTopic}"
Domain: {$project->domain}

Generate:
1. One pillar page keyword (high volume, broad topic)
2. 8-12 cluster page keywords (specific, long-tail subtopics)
3. A suggested internal linking structure

For each keyword provide:
- keyword: the exact search query
- estimated_volume: monthly search volume estimate
- difficulty: 0-100 difficulty estimate
- content_type: blog/guide/faq/comparison/tool/landing_page
- intent: informational/commercial/transactional

Return ONLY valid JSON:
{
  "pillar": {"keyword":"main topic","estimated_volume":5000,"difficulty":65,"content_type":"guide","intent":"informational"},
  "clusters": [
    {"keyword":"subtopic 1","estimated_volume":500,"difficulty":30,"content_type":"blog","intent":"informational"}
  ],
  "linking_structure": [
    {"from":"subtopic 1","to":"main topic","anchor_suggestion":"anchor text"}
  ],
  "total_estimated_volume": 8500,
  "avg_difficulty": 35
}
PROMPT;

        $response = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($response);

        if (is_array($parsed) && isset($parsed['pillar'])) {
            AiKeywordCache::store($cacheKey, 'topic_cluster', $parsed, 30);
            return $parsed;
        }

        return ['pillar' => [], 'clusters' => [], 'linking_structure' => [], 'total_estimated_volume' => 0, 'avg_difficulty' => 0];
    }

    /**
     * Generate an AI recommendation for a keyword opportunity.
     */
    public function getKeywordRecommendation(Keyword $keyword): array
    {
        $cacheKey = md5("recommendation:{$keyword->id}:{$keyword->avg_position}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $prompt = <<<PROMPT
As an SEO strategist, provide a brief actionable recommendation for this keyword.

Keyword: "{$keyword->keyword}"
Current position: {$keyword->avg_position}
Impressions: {$keyword->total_impressions}
CTR: {$keyword->avg_ctr}
Intent: {$keyword->intent_type}
Page URL: {$keyword->page_url}

Provide:
1. What specific action to take (2-3 sentences max)
2. Expected impact (high/medium/low)
3. Estimated effort (hours or days)
4. Content type suggestion

Return ONLY valid JSON:
{"action":"Brief actionable recommendation","impact":"high","effort":"2-4 hours","content_type":"blog"}
PROMPT;

        $response = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($response);

        if (is_array($parsed) && isset($parsed['action'])) {
            AiKeywordCache::store($cacheKey, 'recommendation', $parsed, 14);
            return $parsed;
        }

        return ['action' => 'Optimize existing content for this keyword.', 'impact' => 'medium', 'effort' => 'Unknown', 'content_type' => 'blog'];
    }

    /**
     * Call the Claude API with a prompt and return the text response.
     */
    private function callClaude(string $prompt): string
    {
        if (empty($this->apiKey)) {
            Log::warning('Anthropic API key not configured');
            return '[]';
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(60)->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 4096,
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

            if ($response->successful()) {
                $body = $response->json();
                return $body['content'][0]['text'] ?? '[]';
            }

            Log::error('Claude API request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return '[]';
        } catch (\Throwable $e) {
            Log::error('Claude API exception', ['error' => $e->getMessage()]);
            return '[]';
        }
    }

    /**
     * Parse a JSON response from Claude, handling markdown code blocks.
     */
    private function parseJsonResponse(string $response): array
    {
        // Strip markdown code fences if present
        $response = trim($response);
        if (str_starts_with($response, '```')) {
            $response = preg_replace('/^```(?:json)?\s*/', '', $response);
            $response = preg_replace('/\s*```$/', '', $response);
        }

        $decoded = json_decode(trim($response), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('Failed to parse Claude JSON response', [
                'error' => json_last_error_msg(),
                'response' => substr($response, 0, 500),
            ]);
            return [];
        }

        return $decoded;
    }

    /**
     * Check if the AI service is configured and available.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }
}
