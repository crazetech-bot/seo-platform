<?php

namespace App\Jobs\LocalSeo;

use App\Models\LocalSeoProject;
use App\Services\LocalSeo\GbpService;
use App\Services\LocalSeo\LocalAuditService;
use App\Services\LocalSeo\ReviewService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncGbpProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(public LocalSeoProject $project) {}

    public function handle(GbpService $gbpService, ReviewService $reviewService): void
    {
        try {
            $this->project->update(['status' => 'scanning']);

            $userId = $this->project->user_id;

            // Fetch GBP accounts
            $accounts = $gbpService->getAccounts($userId);

            if (!empty($accounts)) {
                $accountId = $accounts[0]['name'] ?? null;
                if ($accountId) {
                    // Fetch locations
                    $locations = $gbpService->getLocations($userId, $accountId);

                    if (!empty($locations)) {
                        $location = $locations[0]; // Use first location
                        $profile = $gbpService->syncProfile($this->project, $location);

                        if ($profile) {
                            $profile->update(['gbp_account_id' => $accountId]);

                            // Fetch insights (last 90 days)
                            $gbpService->getInsights($userId, $profile,
                                now()->subDays(90)->toDateString(),
                                now()->toDateString()
                            );

                            // Fetch reviews
                            $gbpService->getReviews($userId, $profile);

                            // Analyze sentiment for unanalyzed reviews
                            $unanalyzed = $profile->reviews()->whereNull('sentiment')->get();
                            foreach ($unanalyzed as $review) {
                                $reviewService->analyzeSentiment($review);
                                usleep(300000); // 0.3s delay
                            }
                        }
                    }
                }
            }

            // Chain: run NAP scan and audit
            ScanNapConsistencyJob::dispatch($this->project);

            $this->project->update(['status' => 'completed']);
        } catch (\Throwable $e) {
            Log::error('GBP sync failed', [
                'project' => $this->project->id,
                'error' => $e->getMessage(),
            ]);
            $this->project->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
