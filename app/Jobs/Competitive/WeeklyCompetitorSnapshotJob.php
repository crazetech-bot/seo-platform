<?php

namespace App\Jobs\Competitive;

use App\Models\Competitor;
use App\Models\CompetitorProject;
use App\Models\CompetitorSnapshot;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class WeeklyCompetitorSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function handle(): void
    {
        $projects = CompetitorProject::with('competitors')->get();

        foreach ($projects as $project) {
            foreach ($project->competitors as $competitor) {
                try {
                    $this->snapshot($competitor);
                } catch (\Throwable $e) {
                    Log::error("Snapshot failed for competitor {$competitor->domain}", ['error' => $e->getMessage()]);
                }
            }
        }

        Log::info('Weekly competitor snapshots completed');
    }

    private function snapshot(Competitor $competitor): void
    {
        $totalKeywords = $competitor->keywords()->count();
        $avgPosition = $competitor->keywords()->avg('position') ?? 0;
        $estimatedTraffic = $competitor->traffic()->sum('estimated_visits');

        // Detect significant changes (>10% shift)
        $prevKeywords = $competitor->latestSnapshot('total_keywords');
        if ($prevKeywords && $prevKeywords->value > 0) {
            $change = abs($totalKeywords - $prevKeywords->value) / $prevKeywords->value;
            if ($change > 0.10) {
                Log::warning("Significant keyword shift for {$competitor->domain}: {$prevKeywords->value} → {$totalKeywords}");
            }
        }

        CompetitorSnapshot::record($competitor->id, 'total_keywords', $totalKeywords);
        CompetitorSnapshot::record($competitor->id, 'avg_position', round($avgPosition, 2));
        CompetitorSnapshot::record($competitor->id, 'estimated_traffic', $estimatedTraffic);
    }
}
