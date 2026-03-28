<?php

namespace App\Services\Schema;

use App\Models\SchemaDetection;
use App\Models\SchemaIssue;
use App\Models\SchemaProject;
use Illuminate\Support\Facades\Log;

class SchemaIssueService
{
    /**
     * Detect all schema-related issues for a project.
     */
    public function detect(SchemaProject $project): int
    {
        SchemaIssue::where('project_id', $project->id)->delete();

        $count = 0;
        $count += $this->detectMissingSchema($project);
        $count += $this->detectInvalidJson($project);
        $count += $this->detectMissingRequiredFields($project);
        $count += $this->detectDuplicateSchema($project);
        $count += $this->detectDeprecatedProperties($project);
        $count += $this->detectNotEligible($project);

        Log::info("Detected {$count} schema issues for project {$project->id}");
        return $count;
    }

    /**
     * Pages with no schema at all.
     */
    protected function detectMissingSchema(SchemaProject $project): int
    {
        $pagesWithSchema = SchemaDetection::where('project_id', $project->id)
            ->distinct('page_url')
            ->pluck('page_url');

        // Get all scanned pages that don't have schema
        $allPages = SchemaDetection::where('project_id', $project->id)
            ->distinct('page_url')
            ->pluck('page_url');

        // We can only detect missing schema for pages we know about
        // Flag pages with only Microdata/RDFa but no JSON-LD
        $microdataOnly = SchemaDetection::where('project_id', $project->id)
            ->whereIn('schema_type', ['Microdata', 'RDFa'])
            ->pluck('page_url')
            ->unique();

        $jsonLdPages = SchemaDetection::where('project_id', $project->id)
            ->whereNotIn('schema_type', ['Microdata', 'RDFa'])
            ->pluck('page_url')
            ->unique();

        $count = 0;
        foreach ($microdataOnly as $url) {
            if (!$jsonLdPages->contains($url)) {
                SchemaIssue::create([
                    'project_id' => $project->id,
                    'page_url' => $url,
                    'issue_type' => 'missing_schema',
                    'severity' => 'warning',
                    'schema_type' => null,
                    'description' => "This page uses Microdata/RDFa but no JSON-LD. Google recommends JSON-LD as the preferred format for structured data.",
                    'recommendation' => 'Migrate your structured data to JSON-LD format. Use the Schema Generator to create JSON-LD markup for this page.',
                ]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Invalid JSON in schema blocks.
     */
    protected function detectInvalidJson(SchemaProject $project): int
    {
        $invalid = SchemaDetection::where('project_id', $project->id)
            ->where('is_valid', false)
            ->whereNotIn('schema_type', ['Microdata', 'RDFa'])
            ->get();

        $count = 0;
        foreach ($invalid as $detection) {
            $errors = $detection->validation_errors ?? [];
            $failCount = count(array_filter($errors, fn($e) => ($e['status'] ?? '') === 'fail'));

            SchemaIssue::create([
                'project_id' => $project->id,
                'page_url' => $detection->page_url,
                'issue_type' => 'missing_required_field',
                'severity' => 'critical',
                'schema_type' => $detection->schema_type,
                'description' => "{$detection->schema_type} schema on {$detection->page_url} has {$failCount} validation error(s). Required fields are missing or invalid.",
                'recommendation' => "Fix the {$detection->schema_type} schema by adding all required fields. Use the Schema Generator to create a valid replacement.",
                'affected_field' => $failCount > 0 ? collect($errors)->where('status', 'fail')->first()['field_path'] ?? null : null,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Schemas missing required fields (from validation).
     */
    protected function detectMissingRequiredFields(SchemaProject $project): int
    {
        // Already covered by detectInvalidJson — this detects warning-level missing recommended fields
        $detections = SchemaDetection::where('project_id', $project->id)
            ->where('is_valid', true)
            ->whereNotIn('schema_type', ['Microdata', 'RDFa'])
            ->get();

        $count = 0;
        foreach ($detections as $detection) {
            $errors = $detection->validation_errors ?? [];
            $warnings = array_filter($errors, fn($e) => ($e['status'] ?? '') === 'warning');

            if (count($warnings) >= 3) {
                SchemaIssue::create([
                    'project_id' => $project->id,
                    'page_url' => $detection->page_url,
                    'issue_type' => 'missing_required_field',
                    'severity' => 'info',
                    'schema_type' => $detection->schema_type,
                    'description' => "{$detection->schema_type} schema is valid but missing " . count($warnings) . " recommended fields. Adding them improves rich result eligibility.",
                    'recommendation' => 'Enhance your schema with recommended fields like image, description, and dateModified to maximize rich result potential.',
                ]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Duplicate schema types on same page.
     */
    protected function detectDuplicateSchema(SchemaProject $project): int
    {
        $duplicates = SchemaDetection::where('project_id', $project->id)
            ->whereNotIn('schema_type', ['Microdata', 'RDFa', 'BreadcrumbList'])
            ->selectRaw('page_url, schema_type, COUNT(*) as cnt')
            ->groupBy('page_url', 'schema_type')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $count = 0;
        foreach ($duplicates as $dup) {
            SchemaIssue::create([
                'project_id' => $project->id,
                'page_url' => $dup->page_url,
                'issue_type' => 'duplicate_schema',
                'severity' => 'warning',
                'schema_type' => $dup->schema_type,
                'description' => "Duplicate {$dup->schema_type} schema found ({$dup->cnt} instances) on this page. Multiple schemas of the same type can confuse search engines.",
                'recommendation' => 'Consolidate duplicate schemas into a single, complete instance. Remove redundant schema blocks.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Detect deprecated schema properties.
     */
    protected function detectDeprecatedProperties(SchemaProject $project): int
    {
        $deprecated = [
            'mainEntityOfPage' => 'No longer required for Article schema',
            'dateCreated' => 'Use datePublished instead',
            'interactionCount' => 'Deprecated — use interactionStatistic instead',
        ];

        $detections = SchemaDetection::where('project_id', $project->id)
            ->whereNotIn('schema_type', ['Microdata', 'RDFa'])
            ->get();

        $count = 0;
        foreach ($detections as $detection) {
            $data = json_decode($detection->raw_json, true);
            if (!is_array($data)) continue;

            foreach ($deprecated as $prop => $reason) {
                if (isset($data[$prop])) {
                    SchemaIssue::create([
                        'project_id' => $project->id,
                        'page_url' => $detection->page_url,
                        'issue_type' => 'deprecated_property',
                        'severity' => 'info',
                        'schema_type' => $detection->schema_type,
                        'description' => "Deprecated property \"{$prop}\" found in {$detection->schema_type} schema. {$reason}.",
                        'recommendation' => "Remove or replace the deprecated \"{$prop}\" property.",
                        'affected_field' => $prop,
                    ]);
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Valid schemas that aren't eligible for rich results.
     */
    protected function detectNotEligible(SchemaProject $project): int
    {
        $detections = SchemaDetection::where('project_id', $project->id)
            ->where('is_valid', true)
            ->where('rich_result_eligible', false)
            ->whereNotIn('schema_type', ['Microdata', 'RDFa', 'Organization', 'WebSite', 'WebPage'])
            ->get();

        $count = 0;
        foreach ($detections as $detection) {
            SchemaIssue::create([
                'project_id' => $project->id,
                'page_url' => $detection->page_url,
                'issue_type' => 'not_eligible',
                'severity' => 'info',
                'schema_type' => $detection->schema_type,
                'description' => "{$detection->schema_type} schema is valid but not eligible for rich results. Additional fields or fixes may be needed.",
                'recommendation' => 'Review Google\'s rich result requirements for this schema type and add any missing recommended properties.',
            ]);
            $count++;
        }

        return $count;
    }
}
