<?php

namespace App\Jobs\Schema;

use App\Models\SchemaGenerated;
use App\Models\SchemaProject;
use App\Services\Schema\AiSchemaGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateSchemaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 120;

    public function __construct(
        protected SchemaProject $project,
        protected string $pageUrl,
        protected string $schemaType,
    ) {}

    public function handle(AiSchemaGeneratorService $generator): void
    {
        try {
            $result = $generator->generate($this->project, $this->pageUrl, $this->schemaType);

            if ($result) {
                SchemaGenerated::create([
                    'project_id' => $this->project->id,
                    'page_url' => $this->pageUrl,
                    'page_title' => $result['name'] ?? $result['headline'] ?? null,
                    'schema_type' => $this->schemaType,
                    'generated_json' => $result,
                    'status' => 'draft',
                ]);
            }

            Log::info("Schema generated for {$this->pageUrl} ({$this->schemaType})");
        } catch (\Exception $e) {
            Log::error("Schema generation failed: {$e->getMessage()}");
        }
    }
}
