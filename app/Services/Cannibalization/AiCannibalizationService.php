<?php

namespace App\Services\Cannibalization;

use App\Models\AiKeywordCache;
use App\Models\CannibalizationGroup;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiCannibalizationService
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
     * Generate AI recommendation for a cannibalization group.
     */
    public function generateRecommendation(CannibalizationGroup $group): ?array
    {
        $cacheKey = md5("cannibal:{$group->id}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $group->load('urls');

        $urlsInfo = $group->urls->map(function ($url) {
            return "- URL: {$url->url}\n  Clicks: {$url->clicks} | Impressions: {$url->impressions} | Avg Position: {$url->avg_position} | CTR: " . round($url->ctr * 100, 2) . "% | Currently marked primary: " . ($url->is_primary ? 'Yes' : 'No');
        })->implode("\n");

        $prompt = <<<PROMPT
You are an expert SEO strategist specializing in keyword cannibalization resolution.

Analyze the following keyword cannibalization issue and provide a specific action plan.

**Cannibalized Keyword:** "{$group->keyword}"
**Severity:** {$group->severity}
**Total Clicks:** {$group->total_clicks}
**Total Impressions:** {$group->total_impressions}
**Average Position:** {$group->avg_position}

**Competing URLs:**
{$urlsInfo}

Provide your recommendation as a JSON object with exactly this structure:
{
  "primary_url": "the URL that should be the canonical winner",
  "action_plan": [
    {
      "url": "the URL this action applies to",
      "action": "one of: keep_as_primary, 301_redirect, consolidate_content, differentiate_angle, add_noindex, add_canonical",
      "reason": "brief explanation of why this action is recommended"
    }
  ],
  "summary": "A 2-3 sentence summary of the overall recommendation and expected impact"
}

Important:
- Choose the URL with the best combination of clicks, impressions, and position as primary
- For non-primary URLs, recommend the most appropriate action based on content overlap
- Be specific about what content to consolidate or how to differentiate
- Return ONLY the JSON, no markdown fences
PROMPT;

        $text = $this->callClaude($prompt);
        $result = $this->parseJsonResponse($text);

        if ($result) {
            AiKeywordCache::store($cacheKey, $result, 1);
        }

        return $result;
    }

    private function callClaude(string $prompt, int $maxTokens = 4096): ?string
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->timeout(60)->post($this->apiUrl, [
            'model' => $this->model,
            'max_tokens' => $maxTokens,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ]);

        if (!$response->successful()) {
            Log::error('Claude API error', ['status' => $response->status(), 'body' => $response->body()]);
            return null;
        }

        return $response->json('content.0.text');
    }

    private function parseJsonResponse(?string $text): ?array
    {
        if (!$text) return null;
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', trim($text));
        $decoded = json_decode($text, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }
}
