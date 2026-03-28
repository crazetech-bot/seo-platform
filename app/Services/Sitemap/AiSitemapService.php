<?php

namespace App\Services\Sitemap;

use App\Models\AiKeywordCache;
use App\Models\SitemapProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiSitemapService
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
     * Analyze sitemap structure and provide recommendations.
     */
    public function analyzeStructure(SitemapProject $project): array
    {
        $cacheKey = md5("sitemap_structure:{$project->id}:{$project->updated_at}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $files = $project->files()->get(['url', 'type', 'url_count', 'is_valid', 'size_bytes']);
        $urlSample = $project->urls()->limit(100)->pluck('url')->toArray();
        $issueTypes = $project->issues()->open()
            ->selectRaw('issue_type, severity, COUNT(*) as count')
            ->groupBy('issue_type', 'severity')
            ->get()
            ->toArray();

        $fileList = $files->map(fn($f) => "{$f->url} (type: {$f->type}, urls: {$f->url_count}, valid: " . ($f->is_valid ? 'yes' : 'no') . ")")->implode("\n");
        $urlList = implode("\n", array_slice($urlSample, 0, 50));
        $issuesSummary = json_encode($issueTypes);

        $prompt = <<<PROMPT
You are an SEO sitemap expert. Analyze this website's sitemap structure and provide actionable recommendations.

Domain: {$project->domain}
Total sitemap files: {$files->count()}
Total URLs: {$project->total_urls}

Sitemap files:
{$fileList}

Sample URLs (first 50):
{$urlList}

Current issues:
{$issuesSummary}

Provide your analysis as JSON:
{
  "structure_assessment": "Brief assessment of the overall sitemap structure",
  "recommendations": [
    {
      "title": "Short title",
      "description": "Detailed recommendation",
      "impact": "high/medium/low",
      "category": "structure/urls/metadata/coverage"
    }
  ],
  "url_pattern_issues": ["Any URL patterns that suggest problems"],
  "suggested_sitemap_structure": "How the sitemaps should ideally be organized"
}

Return ONLY valid JSON.
PROMPT;

        $response = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($response);

        if (!empty($parsed)) {
            AiKeywordCache::store($cacheKey, 'sitemap_structure', $parsed, 1);
        }

        return $parsed;
    }

    /**
     * Prioritize missing URLs by importance.
     */
    public function prioritizeMissingUrls(SitemapProject $project, array $missingUrls): array
    {
        if (empty($missingUrls)) return [];

        $cacheKey = md5("sitemap_missing:{$project->id}:" . count($missingUrls));
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $urlList = implode("\n", array_slice(array_map(function ($u) {
            return "{$u['url']} (impressions: {$u['gsc_impressions']}, clicks: {$u['gsc_clicks']})";
        }, $missingUrls), 0, 100));

        $prompt = <<<PROMPT
You are an SEO expert. These pages are missing from the XML sitemap for {$project->domain}. Prioritize which ones should be added first.

Missing URLs with GSC data:
{$urlList}

For each URL, assess:
1. How important is this page likely to be based on its URL structure?
2. Should it be in the sitemap? (some pages may be intentionally excluded)
3. Priority: high/medium/low

Return ONLY valid JSON array:
[
  {
    "url": "the url",
    "priority": "high/medium/low",
    "reason": "Brief explanation",
    "page_type": "Inferred page type (homepage/category/product/blog/etc)"
  }
]
PROMPT;

        $response = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($response);

        if (!empty($parsed)) {
            AiKeywordCache::store($cacheKey, 'sitemap_missing_priority', $parsed, 1);
        }

        return $parsed;
    }

    /**
     * Generate an improvement plan based on issues and scores.
     */
    public function generateImprovementPlan(SitemapProject $project, array $issues, array $scores): array
    {
        $cacheKey = md5("sitemap_plan:{$project->id}:{$project->total_issues}");
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $issuesSummary = json_encode(array_slice($issues, 0, 30));
        $scoresSummary = json_encode($scores);

        $prompt = <<<PROMPT
You are an SEO expert. Create a step-by-step improvement plan for this sitemap.

Domain: {$project->domain}
Current health score: {$project->health_score}/100

Category scores:
{$scoresSummary}

Current issues (top 30):
{$issuesSummary}

Create a prioritized action plan. Return ONLY valid JSON:
{
  "summary": "1-2 sentence overview of sitemap health",
  "estimated_improvement": "Expected score increase if all steps completed",
  "steps": [
    {
      "order": 1,
      "title": "Step title",
      "description": "What to do and why",
      "impact": "high/medium/low",
      "effort": "low/medium/high",
      "estimated_score_gain": 5,
      "affected_urls": 0
    }
  ]
}
PROMPT;

        $response = $this->callClaude($prompt);
        $parsed = $this->parseJsonResponse($response);

        if (!empty($parsed)) {
            AiKeywordCache::store($cacheKey, 'sitemap_improvement_plan', $parsed, 1);
        }

        return $parsed;
    }

    /**
     * Call the Claude API.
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

    /**
     * Check if the AI service is configured.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }
}
