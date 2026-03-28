<?php

namespace App\Jobs\LocalSeo;

use App\Models\LocalSeoProject;
use App\Services\LocalSeo\LocalKeywordService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckLocalKeywordsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(public LocalSeoProject $project) {}

    public function handle(LocalKeywordService $keywordService): void
    {
        try {
            $keywordService->checkAllRankings($this->project);
        } catch (\Throwable $e) {
            Log::error('Local keyword check failed', [
                'project' => $this->project->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
