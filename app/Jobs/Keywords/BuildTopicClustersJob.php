<?php

namespace App\Jobs\Keywords;

use App\Models\KeywordTopicCluster;
use App\Models\Project;
use App\Services\Keywords\AiKeywordService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BuildTopicClustersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 30;
    public int $timeout = 180;

    public function __construct(
        private Project $project,
        private string $pillarTopic,
    ) {}

    public function handle(AiKeywordService $aiService): void
    {
        try {
            $clusterData = $aiService->buildTopicCluster($this->pillarTopic, $this->project);

            if (empty($clusterData['pillar'])) {
                Log::warning('AI returned empty cluster', [
                    'project' => $this->project->id,
                    'topic' => $this->pillarTopic,
                ]);
                return;
            }

            $clusterKeywords = collect($clusterData['clusters'] ?? [])->map(function ($c) {
                return [
                    'keyword' => $c['keyword'],
                    'estimated_volume' => $c['estimated_volume'] ?? 0,
                    'difficulty' => $c['difficulty'] ?? 0,
                    'content_type' => $c['content_type'] ?? 'blog',
                    'intent' => $c['intent'] ?? 'informational',
                ];
            })->toArray();

            KeywordTopicCluster::updateOrCreate(
                [
                    'project_id' => $this->project->id,
                    'pillar_keyword' => $clusterData['pillar']['keyword'] ?? $this->pillarTopic,
                ],
                [
                    'name' => ucfirst($this->pillarTopic),
                    'cluster_keywords' => $clusterKeywords,
                    'total_volume' => $clusterData['total_estimated_volume'] ?? 0,
                    'avg_difficulty' => $clusterData['avg_difficulty'] ?? 0,
                    'traffic_forecast' => (int) round(($clusterData['total_estimated_volume'] ?? 0) * 0.11),
                    'linking_structure' => $clusterData['linking_structure'] ?? [],
                    'ai_response' => $clusterData,
                ]
            );

            Log::info('Topic cluster built', [
                'project' => $this->project->id,
                'topic' => $this->pillarTopic,
                'clusters' => count($clusterKeywords),
            ]);

        } catch (\Throwable $e) {
            Log::error('Topic cluster build failed', [
                'project' => $this->project->id,
                'topic' => $this->pillarTopic,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return ['keyword-cluster', 'project:' . $this->project->id];
    }
}
