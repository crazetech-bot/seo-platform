<?php

namespace App\Http\Controllers;

use App\Jobs\Schema\GenerateSchemaJob;
use App\Models\SchemaDetection;
use App\Models\SchemaGenerated;
use App\Models\SchemaIssue;
use App\Models\SchemaProject;
use App\Models\SchemaTemplate;
use App\Services\Schema\AiSchemaGeneratorService;
use Illuminate\Http\Request;

class SchemaAnalysisController extends Controller
{
    /**
     * Pages with schema status.
     */
    public function pages(Request $request, SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        // Get unique pages with their detection summaries
        $query = SchemaDetection::where('project_id', $schema->id)
            ->selectRaw('page_url, page_title,
                COUNT(*) as schema_count,
                SUM(CASE WHEN is_valid = 1 THEN 1 ELSE 0 END) as valid_count,
                SUM(CASE WHEN is_valid = 0 THEN 1 ELSE 0 END) as invalid_count,
                SUM(CASE WHEN rich_result_eligible = 1 THEN 1 ELSE 0 END) as eligible_count,
                GROUP_CONCAT(DISTINCT schema_type) as types,
                MAX(detected_at) as last_detected')
            ->groupBy('page_url', 'page_title');

        if ($filter = $request->get('filter')) {
            if ($filter === 'valid') $query->havingRaw('valid_count > 0 AND invalid_count = 0');
            elseif ($filter === 'invalid') $query->havingRaw('invalid_count > 0');
            elseif ($filter === 'eligible') $query->havingRaw('eligible_count > 0');
        }

        if ($type = $request->get('type')) {
            $query->where('schema_type', $type);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('page_url', 'like', "%{$search}%")
                  ->orWhere('page_title', 'like', "%{$search}%");
            });
        }

        $pages = $query->orderByDesc('schema_count')->paginate(30);

        $schemaTypes = SchemaDetection::where('project_id', $schema->id)
            ->distinct('schema_type')
            ->pluck('schema_type');

        return view('schema.pages', [
            'project' => $schema,
            'pages' => $pages,
            'schemaTypes' => $schemaTypes,
        ]);
    }

    /**
     * Single page schema detail.
     */
    public function page(SchemaProject $schema, $pageId)
    {
        $this->authorizeProject($schema);

        $detections = SchemaDetection::where('project_id', $schema->id)
            ->where('page_url', urldecode($pageId))
            ->with('validations')
            ->get();

        if ($detections->isEmpty()) {
            abort(404);
        }

        $pageUrl = $detections->first()->page_url;
        $pageTitle = $detections->first()->page_title;

        $issues = SchemaIssue::where('project_id', $schema->id)
            ->where('page_url', $pageUrl)
            ->where('status', 'open')
            ->get();

        $generated = SchemaGenerated::where('project_id', $schema->id)
            ->where('page_url', $pageUrl)
            ->latest()
            ->get();

        return view('schema.page-detail', [
            'project' => $schema,
            'pageUrl' => $pageUrl,
            'pageTitle' => $pageTitle,
            'detections' => $detections,
            'issues' => $issues,
            'generated' => $generated,
        ]);
    }

    /**
     * Issues list.
     */
    public function issues(Request $request, SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $query = SchemaIssue::where('project_id', $schema->id);

        if ($severity = $request->get('severity')) {
            $query->where('severity', $severity);
        }
        if ($type = $request->get('type')) {
            $query->where('issue_type', $type);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'open');
        }
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('page_url', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')");
        $issues = $query->paginate(30);

        $counts = SchemaIssue::where('project_id', $schema->id)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN severity='critical' AND status='open' THEN 1 ELSE 0 END) as critical_count,
                SUM(CASE WHEN severity='warning' AND status='open' THEN 1 ELSE 0 END) as warning_count,
                SUM(CASE WHEN severity='info' AND status='open' THEN 1 ELSE 0 END) as info_count,
                SUM(CASE WHEN status='fixed' THEN 1 ELSE 0 END) as fixed_count
            ")
            ->first();

        return view('schema.issues', [
            'project' => $schema,
            'issues' => $issues,
            'counts' => $counts,
        ]);
    }

    /**
     * Update issue status.
     */
    public function updateIssue(Request $request, SchemaProject $schema, SchemaIssue $issue)
    {
        $this->authorizeProject($schema);
        $issue->update(['status' => $request->validate(['status' => 'required|in:open,fixed,ignored'])['status']]);
        return back()->with('success', 'Issue updated.');
    }

    /**
     * Schema generator form.
     */
    public function generateForm(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $templates = SchemaTemplate::where(function ($q) use ($schema) {
            $q->where('is_global', true)
              ->orWhere('user_id', auth()->id())
              ->orWhere('project_id', $schema->id);
        })->get();

        return view('schema.generate', [
            'project' => $schema,
            'templates' => $templates,
        ]);
    }

    /**
     * AI generate schema.
     */
    public function generate(Request $request, SchemaProject $schema, AiSchemaGeneratorService $generator)
    {
        $this->authorizeProject($schema);

        $validated = $request->validate([
            'page_url' => 'required|url|max:2048',
            'schema_type' => 'required|string|max:100',
        ]);

        $result = $generator->generate($schema, $validated['page_url'], $validated['schema_type']);

        if ($result) {
            $generated = SchemaGenerated::create([
                'project_id' => $schema->id,
                'page_url' => $validated['page_url'],
                'schema_type' => $validated['schema_type'],
                'generated_json' => $result,
                'status' => 'draft',
            ]);

            return redirect()->route('schema.generated.show', [$schema, $generated])
                ->with('success', 'Schema generated successfully!');
        }

        return back()->with('error', 'Failed to generate schema. Please try again.');
    }

    /**
     * All generated schemas.
     */
    public function generatedList(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $generated = SchemaGenerated::where('project_id', $schema->id)
            ->latest()
            ->paginate(20);

        return view('schema.generated', [
            'project' => $schema,
            'generated' => $generated,
        ]);
    }

    /**
     * View/edit a generated schema.
     */
    public function generatedShow(SchemaProject $schema, SchemaGenerated $generated)
    {
        $this->authorizeProject($schema);

        return view('schema.generated-detail', [
            'project' => $schema,
            'generated' => $generated,
        ]);
    }

    /**
     * Update generated schema JSON.
     */
    public function generatedUpdate(Request $request, SchemaProject $schema, SchemaGenerated $generated)
    {
        $this->authorizeProject($schema);

        $validated = $request->validate([
            'generated_json' => 'required|string',
            'status' => 'nullable|in:draft,ready,deployed,archived',
        ]);

        $json = json_decode($validated['generated_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return back()->with('error', 'Invalid JSON: ' . json_last_error_msg());
        }

        $generated->update([
            'generated_json' => $json,
            'status' => $validated['status'] ?? $generated->status,
        ]);

        return back()->with('success', 'Schema updated.');
    }

    /**
     * Deploy a generated schema (get snippet).
     */
    public function deploy(SchemaProject $schema, SchemaGenerated $generated)
    {
        $this->authorizeProject($schema);

        $generated->update([
            'status' => 'deployed',
            'deployment_method' => 'code_snippet',
        ]);

        $snippet = '<script type="application/ld+json">' . "\n"
            . json_encode($generated->generated_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
            . '</script>';

        return back()->with('success', 'Schema marked as deployed.')->with('snippet', $snippet);
    }

    /**
     * Template library.
     */
    public function templates(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $builtIn = SchemaTemplate::where('is_global', true)->get();
        $custom = SchemaTemplate::where('user_id', auth()->id())
            ->where('is_global', false)
            ->get();

        return view('schema.templates', [
            'project' => $schema,
            'builtIn' => $builtIn,
            'custom' => $custom,
        ]);
    }

    /**
     * Fill template form.
     */
    public function templateShow(SchemaProject $schema, SchemaTemplate $template)
    {
        $this->authorizeProject($schema);

        return view('schema.template-fill', [
            'project' => $schema,
            'template' => $template,
        ]);
    }

    /**
     * Fill template and save.
     */
    public function templateFill(Request $request, SchemaProject $schema, SchemaTemplate $template)
    {
        $this->authorizeProject($schema);

        $variables = $request->input('variables', []);
        $json = json_encode($template->template_json);

        // Replace template variables
        foreach ($variables as $key => $value) {
            $json = str_replace('{{' . $key . '}}', $value, $json);
        }

        $generated = SchemaGenerated::create([
            'project_id' => $schema->id,
            'page_url' => $request->input('page_url', ''),
            'schema_type' => $template->schema_type,
            'generated_json' => json_decode($json, true),
            'status' => 'draft',
        ]);

        $template->increment('usage_count');

        return redirect()->route('schema.generated.show', [$schema, $generated])
            ->with('success', 'Schema created from template!');
    }

    /**
     * Export issues as CSV.
     */
    public function exportCsv(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $issues = SchemaIssue::where('project_id', $schema->id)->get();

        $csv = "Issue Type,Severity,Status,Schema Type,Page URL,Description,Recommendation\n";
        foreach ($issues as $issue) {
            $csv .= sprintf(
                "\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\"\n",
                $issue->issue_type, $issue->severity, $issue->status,
                $issue->schema_type ?? '', $issue->page_url ?? '',
                str_replace('"', '""', $issue->description),
                str_replace('"', '""', $issue->recommendation)
            );
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"schema-issues-{$schema->id}.csv\"",
        ]);
    }

    private function authorizeProject(SchemaProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
