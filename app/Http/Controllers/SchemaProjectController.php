<?php

namespace App\Http\Controllers;

use App\Jobs\Schema\ScanSiteSchemaJob;
use App\Models\SchemaProject;
use Illuminate\Http\Request;

class SchemaProjectController extends Controller
{
    /**
     * List all schema projects.
     */
    public function index()
    {
        $projects = SchemaProject::where('user_id', auth()->id())
            ->withCount(['detections', 'issues', 'richResults'])
            ->latest()
            ->get();

        return view('schema.index', compact('projects'));
    }

    /**
     * Show create project form.
     */
    public function create()
    {
        return view('schema.create');
    }

    /**
     * Store a new project and dispatch scan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'business_name' => 'nullable|string|max:255',
            'business_address' => 'nullable|string|max:1000',
            'business_phone' => 'nullable|string|max:50',
            'logo_url' => 'nullable|url|max:2048',
            'site_name' => 'nullable|string|max:255',
        ]);

        $domain = strtolower(trim($validated['domain']));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');

        $project = SchemaProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'domain' => $domain,
            'business_name' => $validated['business_name'] ?? null,
            'business_address' => $validated['business_address'] ?? null,
            'business_phone' => $validated['business_phone'] ?? null,
            'logo_url' => $validated['logo_url'] ?? null,
            'site_name' => $validated['site_name'] ?? null,
            'status' => 'pending',
        ]);

        ScanSiteSchemaJob::dispatch($project);

        return redirect()->route('schema.show', $project)
            ->with('success', 'Project created! Schema scan started.');
    }

    /**
     * Show project dashboard.
     */
    public function show(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $project = $schema;
        $project->loadCount(['detections', 'issues', 'richResults', 'generated']);

        $validCount = $project->detections()->where('is_valid', true)->whereNotIn('schema_type', ['Microdata', 'RDFa'])->count();
        $invalidCount = $project->detections()->where('is_valid', false)->whereNotIn('schema_type', ['Microdata', 'RDFa'])->count();
        $eligibleCount = $project->richResults()->where('is_eligible', true)->count();
        $criticalIssues = $project->issues()->where('severity', 'critical')->where('status', 'open')->count();

        // Schema type distribution
        $typeDistribution = $project->detections()
            ->whereNotIn('schema_type', ['Microdata', 'RDFa'])
            ->selectRaw('schema_type, COUNT(*) as count')
            ->groupBy('schema_type')
            ->pluck('count', 'schema_type')
            ->toArray();

        // Rich result eligibility by type
        $richResultTypes = $project->richResults()
            ->selectRaw('rich_result_type, SUM(is_eligible) as eligible, COUNT(*) as total')
            ->groupBy('rich_result_type')
            ->get();

        // Issue breakdown
        $issueBreakdown = $project->issues()
            ->where('status', 'open')
            ->selectRaw('issue_type, severity, COUNT(*) as count')
            ->groupBy('issue_type', 'severity')
            ->get();

        // Pages without schema
        $pagesWithSchema = $project->detections()
            ->whereNotIn('schema_type', ['Microdata', 'RDFa'])
            ->distinct('page_url')
            ->count('page_url');

        return view('schema.show', compact(
            'project', 'validCount', 'invalidCount', 'eligibleCount',
            'criticalIssues', 'typeDistribution', 'richResultTypes',
            'issueBreakdown', 'pagesWithSchema'
        ));
    }

    /**
     * Get project status (for polling).
     */
    public function status(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        return response()->json([
            'status' => $schema->status,
            'pages_scanned' => $schema->pages_scanned,
            'schemas_found' => $schema->schemas_found,
            'error_message' => $schema->error_message,
        ]);
    }

    /**
     * Trigger a re-scan.
     */
    public function scan(SchemaProject $schema)
    {
        $this->authorizeProject($schema);

        $schema->update([
            'status' => 'pending',
            'pages_scanned' => 0,
            'schemas_found' => 0,
            'error_message' => null,
        ]);

        ScanSiteSchemaJob::dispatch($schema);

        return redirect()->route('schema.show', $schema)
            ->with('success', 'Re-scan started!');
    }

    /**
     * Delete project.
     */
    public function destroy(SchemaProject $schema)
    {
        $this->authorizeProject($schema);
        $name = $schema->name;
        $schema->delete();

        return redirect()->route('schema.index')
            ->with('success', "Project \"{$name}\" deleted.");
    }

    private function authorizeProject(SchemaProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
