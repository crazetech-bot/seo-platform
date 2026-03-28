<?php

namespace App\Jobs\Sitemap;

use App\Models\SitemapProject;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class WeeklySitemapCheckJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    public function handle(): void
    {
        $projects = SitemapProject::where('status', 'completed')->get();

        Log::info("Weekly sitemap check: re-analyzing {$projects->count()} projects");

        foreach ($projects as $project) {
            AnalyzeSitemapJob::dispatch($project);
        }
    }
}
