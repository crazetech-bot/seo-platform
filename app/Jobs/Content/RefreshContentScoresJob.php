<?php

namespace App\Jobs\Content;

use App\Models\ContentPage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RefreshContentScoresJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600;

    public function handle(): void
    {
        Log::info('Starting weekly content score refresh');

        $pages = ContentPage::whereNotNull('last_crawled_at')
            ->where(function ($q) {
                $q->whereNull('last_analyzed_at')
                  ->orWhereColumn('last_crawled_at', '>', 'last_analyzed_at');
            })
            ->get();

        foreach ($pages as $page) {
            $oldScore = $page->overall_score;

            AnalyzeContentPageJob::dispatch($page->id);

            // Detect significant drops after re-analysis
            if ($oldScore && $page->fresh()->overall_score) {
                $newScore = $page->fresh()->overall_score;
                $drop = $oldScore - $newScore;
                if ($drop > 10) {
                    Log::warning("Content score dropped >10 points", [
                        'page' => $page->url,
                        'old' => $oldScore,
                        'new' => $newScore,
                    ]);
                }
            }
        }

        Log::info("Content score refresh queued for {$pages->count()} pages");
    }
}
