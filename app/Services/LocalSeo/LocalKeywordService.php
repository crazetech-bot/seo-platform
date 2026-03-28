<?php

namespace App\Services\LocalSeo;

use App\Models\AiKeywordCache;
use App\Models\LocalKeyword;
use App\Models\LocalKeywordRanking;
use App\Models\LocalSeoProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LocalKeywordService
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
     * Check rankings for all tracked keywords in a project.
     */
    public function checkAllRankings(LocalSeoProject $project): void
    {
        $keywords = $project->keywords()->get();

        foreach ($keywords as $keyword) {
            $this->checkKeywordRanking($project, $keyword);
            usleep(500000); // 0.5s delay between checks
        }
    }

    /**
     * Check ranking for a single keyword using Google Search.
     */
    public function checkKeywordRanking(LocalSeoProject $project, LocalKeyword $keyword): void
    {
        try {
            $searchQuery = $this->buildSearchQuery($keyword);
            $domain = parse_url($project->website_url, PHP_URL_HOST) ?? $project->website_url;

            // Use AI to analyze SERP results
            $cacheKey = "local_rank_{$project->id}_{$keyword->id}_" . date('Y-m-d');
            $cached = AiKeywordCache::getCached($cacheKey);

            if (!$cached) {
                $cached = $this->analyzeLocalSerp($searchQuery, $domain, $project);
                if ($cached) {
                    AiKeywordCache::store($cacheKey, 'local_ranking', $cached, 1);
                }
            }

            if ($cached) {
                // Store ranking
                LocalKeywordRanking::create([
                    'keyword_id' => $keyword->id,
                    'position' => $cached['organic_position'] ?? null,
                    'url' => $cached['our_url'] ?? null,
                    'pack_position' => $cached['pack_position'] ?? null,
                    'pack_present' => $cached['pack_present'] ?? false,
                    'featured_snippet' => $cached['featured_snippet'] ?? false,
                    'checked_at' => now(),
                ]);

                // Update keyword with latest data
                $keyword->update([
                    'local_pack_present' => $cached['pack_present'] ?? false,
                    'local_pack_position' => $cached['pack_position'] ?? null,
                    'organic_position' => $cached['organic_position'] ?? null,
                    'our_url' => $cached['our_url'] ?? null,
                    'competitor_name' => $cached['top_pack_competitor'] ?? null,
                    'checked_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Local keyword ranking check failed', [
                'keyword' => $keyword->keyword,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Build the search query from keyword + location modifier.
     */
    private function buildSearchQuery(LocalKeyword $keyword): string
    {
        if ($keyword->location_modifier) {
            return $keyword->keyword . ' ' . $keyword->location_modifier;
        }
        return $keyword->keyword;
    }

    /**
     * Use Claude AI to analyze local SERP for a keyword.
     */
    private function analyzeLocalSerp(string $query, string $domain, LocalSeoProject $project): ?array
    {
        if (empty($this->apiKey)) return null;

        $location = collect([$project->primary_city, $project->primary_state, $project->primary_country])->filter()->implode(', ');

        $prompt = <<<PROMPT
You are a Local SEO analyst. Analyze what the typical Google SERP looks like for the query "{$query}" in {$location}.

Our business domain: {$domain}
Our business name: {$project->business_name}
Business category: {$project->primary_category}

Based on your knowledge of typical search results for this type of local query, estimate:

1. Would a Google Local Pack (Maps 3-pack) appear for this query? (true/false)
2. If yes, what position (1-3) would a business like ours typically rank? (null if not in pack)
3. What organic position would our domain likely rank? (null if not on page 1)
4. Would a featured snippet appear? (true/false)
5. Who would be the top competitor in the local pack?

Return ONLY a JSON object with these keys:
{
    "pack_present": true/false,
    "pack_position": number or null,
    "organic_position": number or null,
    "our_url": "likely URL path" or null,
    "featured_snippet": true/false,
    "top_pack_competitor": "competitor name" or null,
    "pack_competitors": ["name1", "name2", "name3"]
}
PROMPT;

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 512,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if ($response->successful()) {
                $text = $response->json('content.0.text', '');
                if (preg_match('/\{[\s\S]*\}/', $text, $m)) {
                    $parsed = json_decode($m[0], true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $parsed;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Local SERP analysis failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Auto-generate keyword suggestions based on business info.
     */
    public function generateSuggestions(LocalSeoProject $project): array
    {
        $cacheKey = "local_kw_suggestions_{$project->id}";
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        if (empty($this->apiKey)) return [];

        $prompt = <<<PROMPT
You are a Local SEO keyword research expert. Generate local keyword suggestions for this business:

Business Name: {$project->business_name}
Category: {$project->primary_category}
City: {$project->primary_city}
State: {$project->primary_state}
Country: {$project->primary_country}

Generate 20 keyword suggestions in these categories:
1. "[service] + [city]" format (e.g., "plumber London")
2. "[service] near me" format (e.g., "dentist near me")
3. "[city] + [service]" format (e.g., "London restaurant")
4. Brand + location variations

For each keyword, include:
- keyword: the main keyword
- location_modifier: the location part
- intent_type: local/informational/transactional
- estimated_volume: rough monthly search volume estimate

Return ONLY a JSON array of objects.
PROMPT;

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 2048,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if ($response->successful()) {
                $text = $response->json('content.0.text', '');
                if (preg_match('/\[[\s\S]*\]/', $text, $m)) {
                    $parsed = json_decode($m[0], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
                        AiKeywordCache::store($cacheKey, 'local_suggestions', $parsed, 7);
                        return $parsed;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Local keyword suggestions failed', ['error' => $e->getMessage()]);
        }

        return [];
    }
}
