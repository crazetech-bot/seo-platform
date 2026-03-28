<?php

namespace App\Jobs;

use App\Models\Project;
use App\Models\SiteSpeedPage;
use App\Services\SiteSpeedService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TestSinglePageSpeedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 30;
    public int $timeout = 120;

    public function __construct(
        private Project $project,
        private string $url,
        private string $strategy = 'mobile',
    ) {}

    public function handle(SiteSpeedService $service): void
    {
        try {
            // Ensure page is in monitored list
            SiteSpeedPage::firstOrCreate(
                [
                    'project_id' => $this->project->id,
                    'url_hash' => hash('sha256', $this->url),
                ],
                [
                    'url' => $this->url,
                    'is_active' => true,
                ]
            );

            $result = $service->testAndStore($this->project, $this->url, $this->strategy);

            Log::info("Single page speed test complete", [
                'url' => $this->url,
                'strategy' => $this->strategy,
                'score' => $result->performance_score,
            ]);

        } catch (\Throwable $e) {
            Log::error("Single page speed test failed", [
                'url' => $this->url,
                'strategy' => $this->strategy,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return [
            'site-speed-single',
            'project:' . $this->project->id,
        ];
    }
}
