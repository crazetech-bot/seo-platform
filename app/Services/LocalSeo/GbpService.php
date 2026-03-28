<?php

namespace App\Services\LocalSeo;

use App\Models\LocalGbpInsight;
use App\Models\LocalGbpProfile;
use App\Models\LocalGbpReview;
use App\Models\LocalSeoProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class GbpService
{
    /**
     * Get fresh Google OAuth access token for the user.
     */
    private function getAccessToken(int $userId): ?string
    {
        $token = \App\Models\GoogleToken::where('user_id', $userId)->first();
        if (!$token) return null;

        // Check if token needs refresh
        if ($token->expires_at && $token->expires_at->isPast()) {
            try {
                $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'refresh_token' => $token->refresh_token,
                    'grant_type' => 'refresh_token',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $token->update([
                        'access_token' => $data['access_token'],
                        'expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Failed to refresh Google token', ['error' => $e->getMessage()]);
                return null;
            }
        }

        return $token->access_token;
    }

    /**
     * Fetch all GBP accounts for authenticated user.
     */
    public function getAccounts(int $userId): array
    {
        $token = $this->getAccessToken($userId);
        if (!$token) return [];

        $cacheKey = "gbp_accounts_{$userId}";
        return Cache::remember($cacheKey, 3600, function () use ($token) {
            try {
                $response = Http::withToken($token)
                    ->get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts');

                if ($response->successful()) {
                    return $response->json('accounts', []);
                }

                Log::warning('GBP accounts fetch failed', ['status' => $response->status()]);
                return [];
            } catch (\Throwable $e) {
                Log::error('GBP accounts error', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    /**
     * Fetch all business locations for an account.
     */
    public function getLocations(int $userId, string $accountId): array
    {
        $token = $this->getAccessToken($userId);
        if (!$token) return [];

        $cacheKey = "gbp_locations_{$accountId}";
        return Cache::remember($cacheKey, 3600, function () use ($token, $accountId) {
            try {
                $response = Http::withToken($token)
                    ->get("https://mybusinessbusinessinformation.googleapis.com/v1/{$accountId}/locations", [
                        'readMask' => 'name,title,phoneNumbers,categories,storefrontAddress,websiteUri,regularHours,metadata,profile,serviceArea',
                    ]);

                if ($response->successful()) {
                    return $response->json('locations', []);
                }

                Log::warning('GBP locations fetch failed', ['status' => $response->status()]);
                return [];
            } catch (\Throwable $e) {
                Log::error('GBP locations error', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    /**
     * Sync GBP profile data to local database.
     */
    public function syncProfile(LocalSeoProject $project, array $locationData): LocalGbpProfile
    {
        $profile = LocalGbpProfile::updateOrCreate(
            ['project_id' => $project->id],
            [
                'gbp_location_id' => $locationData['name'] ?? null,
                'business_name' => $locationData['title'] ?? $project->business_name,
                'category' => $locationData['categories']['primaryCategory']['displayName'] ?? null,
                'address' => $this->formatAddress($locationData['storefrontAddress'] ?? []),
                'phone' => $locationData['phoneNumbers']['primaryPhone'] ?? null,
                'website' => $locationData['websiteUri'] ?? null,
                'hours' => $locationData['regularHours'] ?? null,
                'description' => $locationData['profile']['description'] ?? null,
                'is_verified' => ($locationData['metadata']['hasVoiceOfMerchant'] ?? false),
                'last_synced_at' => now(),
            ]
        );

        $profile->completeness_score = $this->checkCompleteness($profile);
        $profile->save();

        return $profile;
    }

    /**
     * Format GBP address array into string.
     */
    private function formatAddress(array $address): string
    {
        return collect([
            implode(' ', $address['addressLines'] ?? []),
            $address['locality'] ?? '',
            $address['administrativeArea'] ?? '',
            $address['postalCode'] ?? '',
            $address['regionCode'] ?? '',
        ])->filter()->implode(', ');
    }

    /**
     * Fetch GBP insights for a date range.
     */
    public function getInsights(int $userId, LocalGbpProfile $profile, string $startDate, string $endDate): void
    {
        $token = $this->getAccessToken($userId);
        if (!$token || !$profile->gbp_location_id) return;

        try {
            $response = Http::withToken($token)
                ->get("https://businessprofileperformance.googleapis.com/v1/{$profile->gbp_location_id}:getDailyMetricsTimeSeries", [
                    'dailyRange.startDate.year' => date('Y', strtotime($startDate)),
                    'dailyRange.startDate.month' => date('n', strtotime($startDate)),
                    'dailyRange.startDate.day' => date('j', strtotime($startDate)),
                    'dailyRange.endDate.year' => date('Y', strtotime($endDate)),
                    'dailyRange.endDate.month' => date('n', strtotime($endDate)),
                    'dailyRange.endDate.day' => date('j', strtotime($endDate)),
                    'dailyMetrics' => 'BUSINESS_IMPRESSIONS_DESKTOP_MAPS,BUSINESS_IMPRESSIONS_DESKTOP_SEARCH,WEBSITE_CLICKS,CALL_CLICKS,BUSINESS_DIRECTION_REQUESTS',
                ]);

            if ($response->successful()) {
                $this->storeInsights($profile, $response->json('timeSeries', []));
            }
        } catch (\Throwable $e) {
            Log::error('GBP insights error', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Store insights data from API response.
     */
    private function storeInsights(LocalGbpProfile $profile, array $timeSeries): void
    {
        $dataByDate = [];

        foreach ($timeSeries as $series) {
            $metric = $series['dailyMetric'] ?? '';
            foreach ($series['timeSeries']['datedValues'] ?? [] as $dv) {
                $date = sprintf('%04d-%02d-%02d', $dv['date']['year'], $dv['date']['month'], $dv['date']['day']);
                $value = (int)($dv['value'] ?? 0);

                if (!isset($dataByDate[$date])) {
                    $dataByDate[$date] = [];
                }

                match ($metric) {
                    'BUSINESS_IMPRESSIONS_DESKTOP_SEARCH' => $dataByDate[$date]['views_search'] = $value,
                    'BUSINESS_IMPRESSIONS_DESKTOP_MAPS' => $dataByDate[$date]['views_maps'] = $value,
                    'WEBSITE_CLICKS' => $dataByDate[$date]['clicks_website'] = $value,
                    'CALL_CLICKS' => $dataByDate[$date]['clicks_phone'] = $value,
                    'BUSINESS_DIRECTION_REQUESTS' => $dataByDate[$date]['clicks_directions'] = $value,
                    default => null,
                };
            }
        }

        foreach ($dataByDate as $date => $metrics) {
            LocalGbpInsight::updateOrCreate(
                ['gbp_profile_id' => $profile->id, 'date' => $date],
                $metrics
            );
        }
    }

    /**
     * Fetch reviews from GBP API.
     */
    public function getReviews(int $userId, LocalGbpProfile $profile): void
    {
        $token = $this->getAccessToken($userId);
        if (!$token || !$profile->gbp_account_id || !$profile->gbp_location_id) return;

        try {
            $response = Http::withToken($token)
                ->get("https://mybusiness.googleapis.com/v4/{$profile->gbp_location_id}/reviews");

            if ($response->successful()) {
                $reviews = $response->json('reviews', []);
                foreach ($reviews as $review) {
                    LocalGbpReview::updateOrCreate(
                        ['gbp_profile_id' => $profile->id, 'review_id' => $review['reviewId'] ?? null],
                        [
                            'reviewer_name' => $review['reviewer']['displayName'] ?? 'Anonymous',
                            'rating' => $this->parseRating($review['starRating'] ?? 'STAR_RATING_UNSPECIFIED'),
                            'comment' => $review['comment'] ?? null,
                            'owner_reply' => $review['reviewReply']['comment'] ?? null,
                            'reply_date' => isset($review['reviewReply']['updateTime']) ? $review['reviewReply']['updateTime'] : null,
                            'review_date' => $review['createTime'] ?? null,
                            'status' => isset($review['reviewReply']) ? 'replied' : 'new',
                        ]
                    );
                }

                // Update profile review stats
                $profile->update([
                    'total_reviews' => $profile->reviews()->count(),
                    'avg_rating' => round($profile->reviews()->avg('rating'), 1),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('GBP reviews error', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Parse GBP star rating enum to integer.
     */
    private function parseRating(string $starRating): int
    {
        return match ($starRating) {
            'ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5,
            default => 0,
        };
    }

    /**
     * Post a reply to a review via GBP API.
     */
    public function replyToReview(int $userId, LocalGbpProfile $profile, LocalGbpReview $review, string $replyText): bool
    {
        $token = $this->getAccessToken($userId);
        if (!$token || !$profile->gbp_location_id || !$review->review_id) return false;

        try {
            $response = Http::withToken($token)
                ->put("https://mybusiness.googleapis.com/v4/{$profile->gbp_location_id}/reviews/{$review->review_id}/reply", [
                    'comment' => $replyText,
                ]);

            if ($response->successful()) {
                $review->update([
                    'owner_reply' => $replyText,
                    'reply_date' => now(),
                    'status' => 'replied',
                ]);
                return true;
            }

            return false;
        } catch (\Throwable $e) {
            Log::error('GBP reply error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Score GBP profile completeness 0-100.
     */
    public function checkCompleteness(LocalGbpProfile $profile): int
    {
        $score = 0;

        if (!empty($profile->business_name)) $score += 10;
        if (!empty($profile->address)) $score += 10;
        if (!empty($profile->phone)) $score += 10;
        if (!empty($profile->website)) $score += 10;
        if (!empty($profile->hours)) $score += 10;
        if (!empty($profile->description)) $score += 10;
        if (!empty($profile->category)) $score += 10;
        if ($profile->attributes && count($profile->attributes) > 0) $score += 5;
        if ($profile->photos_count >= 10) $score += 10;
        // Additional categories bonus
        if ($profile->attributes && isset($profile->attributes['additionalCategories']) && count($profile->attributes['additionalCategories']) > 0) {
            $score += 5;
        }

        // Cap at 100
        return min($score, 100);
    }
}
