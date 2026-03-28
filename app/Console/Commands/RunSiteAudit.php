<?php

namespace App\Console\Commands;

use App\Jobs\CrawlSiteJob;
use App\Jobs\CrawlSinglePageJob;
use App\Models\CrawlBatch;
use App\Models\Project;
use Illuminate\Console\Command;

class RunSiteAudit extends Command
{
    protected $signature = 'seo:audit
        {--project= : Project ID to audit}
        {--url= : Single URL to audit (instead of full site crawl)}
        {--max-pages=100 : Maximum pages to crawl}
        {--max-depth=5 : Maximum crawl depth}';

    protected $description = 'Run an on-page SEO audit for a project';

    public function handle(): int
    {
        $projectId = $this->option('project');

        if (!$projectId) {
            $projects = Project::active()->get(['id', 'name', 'domain']);
            if ($projects->isEmpty()) {
                $this->error('No active projects found.');
                return 1;
            }

            $this->table(['ID', 'Name', 'Domain'], $projects->toArray());
            $projectId = $this->ask('Enter project ID to audit');
        }

        $project = Project::find($projectId);
        if (!$project) {
            $this->error("Project #{$projectId} not found.");
            return 1;
        }

        $url = $this->option('url');
        $crawlType = $url ? 'single_page' : 'full';

        $batch = CrawlBatch::create([
            'project_id' => $project->id,
            'user_id' => $project->user_id,
            'crawl_type' => $crawlType,
            'max_pages' => (int) $this->option('max-pages'),
            'max_depth' => (int) $this->option('max-depth'),
        ]);

        $this->info("Starting {$crawlType} audit for {$project->name} ({$project->domain})...");
        $this->info("Batch ID: {$batch->id}");

        if ($url) {
            CrawlSinglePageJob::dispatchSync($batch, $url);
        } else {
            CrawlSiteJob::dispatchSync($batch);
        }

        $batch->refresh();

        $this->newLine();
        $this->info("Audit complete!");
        $this->table(
            ['Status', 'Pages Crawled', 'Failed', 'Avg Score', 'Total Issues'],
            [[
                $batch->status,
                $batch->pages_crawled,
                $batch->pages_failed,
                $batch->avg_seo_score ? number_format($batch->avg_seo_score, 1) : 'N/A',
                $batch->total_issues,
            ]]
        );

        return 0;
    }
}
