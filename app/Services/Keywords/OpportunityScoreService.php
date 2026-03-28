<?php

namespace App\Services\Keywords;

use App\Models\Keyword;
use App\Models\KeywordOpportunity;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OpportunityScoreService
{
    /**
     * Score all keywords for a project and store/update opportunities.
     *
     * @return int Number of opportunities scored
     */
    public function scoreAll(Project $project): int
    {
        $keywords = Keyword::where('project_id', $project->id)->get();
        $scored = 0;

        DB::transaction(function () use ($project, $keywords, &$scored) {
            foreach ($keywords as $keyword) {
                $score = $this->calculateScore($keyword);
                $tier = $this->determineTier($score, $keyword);
                $trafficPotential = $this->estimateTrafficPotential($keyword);

                KeywordOpportunity::updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'keyword_id' => $keyword->id,
                    ],
                    [
                        'opportunity_score' => $score,
                        'traffic_potential' => $trafficPotential,
                        'difficulty' => $keyword->difficulty_score,
                        'intent' => $keyword->intent_type,
                        'tier' => $tier,
                    ]
                );

                $scored++;
            }
        });

        Log::info("Scored {$scored} keyword opportunities for project {$project->id}");

        return $scored;
    }

    /**
     * Calculate opportunity score 0-100 for a keyword.
     *
     * Formula:
     *   (volume_score * 0.30) + (position_score * 0.25)
     * + (difficulty_score * 0.20) + (intent_score * 0.15)
     * + (serp_feature_score * 0.10)
     */
    public function calculateScore(Keyword $keyword): float
    {
        $volumeScore = $this->scoreVolume($keyword);
        $positionScore = $this->scorePosition($keyword);
        $difficultyScore = $this->scoreDifficulty($keyword);
        $intentScore = $this->scoreIntent($keyword);
        $serpScore = $this->scoreSerpFeatures($keyword);

        $total = ($volumeScore * 0.30)
            + ($positionScore * 0.25)
            + ($difficultyScore * 0.20)
            + ($intentScore * 0.15)
            + ($serpScore * 0.10);

        return round(min(100, max(0, $total)), 2);
    }

    /**
     * Score based on search volume. Higher volume = higher score.
     */
    private function scoreVolume(Keyword $keyword): float
    {
        $volume = $keyword->search_volume ?? $keyword->total_impressions ?? 0;

        if ($volume >= 10000) return 100;
        if ($volume >= 5000) return 85;
        if ($volume >= 1000) return 70;
        if ($volume >= 500) return 55;
        if ($volume >= 100) return 40;
        if ($volume >= 50) return 25;
        return 10;
    }

    /**
     * Score based on current position. "Striking distance" keywords score highest.
     */
    private function scorePosition(Keyword $keyword): float
    {
        $pos = $keyword->avg_position ?? 0;

        if ($pos <= 0) return 30; // Not ranking = moderate opportunity
        if ($pos <= 3) return 20;  // Already ranking well = maintain
        if ($pos <= 10) return 90; // Page 1 but not top 3 = biggest win
        if ($pos <= 20) return 80; // Page 2 = quick win target
        if ($pos <= 30) return 50; // Page 3 = decent opportunity
        if ($pos <= 50) return 30; // Pages 4-5 = more effort needed
        return 15; // Very far = long-term play
    }

    /**
     * Score based on difficulty. Lower difficulty = higher score.
     */
    private function scoreDifficulty(Keyword $keyword): float
    {
        $difficulty = $keyword->difficulty_score ?? 50;

        return max(0, 100 - $difficulty);
    }

    /**
     * Score based on intent type. Commercial/transactional = higher value.
     */
    private function scoreIntent(Keyword $keyword): float
    {
        return match ($keyword->intent_type) {
            'transactional' => 100,
            'commercial' => 80,
            'informational' => 40,
            'navigational' => 20,
            default => 30,
        };
    }

    /**
     * Score based on SERP feature opportunities.
     */
    private function scoreSerpFeatures(Keyword $keyword): float
    {
        $features = $keyword->serp_features ?? [];
        if (empty($features)) return 20;

        $score = 20;
        if (in_array('featured_snippet', $features)) $score += 40;
        if (in_array('people_also_ask', $features)) $score += 20;
        if (in_array('image_pack', $features)) $score += 10;
        if (in_array('local_pack', $features)) $score += 10;

        return min(100, $score);
    }

    /**
     * Determine the opportunity tier based on score and keyword attributes.
     */
    public function determineTier(float $score, Keyword $keyword): string
    {
        $pos = $keyword->avg_position ?? 0;
        $difficulty = $keyword->difficulty_score ?? 50;

        // Quick Win: high score + low difficulty OR already close to page 1
        if ($score >= 60 && ($difficulty < 40 || ($pos > 0 && $pos <= 20))) {
            return 'quick_win';
        }

        // Strategic: high score but more effort needed
        if ($score >= 40) {
            return 'strategic';
        }

        // Long-term: moderate score, builds authority
        if ($score >= 20) {
            return 'long_term';
        }

        return 'skip';
    }

    /**
     * Estimate monthly traffic potential if keyword reaches position 1-3.
     */
    private function estimateTrafficPotential(Keyword $keyword): int
    {
        $volume = $keyword->search_volume ?? $keyword->total_impressions ?? 0;

        // Estimate based on position 3 CTR (~11%)
        return (int) round($volume * 0.11);
    }

    /**
     * Get tiered opportunities for a project.
     *
     * @return array{quick_win: \Illuminate\Support\Collection, strategic: \Illuminate\Support\Collection, long_term: \Illuminate\Support\Collection, skip: \Illuminate\Support\Collection}
     */
    public function getTieredOpportunities(Project $project): array
    {
        $opportunities = KeywordOpportunity::where('project_id', $project->id)
            ->with('keyword')
            ->orderByDesc('opportunity_score')
            ->get();

        return [
            'quick_win' => $opportunities->where('tier', 'quick_win')->values(),
            'strategic' => $opportunities->where('tier', 'strategic')->values(),
            'long_term' => $opportunities->where('tier', 'long_term')->values(),
            'skip' => $opportunities->where('tier', 'skip')->values(),
        ];
    }

    /**
     * Get summary stats for a project's opportunities.
     */
    public function getSummary(Project $project): array
    {
        $opps = KeywordOpportunity::where('project_id', $project->id);

        return [
            'total' => (clone $opps)->count(),
            'quick_wins' => (clone $opps)->where('tier', 'quick_win')->count(),
            'strategic' => (clone $opps)->where('tier', 'strategic')->count(),
            'long_term' => (clone $opps)->where('tier', 'long_term')->count(),
            'avg_score' => round((clone $opps)->avg('opportunity_score') ?? 0, 1),
            'total_traffic_potential' => (clone $opps)->sum('traffic_potential'),
        ];
    }
}
