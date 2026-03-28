<?php

namespace App\Services\InternalLinks;

use App\Models\AiKeywordCache;
use App\Models\InternalLink;
use App\Models\InternalLinkOpportunity;
use App\Models\InternalLinkPage;
use App\Models\InternalLinkProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LinkOpportunityService
{
    /**
     * Find internal linking opportunities using AI + rules.
     */
    public function findOpportunities(InternalLinkProject $project): int
    {
        // Clear previous opportunities
        InternalLinkOpportunity::where('project_id', $project->id)->delete();

        $totalFound = 0;

        // Rule-based opportunities first
        $totalFound += $this->findRuleBasedOpportunities($project);

        // AI-powered opportunities
        $totalFound += $this->findAiOpportunities($project);

        Log::info("Found {$totalFound} internal link opportunities for project {$project->id}");

        return $totalFound;
    }

    /**
     * Rule-based opportunity detection.
     */
    protected function findRuleBasedOpportunities(InternalLinkProject $project): int
    {
        $pages = InternalLinkPage::where('project_id', $project->id)
            ->where('http_status', 200)
            ->get();

        $existingLinks = InternalLink::where('project_id', $project->id)
            ->get()
            ->groupBy('source_url')
            ->map(fn($links) => $links->pluck('target_url')->unique()->toArray());

        $count = 0;

        // Find pages sharing similar title keywords
        foreach ($pages as $page) {
            if (!$page->title) continue;

            $pageWords = $this->extractKeywords($page->title);
            if (empty($pageWords)) continue;

            foreach ($pages as $otherPage) {
                if ($page->url === $otherPage->url) continue;
                if (!$otherPage->title) continue;

                // Check if already linked
                $alreadyLinked = in_array($otherPage->url, $existingLinks[$page->url] ?? []);
                if ($alreadyLinked) continue;

                $otherWords = $this->extractKeywords($otherPage->title);
                $shared = array_intersect($pageWords, $otherWords);

                if (count($shared) >= 2) {
                    $relevance = min(100, count($shared) * 25);

                    InternalLinkOpportunity::create([
                        'project_id' => $project->id,
                        'source_url' => $page->url,
                        'target_url' => $otherPage->url,
                        'suggested_anchor' => $otherPage->title,
                        'reason' => 'These pages share keywords: "' . implode('", "', $shared) . '". Adding a contextual link would help users and search engines understand the relationship.',
                        'relevance_score' => $relevance,
                        'traffic_impact' => $otherPage->is_orphan ? 'high' : ($otherPage->unique_inbound_count <= 2 ? 'medium' : 'low'),
                    ]);
                    $count++;

                    if ($count >= 100) return $count; // Cap rule-based at 100
                }
            }
        }

        return $count;
    }

    /**
     * AI-powered opportunity detection using Claude API.
     */
    protected function findAiOpportunities(InternalLinkProject $project): int
    {
        $apiKey = config('services.anthropic.api_key');
        if (empty($apiKey)) {
            Log::warning('ANTHROPIC_API_KEY not configured — skipping AI opportunity detection');
            return 0;
        }

        $pages = InternalLinkPage::where('project_id', $project->id)
            ->where('http_status', 200)
            ->where('word_count', '>', 100)
            ->orderByDesc('page_authority_score')
            ->limit(50)
            ->get();

        if ($pages->count() < 3) {
            return 0;
        }

        // Check cache
        $cacheKey = "internal_links_opportunities_{$project->id}";
        $cached = AiKeywordCache::where('cache_key', $cacheKey)
            ->where('expires_at', '>', now())
            ->first();

        if ($cached) {
            $opportunities = json_decode($cached->cached_data, true);
            return $this->storeAiOpportunities($project, $opportunities ?? []);
        }

        // Build existing link map
        $existingLinks = InternalLink::where('project_id', $project->id)
            ->get()
            ->map(fn($l) => $l->source_url . '→' . $l->target_url)
            ->toArray();

        // Prepare page list for prompt
        $pageList = $pages->map(fn($p) => [
            'url' => $p->url,
            'title' => $p->title ?? 'Untitled',
            'inbound' => $p->inbound_links_count,
            'authority' => round($p->page_authority_score),
        ])->toArray();

        // Batch pages into groups of 20
        $batches = array_chunk($pageList, 20);
        $allOpportunities = [];

        foreach ($batches as $batch) {
            $prompt = $this->buildPrompt($batch, $existingLinks);

            try {
                $response = Http::timeout(60)
                    ->withHeaders([
                        'x-api-key' => $apiKey,
                        'anthropic-version' => '2023-06-01',
                        'Content-Type' => 'application/json',
                    ])
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model' => 'claude-sonnet-4-20250514',
                        'max_tokens' => 4096,
                        'messages' => [
                            ['role' => 'user', 'content' => $prompt],
                        ],
                    ]);

                if ($response->successful()) {
                    $content = $response->json('content.0.text', '');
                    $parsed = $this->parseAiResponse($content);
                    $allOpportunities = array_merge($allOpportunities, $parsed);
                }
            } catch (\Exception $e) {
                Log::error("AI opportunity detection failed: {$e->getMessage()}");
            }

            usleep(500000); // 500ms delay between API calls
        }

        // Cache for 7 days
        AiKeywordCache::updateOrCreate(
            ['cache_key' => $cacheKey],
            [
                'cached_data' => json_encode($allOpportunities),
                'expires_at' => now()->addDays(7),
            ]
        );

        return $this->storeAiOpportunities($project, $allOpportunities);
    }

    /**
     * Build the AI prompt.
     */
    protected function buildPrompt(array $pages, array $existingLinks): string
    {
        $pageJson = json_encode($pages, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return <<<PROMPT
You are an SEO expert analyzing internal linking opportunities.

Here are pages from a website:
{$pageJson}

For each page, identify which OTHER pages should link to it but currently don't.
Consider topical relevance based on page titles and URLs.

Return a JSON array of opportunities (max 15). Each opportunity:
{
  "source_url": "page that should ADD the link",
  "target_url": "page that should RECEIVE the link",
  "suggested_anchor": "2-5 word anchor text",
  "reason": "brief explanation why this link makes sense",
  "relevance_score": 60-100,
  "traffic_impact": "high|medium|low"
}

Rules:
- Only suggest links between pages in the provided list
- Focus on topically related pages
- Prioritize pages with low inbound links
- Use descriptive, keyword-rich anchor text (not generic)
- Return ONLY the JSON array, no other text
PROMPT;
    }

    /**
     * Parse the AI response into structured opportunities.
     */
    protected function parseAiResponse(string $content): array
    {
        // Extract JSON array from response
        $content = trim($content);

        // Try to find JSON array
        if (preg_match('/\[[\s\S]*\]/', $content, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * Store AI-generated opportunities.
     */
    protected function storeAiOpportunities(InternalLinkProject $project, array $opportunities): int
    {
        $count = 0;
        foreach ($opportunities as $opp) {
            if (empty($opp['source_url']) || empty($opp['target_url'])) {
                continue;
            }

            InternalLinkOpportunity::create([
                'project_id' => $project->id,
                'source_url' => $opp['source_url'],
                'target_url' => $opp['target_url'],
                'suggested_anchor' => $opp['suggested_anchor'] ?? null,
                'reason' => $opp['reason'] ?? 'AI-detected linking opportunity based on topical relevance.',
                'relevance_score' => min(100, max(0, $opp['relevance_score'] ?? 50)),
                'traffic_impact' => in_array($opp['traffic_impact'] ?? '', ['high', 'medium', 'low']) ? $opp['traffic_impact'] : 'medium',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Extract meaningful keywords from a title.
     */
    protected function extractKeywords(string $title): array
    {
        $stopWords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might', 'can', 'this', 'that', 'these', 'those', 'i', 'you', 'he', 'she', 'it', 'we', 'they', 'me', 'him', 'her', 'us', 'them', 'my', 'your', 'his', 'its', 'our', 'their', 'what', 'which', 'who', 'when', 'where', 'why', 'how', 'all', 'each', 'every', 'both', 'few', 'more', 'most', 'other', 'some', 'such', 'no', 'not', 'only', 'own', 'same', 'so', 'than', 'too', 'very', 'just', 'from'];

        $words = preg_split('/[\s\-_|:,]+/', strtolower($title));
        return array_values(array_filter($words, function ($word) use ($stopWords) {
            return strlen($word) > 2 && !in_array($word, $stopWords);
        }));
    }
}
