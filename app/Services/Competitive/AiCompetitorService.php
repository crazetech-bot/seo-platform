<?php

namespace App\Services\Competitive;

use App\Models\AiKeywordCache;
use App\Models\Competitor;
use App\Models\CompetitorProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiCompetitorService
{
    private string $apiKey;
    private string $model;
    private string $apiUrl = 'https://api.anthropic.com/v1/messages';

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.api_key') ?? '';
        $this->model = config('services.anthropic.model') ?? 'claude-sonnet-4-20250514';
    }

    /**
     * Check if AI service is configured.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    // ── Feature A: Competitor Profiling ──

    /**
     * Generate an AI profile of a competitor domain.
     *
     * @return array{primary_market: string, content_strategy: string, strengths: array, weaknesses: array, estimated_monthly_traffic: int, top_content_types: array, recommended_attack_points: array}
     */
    public function profileCompetitor(Competitor $competitor, array $keywordSample = []): array
    {
        $cacheKey = md5("competitor_profile:{$competitor->id}:{$competitor->domain}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $keywordContext = '';
        if (!empty($keywordSample)) {
            $top = array_slice($keywordSample, 0, 30);
            $keywordContext = "\nTop keywords they rank for: " . implode(', ', array_column($top, 'keyword'));
        }

        $prompt = <<<PROMPT
You are an expert competitive SEO analyst. Profile this competitor domain.

Competitor domain: {$competitor->domain}
Our domain: {$competitor->project->my_domain}
{$keywordContext}

Analyze and return ONLY valid JSON:
{
  "primary_market": "country or region they focus on",
  "content_strategy": "blog/landing pages/tools/news/e-commerce",
  "strengths": ["strength 1", "strength 2", "strength 3"],
  "weaknesses": ["weakness 1", "weakness 2", "weakness 3"],
  "estimated_monthly_traffic": 50000,
  "top_content_types": ["blog posts", "product pages"],
  "recommended_attack_points": ["specific actionable recommendation 1", "recommendation 2", "recommendation 3"]
}
PROMPT;

        $result = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($result);

        if (!empty($parsed) && isset($parsed['primary_market'])) {
            AiKeywordCache::store($cacheKey, 'competitor_profile', $parsed, 7);
            return $parsed;
        }

        return [
            'primary_market' => 'Unknown',
            'content_strategy' => 'Unknown',
            'strengths' => [],
            'weaknesses' => [],
            'estimated_monthly_traffic' => 0,
            'top_content_types' => [],
            'recommended_attack_points' => [],
        ];
    }

    // ── Feature A2: Keyword Discovery ──

    /**
     * Discover keywords a competitor likely ranks for using AI.
     * Stores results in competitor_keywords table.
     *
     * @return int Number of keywords discovered
     */
    public function discoverCompetitorKeywords(Competitor $competitor, array $ourKeywords = []): int
    {
        $cacheKey = md5("competitor_keywords:{$competitor->id}:{$competitor->domain}");
        $cached = AiKeywordCache::getCached($cacheKey);

        if (!$cached) {
            $ourContext = '';
            if (!empty($ourKeywords)) {
                $sample = implode(', ', array_slice(array_column($ourKeywords, 'keyword'), 0, 30));
                $ourContext = "\nOur domain ({$competitor->project->my_domain}) ranks for keywords like: {$sample}";
            }

            $prompt = <<<PROMPT
You are an expert SEO competitive intelligence analyst. Estimate the top keywords this competitor domain likely ranks for in Google search.

Competitor domain: {$competitor->domain}
{$ourContext}

Based on the domain name, industry, and likely content, return ONLY a valid JSON array of 30-50 estimated keywords:
[
  {
    "keyword": "example keyword phrase",
    "position": 5,
    "search_volume": 2400,
    "keyword_difficulty": 45.5,
    "cpc": 1.20,
    "intent_type": "informational",
    "url": "https://{$competitor->domain}/likely-page"
  }
]

Rules:
- position: estimated Google ranking (1-100)
- search_volume: estimated monthly searches
- keyword_difficulty: 0-100 score
- cpc: estimated cost per click in USD
- intent_type: one of informational, commercial, transactional, navigational
- url: most likely landing page URL on their domain
- Focus on keywords relevant to their primary business
- Include a mix of head terms and long-tail keywords
- Be realistic with position estimates
PROMPT;

            $result = $this->callClaude($prompt);
            $cached = $this->parseJsonResponse($result);

            if (!empty($cached) && is_array($cached) && isset($cached[0]['keyword'])) {
                AiKeywordCache::store($cacheKey, 'competitor_keywords', $cached, 7);
            } else {
                return 0;
            }
        }

        $count = 0;
        foreach ($cached as $kw) {
            if (empty($kw['keyword'])) continue;

            \App\Models\CompetitorKeyword::updateOrCreate(
                [
                    'competitor_id' => $competitor->id,
                    'keyword' => $kw['keyword'],
                ],
                [
                    'position' => $kw['position'] ?? null,
                    'search_volume' => $kw['search_volume'] ?? null,
                    'keyword_difficulty' => $kw['keyword_difficulty'] ?? null,
                    'cpc' => $kw['cpc'] ?? null,
                    'intent_type' => $kw['intent_type'] ?? null,
                    'url' => $kw['url'] ?? null,
                    'checked_at' => now(),
                ]
            );
            $count++;
        }

        return $count;
    }

    // ── Feature B: Keyword Gap Analysis ──

    /**
     * AI-powered keyword gap analysis.
     *
     * @return array{gaps_to_fill: array, keywords_to_improve: array, our_advantages: array, quick_wins: array}
     */
    public function analyzeKeywordGaps(CompetitorProject $project, array $ourKeywords, array $theirKeywords): array
    {
        $cacheKey = md5("keyword_gaps:{$project->id}:" . count($ourKeywords) . ':' . count($theirKeywords));
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $ourSample = implode(', ', array_slice(array_column($ourKeywords, 'keyword'), 0, 40));
        $theirSample = implode(', ', array_slice(array_column($theirKeywords, 'keyword'), 0, 40));

        $prompt = <<<PROMPT
You are an SEO gap analysis expert. Compare these keyword sets and identify opportunities.

Our domain: {$project->my_domain}
Our top keywords: {$ourSample}

Competitor keywords: {$theirSample}

Identify and return ONLY valid JSON:
{
  "gaps_to_fill": [{"keyword": "keyword they have we don't", "priority": "high", "reason": "why"}],
  "keywords_to_improve": [{"keyword": "keyword we both rank for", "reason": "they rank higher because..."}],
  "our_advantages": [{"keyword": "keyword we rank better", "reason": "why we're winning"}],
  "quick_wins": [{"keyword": "easy win keyword", "action": "specific action to take", "estimated_difficulty": "low"}],
  "summary": "2-3 sentence strategic summary"
}

Limit to top 10 items per category. Focus on actionable insights.
PROMPT;

        $result = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($result);

        if (!empty($parsed) && isset($parsed['gaps_to_fill'])) {
            AiKeywordCache::store($cacheKey, 'keyword_gaps', $parsed, 7);
            return $parsed;
        }

        return ['gaps_to_fill' => [], 'keywords_to_improve' => [], 'our_advantages' => [], 'quick_wins' => [], 'summary' => ''];
    }

    // ── Feature C: Ad Campaign Intelligence ──

    /**
     * Analyze competitor ad campaign patterns.
     *
     * @return array{ad_themes: array, value_propositions: array, likely_keywords: array, tone: string, counter_messaging: array}
     */
    public function analyzeAdCampaigns(Competitor $competitor, array $adSamples = []): array
    {
        $cacheKey = md5("ad_intelligence:{$competitor->id}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $adContext = '';
        if (!empty($adSamples)) {
            $adContext = "\nKnown ad samples:\n";
            foreach (array_slice($adSamples, 0, 10) as $ad) {
                $adContext .= "- Headline: {$ad['headline']}, Description: {$ad['description']}\n";
            }
        }

        $prompt = <<<PROMPT
You are a paid search advertising analyst. Analyze this competitor's likely ad strategy.

Competitor domain: {$competitor->domain}
Industry context: Based on domain name and known content
{$adContext}

Return ONLY valid JSON:
{
  "ad_themes": [{"theme": "theme name", "description": "what they emphasize", "frequency": "high/medium/low"}],
  "value_propositions": ["prop 1", "prop 2", "prop 3"],
  "likely_keywords": [{"keyword": "keyword", "bid_estimate": "high/medium/low", "intent": "commercial/transactional"}],
  "tone": "aggressive/friendly/technical/benefit-led",
  "counter_messaging": [{"angle": "counter angle", "message": "suggested ad copy for our domain", "why": "reasoning"}]
}
PROMPT;

        $result = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($result);

        if (!empty($parsed) && isset($parsed['ad_themes'])) {
            AiKeywordCache::store($cacheKey, 'ad_intelligence', $parsed, 14);
            return $parsed;
        }

        return ['ad_themes' => [], 'value_propositions' => [], 'likely_keywords' => [], 'tone' => 'unknown', 'counter_messaging' => []];
    }

    // ── Feature D: SERP Feature Opportunity Map ──

    /**
     * Detect SERP features for a set of keywords.
     *
     * @return array<int, array{keyword: string, feature_type: string, url: string|null}>
     */
    public function detectSerpFeatures(Competitor $competitor, array $keywords): array
    {
        $keywordList = implode(', ', $keywords);

        $prompt = <<<PROMPT
You are an SEO SERP analysis expert. For each keyword, identify which Google SERP features the competitor domain likely appears in.

Competitor domain: {$competitor->domain}
Keywords: {$keywordList}

SERP feature types: featured_snippet, people_also_ask, image_pack, local_pack, ai_overview, video, top_stories, site_links, knowledge_panel

Return ONLY a valid JSON array. Only include features that are likely present for this domain:
[{"keyword": "keyword", "feature_type": "featured_snippet", "url": "likely URL or null"}]

Be conservative — only flag features where there's a strong signal the domain would appear.
PROMPT;

        $result = $this->callClaude($prompt);
        return $this->parseJsonResponse($result);
    }

    /**
     * Get SERP feature opportunity recommendations.
     *
     * @return array<int, array{feature_type: string, how_to_win: string, content_format: string, difficulty: string, priority: int}>
     */
    public function getSerpOpportunityMap(array $featureSummary, string $ourDomain): array
    {
        $cacheKey = md5("serp_opportunities:{$ourDomain}:" . json_encode($featureSummary));
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $featureList = json_encode($featureSummary);

        $prompt = <<<PROMPT
You are an SEO strategist. Based on these SERP features our competitors own, recommend how we can win them.

Our domain: {$ourDomain}
Competitor SERP features detected: {$featureList}

For each feature type, return ONLY valid JSON array:
[{
  "feature_type": "featured_snippet",
  "how_to_win": "Specific actionable steps to win this feature",
  "content_format": "list/table/paragraph/video/faq",
  "difficulty": "easy/medium/hard",
  "priority": 8
}]

Priority is 1-10 (10 = highest priority). Focus on achievable wins.
PROMPT;

        $result = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($result);

        if (!empty($parsed)) {
            AiKeywordCache::store($cacheKey, 'serp_opportunities', $parsed, 14);
        }

        return $parsed;
    }

    // ── Feature E: Competitive Dynamics ──

    /**
     * Analyze competitive dynamics and changes.
     *
     * @return array{trend_analysis: string, alerts: array, recommendations: array}
     */
    public function analyzeDynamics(Competitor $competitor, array $snapshots): array
    {
        $cacheKey = md5("dynamics:{$competitor->id}:" . count($snapshots));
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $snapshotContext = json_encode(array_slice($snapshots, -12));

        $prompt = <<<PROMPT
You are an SEO competitive intelligence analyst. Analyze these competitor metric trends.

Competitor: {$competitor->domain}
Recent metric snapshots (chronological): {$snapshotContext}

Metrics tracked: total_keywords, avg_position, estimated_traffic, keyword_overlap

Return ONLY valid JSON:
{
  "trend_analysis": "2-3 sentence summary of what's happening",
  "alerts": [{"type": "growth/decline/change", "message": "what changed", "severity": "high/medium/low"}],
  "recommendations": [{"action": "what we should do", "urgency": "immediate/soon/monitor", "reason": "why"}]
}
PROMPT;

        $result = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($result);

        if (!empty($parsed) && isset($parsed['trend_analysis'])) {
            AiKeywordCache::store($cacheKey, 'dynamics_analysis', $parsed, 3);
            return $parsed;
        }

        return ['trend_analysis' => 'Insufficient data for analysis.', 'alerts' => [], 'recommendations' => []];
    }

    /**
     * Call the Claude API.
     */
    private function callClaude(string $prompt): string
    {
        if (empty($this->apiKey)) {
            Log::warning('Anthropic API key not configured for competitor analysis');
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
                return $response->json('content.0.text') ?? '[]';
            }

            Log::error('Claude API failed for competitor analysis', [
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 500),
            ]);

            return '[]';
        } catch (\Throwable $e) {
            Log::error('Claude API exception', ['error' => $e->getMessage()]);
            return '[]';
        }
    }

    /**
     * Parse JSON response from Claude.
     */
    private function parseJsonResponse(string $response): array
    {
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
}
