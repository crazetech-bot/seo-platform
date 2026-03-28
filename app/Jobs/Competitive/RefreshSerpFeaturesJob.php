<?php

namespace App\Jobs\Competitive;

use App\Models\Competitor;
use App\Models\CompetitorProject;
use App\Services\Competitive\AiCompetitorService;
use App\Services\Competitive\SerpAnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RefreshSerpFeaturesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function handle(
        AiCompetitorService $aiService,
        SerpAnalysisService $serpService,
    ): void {
        if (!$aiService->isConfigured()) {
            Log::info('SERP feature refresh skipped — AI not configured');
            return;
        }

        $competitors = Competitor::whereHas('keywords')->get();

        foreach ($competitors as $competitor) {
            try {
                $count = $serpService->analyzeSerpFeatures($competitor, $aiService);
                Log::info("Refreshed {$count} SERP features for {$competitor->domain}");
            } catch (\Throwable $e) {
                Log::error("SERP refresh failed for {$competitor->domain}", ['error' => $e->getMessage()]);
            }
        }
    }
}
