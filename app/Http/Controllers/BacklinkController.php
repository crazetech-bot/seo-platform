<?php

namespace App\Http\Controllers;

use App\Jobs\CheckBacklinkHealthJob;
use App\Models\Backlink;
use App\Models\Project;
use App\Services\BacklinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BacklinkController extends Controller
{
    public function __construct(
        protected BacklinkService $backlinkService,
    ) {}

    /**
     * Overview dashboard with charts and summary stats.
     */
    public function index(Project $project)
    {
        $this->authorize('view', $project);

        $profile = $this->backlinkService->analyzeBacklinkProfile($project);
        $linkTypes = $this->backlinkService->getLinkTypeDistribution($project);
        $daDistribution = $this->backlinkService->getDaDistribution($project);
        $growthTrend = $this->backlinkService->getBacklinkGrowthTrend($project, 30);
        $topDomains = $this->backlinkService->getTopReferringDomains($project, 10);
        $statusDistribution = $this->backlinkService->getStatusDistribution($project);

        return view('backlinks.index', compact(
            'project', 'profile', 'linkTypes', 'daDistribution',
            'growthTrend', 'topDomains', 'statusDistribution'
        ));
    }

    /**
     * Paginated, filterable list of all backlinks.
     */
    public function list(Project $project, Request $request)
    {
        $this->authorize('view', $project);

        $query = $project->backlinks();

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('link_type')) {
            $query->where('link_type', $request->link_type);
        }

        if ($request->filled('domain')) {
            $query->where('source_domain', 'like', '%' . $request->domain . '%');
        }

        if ($request->filled('da_min')) {
            $query->where('domain_authority', '>=', (int) $request->da_min);
        }

        if ($request->filled('da_max')) {
            $query->where('domain_authority', '<=', (int) $request->da_max);
        }

        // Sorting
        $sortBy = $request->get('sort', 'first_seen_at');
        $sortDir = $request->get('dir', 'desc');
        $allowedSorts = ['first_seen_at', 'last_seen_at', 'domain_authority', 'source_domain', 'status'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        }

        $backlinks = $query->paginate(25)->withQueryString();

        return view('backlinks.list', compact('project', 'backlinks'));
    }

    /**
     * Anchor text analysis with distribution chart.
     */
    public function anchors(Project $project)
    {
        $this->authorize('view', $project);

        $anchors = $this->backlinkService->getAnchorTextDistribution($project, 50);
        $totalAnchors = $project->backlinks()->whereNotNull('anchor_text')->where('anchor_text', '!=', '')->count();

        return view('backlinks.anchors', compact('project', 'anchors', 'totalAnchors'));
    }

    /**
     * Referring domains breakdown.
     */
    public function domains(Project $project)
    {
        $this->authorize('view', $project);

        $domains = $this->backlinkService->getTopReferringDomains($project, 50);
        $totalDomains = $project->backlinks()->distinct('source_domain')->count('source_domain');

        return view('backlinks.domains', compact('project', 'domains', 'totalDomains'));
    }

    /**
     * Add a single backlink manually.
     */
    public function store(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'source_url' => 'required|url|max:2048',
            'target_url' => 'required|url|max:2048',
            'anchor_text' => 'nullable|string|max:500',
            'link_type' => 'required|in:dofollow,nofollow,ugc,sponsored',
            'domain_authority' => 'nullable|integer|min:0|max:100',
        ]);

        $sourceDomain = parse_url($validated['source_url'], PHP_URL_HOST) ?: $validated['source_url'];

        Backlink::create([
            'project_id' => $project->id,
            'source_url' => $validated['source_url'],
            'source_domain' => $sourceDomain,
            'target_url' => $validated['target_url'],
            'anchor_text' => $validated['anchor_text'] ?? null,
            'link_type' => $validated['link_type'],
            'domain_authority' => $validated['domain_authority'] ?? null,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
            'is_active' => true,
            'status' => 'active',
            'discovered_via' => 'manual',
        ]);

        return redirect()->route('backlinks.list', $project)
            ->with('success', 'Backlink added successfully.');
    }

    /**
     * Import backlinks from CSV (supports standard CSV and GSC export formats).
     */
    public function import(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
            'mark_missing_lost' => 'nullable|boolean',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        if (!$handle) {
            return redirect()->route('backlinks.list', $project)
                ->with('error', 'Could not read the CSV file.');
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return redirect()->route('backlinks.list', $project)
                ->with('error', 'CSV file is empty.');
        }

        // Normalize header names
        $header = array_map(fn($h) => strtolower(trim($h)), $header);

        // Detect GSC export format
        $gscFormat = $this->detectGscFormat($header);

        $imported = 0;
        $skipped = 0;
        $discoveredVia = $gscFormat ? 'gsc_import' : 'csv_import';
        $importedSourceUrls = [];

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== count($header)) {
                    $skipped++;
                    continue;
                }

                $data = array_combine($header, $row);

                if ($gscFormat === 'linking_sites') {
                    $result = $this->parseGscLinkingSites($data, $project);
                } elseif ($gscFormat === 'linked_pages') {
                    $result = $this->parseGscLinkedPages($data, $project);
                } else {
                    $result = $this->parseStandardCsv($data, $project);
                }

                if (!$result) {
                    $skipped++;
                    continue;
                }

                Backlink::updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'source_url' => $result['source_url'],
                        'target_url' => $result['target_url'],
                    ],
                    array_merge($result['attributes'], [
                        'last_seen_at' => now(),
                        'is_active' => true,
                        'status' => 'active',
                        'discovered_via' => $discoveredVia,
                    ])
                );

                $importedSourceUrls[] = $result['source_url'];
                $imported++;
            }

            // Mark stale GSC-imported links as lost
            if ($request->boolean('mark_missing_lost') && $gscFormat && $imported > 0) {
                $lostCount = $project->backlinks()
                    ->where('discovered_via', 'gsc_import')
                    ->where('is_active', true)
                    ->whereNotIn('source_url', $importedSourceUrls)
                    ->update([
                        'status' => 'lost',
                        'is_active' => false,
                    ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Backlink CSV import failed: {$e->getMessage()}");
            fclose($handle);
            return redirect()->route('backlinks.list', $project)
                ->with('error', 'Import failed: ' . $e->getMessage());
        }

        fclose($handle);

        // Take a snapshot after import
        $this->backlinkService->takeSnapshot($project);

        $message = "Imported {$imported} backlinks";
        if ($gscFormat) {
            $message .= " from GSC export";
        }
        if ($skipped > 0) {
            $message .= ". Skipped {$skipped} invalid rows.";
        }
        if (isset($lostCount) && $lostCount > 0) {
            $message .= " Marked {$lostCount} missing links as lost.";
        }

        return redirect()->route('backlinks.list', $project)
            ->with('success', $message);
    }

    /**
     * Detect if the CSV is a GSC export format.
     */
    private function detectGscFormat(array $header): ?string
    {
        // GSC "Top linking sites" export: columns like "site" or "linking site", "total links" or "links"
        if (in_array('site', $header) || in_array('linking site', $header) || in_array('linking sites', $header)) {
            return 'linking_sites';
        }

        // GSC "Top linked pages" export: columns like "target page", "linking sites", "incoming links"
        if (in_array('target page', $header) || in_array('target url', $header)) {
            return 'linked_pages';
        }

        return null;
    }

    /**
     * Parse a row from GSC "Top linking sites" export.
     */
    private function parseGscLinkingSites(array $data, Project $project): ?array
    {
        $site = $data['site'] ?? $data['linking site'] ?? $data['linking sites'] ?? null;
        if (!$site) {
            return null;
        }

        // GSC exports just the domain, not full URLs
        $site = trim($site);
        $sourceDomain = preg_replace('#^https?://#', '', rtrim($site, '/'));
        $sourceUrl = 'https://' . $sourceDomain . '/';

        return [
            'source_url' => $sourceUrl,
            'target_url' => 'https://' . rtrim($project->domain, '/') . '/',
            'attributes' => [
                'source_domain' => $sourceDomain,
                'link_type' => 'dofollow',
                'first_seen_at' => now(),
            ],
        ];
    }

    /**
     * Parse a row from GSC "Top linked pages" export.
     */
    private function parseGscLinkedPages(array $data, Project $project): ?array
    {
        $targetPage = $data['target page'] ?? $data['target url'] ?? null;
        if (!$targetPage || !filter_var($targetPage, FILTER_VALIDATE_URL)) {
            return null;
        }

        // For linked pages, we don't have the specific source URL — store as domain-level
        return [
            'source_url' => 'https://gsc-linked-page-import/',
            'target_url' => $targetPage,
            'attributes' => [
                'source_domain' => 'gsc-aggregate',
                'link_type' => 'dofollow',
                'first_seen_at' => now(),
            ],
        ];
    }

    /**
     * Parse a row from standard CSV format.
     */
    private function parseStandardCsv(array $data, Project $project): ?array
    {
        $sourceUrl = $data['source_url'] ?? $data['source'] ?? $data['url'] ?? null;
        if (!$sourceUrl || !filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
            return null;
        }

        $targetUrl = $data['target_url'] ?? $data['target'] ?? ('https://' . $project->domain);
        $sourceDomain = parse_url($sourceUrl, PHP_URL_HOST) ?: $sourceUrl;

        return [
            'source_url' => $sourceUrl,
            'target_url' => $targetUrl,
            'attributes' => [
                'source_domain' => $sourceDomain,
                'anchor_text' => $data['anchor_text'] ?? $data['anchor'] ?? null,
                'link_type' => in_array($data['link_type'] ?? $data['type'] ?? '', ['dofollow', 'nofollow', 'ugc', 'sponsored'])
                    ? ($data['link_type'] ?? $data['type']) : 'dofollow',
                'domain_authority' => isset($data['domain_authority']) && is_numeric($data['domain_authority'])
                    ? (int) $data['domain_authority'] : (isset($data['da']) && is_numeric($data['da']) ? (int) $data['da'] : null),
                'first_seen_at' => now(),
            ],
        ];
    }

    /**
     * Delete a backlink.
     */
    public function destroy(Project $project, Backlink $backlink)
    {
        $this->authorize('update', $project);

        $backlink->delete();

        return redirect()->route('backlinks.list', $project)
            ->with('success', 'Backlink removed.');
    }

    /**
     * Dispatch backlink health check job.
     */
    public function check(Project $project)
    {
        $this->authorize('update', $project);

        $backlinkCount = $project->backlinks()->where('is_active', true)->count();

        if ($backlinkCount === 0) {
            return redirect()->route('backlinks.index', $project)
                ->with('warning', 'No active backlinks to check.');
        }

        CheckBacklinkHealthJob::dispatch($project->id);

        return redirect()->route('backlinks.index', $project)
            ->with('success', "Health check started for {$backlinkCount} backlinks. Results will update shortly.");
    }
}
