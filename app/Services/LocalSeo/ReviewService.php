<?php

namespace App\Services\LocalSeo;

use App\Models\AiKeywordCache;
use App\Models\LocalGbpProfile;
use App\Models\LocalGbpReview;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReviewService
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
     * Analyze sentiment for a review using Claude AI.
     */
    public function analyzeSentiment(LocalGbpReview $review): void
    {
        if (empty($review->comment) || empty($this->apiKey)) return;

        $cacheKey = "review_sentiment_{$review->id}";
        $cached = AiKeywordCache::getCached($cacheKey);

        if (!$cached) {
            $prompt = <<<PROMPT
Analyze this customer review and return ONLY a JSON object:

Review text: "{$review->comment}"
Rating: {$review->rating}/5

Return:
{
    "sentiment": "positive" or "neutral" or "negative",
    "keywords": ["keyword1", "keyword2"],
    "topics": ["what they praised or complained about"],
    "mentions_competitor": false,
    "potentially_fake": false
}
PROMPT;

            try {
                $response = Http::withHeaders([
                    'x-api-key' => $this->apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])->timeout(20)->post($this->apiUrl, [
                    'model' => $this->model,
                    'max_tokens' => 256,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ]);

                if ($response->successful()) {
                    $text = $response->json('content.0.text', '');
                    if (preg_match('/\{[\s\S]*\}/', $text, $m)) {
                        $cached = json_decode($m[0], true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            AiKeywordCache::store($cacheKey, 'review_sentiment', $cached, 30);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Review sentiment analysis failed', ['error' => $e->getMessage()]);
                return;
            }
        }

        if ($cached) {
            $review->update([
                'sentiment' => $cached['sentiment'] ?? null,
                'keywords' => $cached['keywords'] ?? [],
            ]);
        }
    }

    /**
     * Generate AI review response draft.
     */
    public function generateReply(LocalGbpReview $review, string $businessName): ?string
    {
        if (empty($this->apiKey)) return null;

        $cacheKey = "review_reply_{$review->id}";
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached && isset($cached['reply'])) return $cached['reply'];

        $sentiment = match (true) {
            $review->rating >= 4 => 'positive',
            $review->rating >= 3 => 'neutral',
            default => 'negative',
        };

        $prompt = <<<PROMPT
Generate a professional review response for a {$sentiment} customer review.

Business name: {$businessName}
Reviewer: {$review->reviewer_name}
Rating: {$review->rating}/5
Review: "{$review->comment}"

Guidelines:
- For positive reviews: be grateful, personalized, mention what they enjoyed
- For negative reviews: be empathetic, apologize, offer to resolve, provide contact
- For neutral reviews: be appreciative, invite them back
- Keep it concise (2-4 sentences)
- Sound natural, not robotic
- Include the business name naturally

Return ONLY the reply text, no quotes or formatting.
PROMPT;

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(20)->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 300,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if ($response->successful()) {
                $reply = trim($response->json('content.0.text', ''));
                if ($reply) {
                    AiKeywordCache::store($cacheKey, 'review_reply', ['reply' => $reply], 7);
                    return $reply;
                }
            }
        } catch (\Throwable $e) {
            Log::error('Review reply generation failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Get review metrics for a GBP profile.
     */
    public function getMetrics(LocalGbpProfile $profile): array
    {
        $reviews = $profile->reviews;
        $totalReviews = $reviews->count();

        if ($totalReviews === 0) {
            return [
                'total' => 0, 'avg_rating' => 0, 'response_rate' => 0,
                'sentiment' => ['positive' => 0, 'neutral' => 0, 'negative' => 0],
                'distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
                'unanswered' => 0, 'top_keywords' => [],
            ];
        }

        $replied = $reviews->whereNotNull('owner_reply')->count();
        $unanswered = $reviews->whereNull('owner_reply')
            ->where('review_date', '<=', now()->subHours(48))->count();

        // Rating distribution
        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $distribution[$i] = $reviews->where('rating', $i)->count();
        }

        // Sentiment breakdown
        $sentiment = [
            'positive' => $reviews->where('sentiment', 'positive')->count(),
            'neutral' => $reviews->where('sentiment', 'neutral')->count(),
            'negative' => $reviews->where('sentiment', 'negative')->count(),
        ];

        // Top keywords across all reviews
        $allKeywords = [];
        foreach ($reviews as $review) {
            foreach ($review->keywords ?? [] as $kw) {
                $allKeywords[$kw] = ($allKeywords[$kw] ?? 0) + 1;
            }
        }
        arsort($allKeywords);
        $topKeywords = array_slice($allKeywords, 0, 10, true);

        return [
            'total' => $totalReviews,
            'avg_rating' => round($reviews->avg('rating'), 1),
            'response_rate' => $totalReviews > 0 ? round(($replied / $totalReviews) * 100) : 0,
            'sentiment' => $sentiment,
            'distribution' => $distribution,
            'unanswered' => $unanswered,
            'top_keywords' => $topKeywords,
        ];
    }
}
