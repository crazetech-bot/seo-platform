<?php

namespace App\Services\LocalSeo;

use App\Models\LocalAuditIssue;
use App\Models\LocalSeoProject;
use Illuminate\Support\Facades\Log;

class LocalAuditService
{
    /**
     * Run complete local SEO audit and calculate score.
     */
    public function runAudit(LocalSeoProject $project): array
    {
        // Clear previous audit issues
        $project->auditIssues()->delete();

        $scores = [
            'gbp' => $this->auditGbp($project),
            'reviews' => $this->auditReviews($project),
            'citations' => $this->auditCitations($project),
            'keywords' => $this->auditKeywords($project),
            'onpage' => $this->auditOnPage($project),
        ];

        $totalScore = array_sum(array_column($scores, 'score'));
        $maxScore = array_sum(array_column($scores, 'max'));

        $project->update([
            'local_seo_score' => $maxScore > 0 ? (int) round(($totalScore / $maxScore) * 100) : 0,
            'last_audited_at' => now(),
        ]);

        return [
            'overall_score' => $project->local_seo_score,
            'categories' => $scores,
            'issues_count' => $project->auditIssues()->count(),
        ];
    }

    /**
     * Audit GBP Optimization (max 30 points).
     */
    private function auditGbp(LocalSeoProject $project): array
    {
        $score = 0;
        $max = 30;
        $profile = $project->gbpProfile;

        if (!$profile) {
            $this->createIssue($project, 'gbp_incomplete', 'critical',
                'No Google Business Profile linked',
                'Your business does not have a Google Business Profile connected.',
                'Create and verify your Google Business Profile to appear in local search results and Google Maps.');
            return ['score' => 0, 'max' => $max, 'label' => 'GBP Optimization'];
        }

        // Profile complete (+10)
        if ($profile->completeness_score >= 80) {
            $score += 10;
        } else {
            $this->createIssue($project, 'gbp_incomplete', 'warning',
                'GBP profile is incomplete (' . $profile->completeness_score . '%)',
                'Your Google Business Profile is only ' . $profile->completeness_score . '% complete.',
                'Fill in all missing fields including description, hours, and attributes.');
        }

        // Verified (+5)
        if ($profile->is_verified) {
            $score += 5;
        } else {
            $this->createIssue($project, 'unverified_listing', 'critical',
                'GBP listing is not verified',
                'Your Google Business Profile has not been verified by Google.',
                'Complete the verification process through Google to gain full control of your listing.');
        }

        // Suspended check
        if ($profile->is_suspended) {
            $this->createIssue($project, 'suspended_listing', 'critical',
                'GBP listing is suspended',
                'Your Google Business Profile has been suspended by Google.',
                'Review Google\'s guidelines and submit a reinstatement request.');
        }

        // Has 10+ photos (+5)
        if ($profile->photos_count >= 10) {
            $score += 5;
        } else {
            $this->createIssue($project, 'gbp_incomplete', 'info',
                'GBP has fewer than 10 photos (' . $profile->photos_count . ')',
                'Businesses with 10+ photos get significantly more engagement.',
                'Add high-quality photos of your business exterior, interior, products, and team.');
        }

        // Has description (+5)
        if (!empty($profile->description)) {
            $score += 5;
        } else {
            $this->createIssue($project, 'gbp_incomplete', 'warning',
                'GBP profile missing business description',
                'Your profile does not have a business description.',
                'Write a compelling description that includes your key services and location.');
        }

        // Has hours (+5)
        if (!empty($profile->hours)) {
            $score += 5;
        } else {
            $this->createIssue($project, 'gbp_incomplete', 'warning',
                'GBP profile missing business hours',
                'Your business hours are not set in your GBP profile.',
                'Add accurate business hours to help customers know when you are open.');
        }

        return ['score' => $score, 'max' => $max, 'label' => 'GBP Optimization'];
    }

    /**
     * Audit Review Signals (max 25 points).
     */
    private function auditReviews(LocalSeoProject $project): array
    {
        $score = 0;
        $max = 25;
        $profile = $project->gbpProfile;

        if (!$profile) return ['score' => 0, 'max' => $max, 'label' => 'Review Signals'];

        // Rating 4.0+ (+10)
        if ($profile->avg_rating >= 4.0) {
            $score += 10;
        } else {
            $this->createIssue($project, 'low_reviews', 'warning',
                'Average rating below 4.0 (' . $profile->avg_rating . ')',
                'Your average rating is ' . $profile->avg_rating . '/5.',
                'Focus on improving customer experience and encouraging satisfied customers to leave reviews.');
        }

        // 10+ reviews (+5)
        if ($profile->total_reviews >= 10) {
            $score += 5;
        } else {
            $this->createIssue($project, 'low_reviews', 'warning',
                'Fewer than 10 reviews (' . $profile->total_reviews . ')',
                'You have only ' . $profile->total_reviews . ' reviews.',
                'Encourage happy customers to leave reviews. Consider a review request follow-up process.');
        }

        // 50+ reviews (+5)
        if ($profile->total_reviews >= 50) {
            $score += 5;
        }

        // Response rate > 80% (+5)
        $totalReviews = $profile->reviews()->count();
        $repliedReviews = $profile->reviews()->whereNotNull('owner_reply')->count();
        $responseRate = $totalReviews > 0 ? ($repliedReviews / $totalReviews) * 100 : 0;

        if ($responseRate >= 80) {
            $score += 5;
        } else {
            $unanswered = $totalReviews - $repliedReviews;
            $this->createIssue($project, 'no_reply', 'warning',
                $unanswered . ' reviews without a response',
                'Your review response rate is ' . round($responseRate) . '%.',
                'Reply to all reviews, especially negative ones. Aim for 100% response rate.');
        }

        return ['score' => $score, 'max' => $max, 'label' => 'Review Signals'];
    }

    /**
     * Audit Citation Consistency (max 20 points).
     */
    private function auditCitations(LocalSeoProject $project): array
    {
        $max = 20;
        $napService = new NapConsistencyService();
        $napScore = $napService->calculateScore($project);

        $score = match (true) {
            $napScore >= 90 => 20,
            $napScore >= 70 => 12,
            $napScore >= 50 => 6,
            default => 0,
        };

        if ($napScore < 90) {
            $inconsistent = $project->citations()->where('nap_status', 'inconsistent')->count();
            $this->createIssue($project, 'nap_inconsistent', $napScore < 70 ? 'critical' : 'warning',
                "NAP consistency score: {$napScore}% ({$inconsistent} inconsistent citations)",
                'Your business information is not consistent across all directories.',
                'Update all directory listings to match your canonical NAP (Name, Address, Phone).');
        }

        $missing = $project->citations()->where('nap_status', 'missing')->count();
        if ($missing > 3) {
            $this->createIssue($project, 'missing_citation', 'info',
                "{$missing} directory listings missing",
                'Your business is not listed in {$missing} directories.',
                'Submit your business to major directories to improve local visibility.');
        }

        return ['score' => $score, 'max' => $max, 'label' => 'Citation Consistency'];
    }

    /**
     * Audit Local Keyword Rankings (max 15 points).
     */
    private function auditKeywords(LocalSeoProject $project): array
    {
        $score = 0;
        $max = 15;
        $keywords = $project->keywords;
        $total = $keywords->count();

        if ($total === 0) {
            $this->createIssue($project, 'keyword_not_ranking', 'info',
                'No local keywords tracked',
                'You are not tracking any local keywords.',
                'Add keywords like "[service] [city]" and "[service] near me" to track your local rankings.');
            return ['score' => 0, 'max' => $max, 'label' => 'Local Keywords'];
        }

        $inPack = $keywords->where('local_pack_present', true)->count();
        $onPage1 = $keywords->where('organic_position', '<=', 10)->whereNotNull('organic_position')->count();

        // In local pack for primary keyword (+8)
        $primaryKeyword = $keywords->first();
        if ($primaryKeyword && $primaryKeyword->local_pack_position) {
            $score += 8;
        } else {
            $this->createIssue($project, 'keyword_not_ranking', 'warning',
                'Not in local pack for primary keyword',
                'Your business does not appear in the Google Local Pack for your primary keyword.',
                'Optimize your GBP profile, get more reviews, and build local citations.');
        }

        // In pack for 50%+ keywords (+4)
        if ($total > 0 && ($inPack / $total) >= 0.5) {
            $score += 4;
        }

        // Ranking page 1 organic for primary (+3)
        if ($primaryKeyword && $primaryKeyword->organic_position && $primaryKeyword->organic_position <= 10) {
            $score += 3;
        }

        return ['score' => $score, 'max' => $max, 'label' => 'Local Keywords'];
    }

    /**
     * Audit On-Page Local Signals (max 10 points).
     */
    private function auditOnPage(LocalSeoProject $project): array
    {
        $score = 0;
        $max = 10;

        // Check for LocalBusiness schema on website
        if ($project->website_url) {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(10)->get($project->website_url);
                if ($response->successful()) {
                    $html = $response->body();

                    // Check for LocalBusiness schema (+4)
                    if (str_contains($html, 'LocalBusiness') && str_contains($html, 'application/ld+json')) {
                        $score += 4;
                    } else {
                        $this->createIssue($project, 'missing_schema', 'warning',
                            'No LocalBusiness schema markup on website',
                            'Your website does not have LocalBusiness structured data.',
                            'Add JSON-LD LocalBusiness schema to your website with your NAP information.');
                    }

                    // Check if NAP is on website (+3)
                    $hasPhone = $project->primary_phone && str_contains($html, preg_replace('/[^0-9]/', '', $project->primary_phone));
                    if ($hasPhone) {
                        $score += 3;
                    } else {
                        $this->createIssue($project, 'no_local_content', 'info',
                            'Phone number not found on website homepage',
                            'Your canonical phone number was not detected on your website.',
                            'Ensure your NAP information is visible on your website, ideally in the footer.');
                    }

                    // Check for location page (+3)
                    $hasLocationPage = str_contains($html, '/location') || str_contains($html, '/contact') || str_contains($html, '/about');
                    if ($hasLocationPage) {
                        $score += 3;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('On-page audit failed', ['url' => $project->website_url, 'error' => $e->getMessage()]);
            }
        }

        return ['score' => $score, 'max' => $max, 'label' => 'On-Page Signals'];
    }

    /**
     * Create an audit issue.
     */
    private function createIssue(LocalSeoProject $project, string $type, string $severity, string $title, string $description, string $recommendation): void
    {
        LocalAuditIssue::create([
            'project_id' => $project->id,
            'issue_type' => $type,
            'severity' => $severity,
            'title' => $title,
            'description' => $description,
            'recommendation' => $recommendation,
            'status' => 'open',
        ]);
    }
}
