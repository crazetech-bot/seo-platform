<?php

namespace App\Services\LocalSeo;

use App\Models\AiKeywordCache;
use App\Models\LocalCompetitor;
use App\Models\LocalCompetitorRanking;
use App\Models\LocalSeoProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LocalCompetitorService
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
     * Auto-detect competitors from local pack SERP data.
     */
    public function detectCompetitors(LocalSeoProject $project): array
    {
        $cacheKey = "local_competitors_{$project->id}";
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        if (empty($this->apiKey)) return [];

        $location = collect([$project->primary_city, $project->primary_state])->filter()->implode(', ');

        $prompt = <<<PROMPT
You are a Local SEO competitive intelligence analyst. Identify the top 5 local competitors for this business:

Business: {$project->business_name}
Category: {$project->primary_category}
Location: {$location}
Website: {$project->website_url}

For each competitor, provide:
- business_name
- category
- estimated_rating (1.0-5.0)
- estimated_reviews (number)
- website_url (if known)
- strengths (brief list)

Return ONLY a JSON array.
PROMPT;

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 1024,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if ($response->successful()) {
                $text = $response->json('content.0.text', '');
                if (preg_match('/\[[\s\S]*\]/', $text, $m)) {
                    $parsed = json_decode($m[0], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
                        AiKeywordCache::store($cacheKey, 'local_competitors', $parsed, 7);
                        return $parsed;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Competitor detection failed', ['error' => $e->getMessage()]);
        }

        return [];
    }

    /**
     * Get competitive gap analysis.
     */
    public function getGapAnalysis(LocalSeoProject $project): array
    {
        $keywords = $project->keywords()->get();
        $competitors = $project->competitors()->get();
        $gaps = [];

        foreach ($keywords as $keyword) {
            foreach ($competitors as $competitor) {
                $compRanking = LocalCompetitorRanking::where('competitor_id', $competitor->id)
                    ->where('keyword_id', $keyword->id)
                    ->latest('checked_at')
                    ->first();

                if ($compRanking && $compRanking->pack_position && !$keyword->local_pack_position) {
                    $gaps[] = [
                        'keyword' => $keyword->keyword,
                        'competitor' => $competitor->business_name,
                        'competitor_pack_position' => $compRanking->pack_position,
                        'our_pack_position' => $keyword->local_pack_position,
                        'our_organic_position' => $keyword->organic_position,
                        'priority' => $keyword->search_volume ?? 0,
                    ];
                }
            }
        }

        // Sort by priority (search volume)
        usort($gaps, fn($a, $b) => $b['priority'] - $a['priority']);

        return $gaps;
    }
}
