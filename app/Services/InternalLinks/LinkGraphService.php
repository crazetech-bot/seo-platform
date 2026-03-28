<?php

namespace App\Services\InternalLinks;

use App\Models\InternalLink;
use App\Models\InternalLinkGraph;
use App\Models\InternalLinkPage;
use App\Models\InternalLinkProject;
use Illuminate\Support\Facades\Log;

class LinkGraphService
{
    /**
     * Build graph data for D3.js visualization.
     */
    public function build(InternalLinkProject $project): void
    {
        // Clear existing graph data
        InternalLinkGraph::where('project_id', $project->id)->delete();

        $pages = InternalLinkPage::where('project_id', $project->id)
            ->where('http_status', 200)
            ->get();

        if ($pages->isEmpty()) {
            return;
        }

        $domain = strtolower(preg_replace('#^https?://#', '', rtrim($project->domain, '/')));
        $homepageUrl = "https://{$domain}";

        // Assign node types
        foreach ($pages as $page) {
            $nodeType = $this->determineNodeType($page, $homepageUrl);

            // Layout: position based on depth
            $position = $this->calculatePosition($page, $pages->count());

            InternalLinkGraph::create([
                'project_id' => $project->id,
                'node_url' => $page->url,
                'node_title' => $page->title,
                'node_type' => $nodeType,
                'x_position' => $position['x'],
                'y_position' => $position['y'],
                'authority_score' => $page->page_authority_score,
                'inbound_count' => $page->inbound_links_count,
                'outbound_count' => $page->outbound_links_count,
            ]);
        }

        Log::info("Graph built for project {$project->id}: {$pages->count()} nodes");
    }

    /**
     * Determine the node type based on page characteristics.
     */
    protected function determineNodeType(InternalLinkPage $page, string $homepageUrl): string
    {
        $normalizedUrl = rtrim($page->url, '/');
        $normalizedHome = rtrim($homepageUrl, '/');

        if ($normalizedUrl === $normalizedHome) {
            return 'homepage';
        }

        if ($page->is_orphan) {
            return 'orphan';
        }

        if ($page->is_sink) {
            return 'sink';
        }

        // Pillar: high inbound + outbound (top 10% by combined link count)
        if ($page->inbound_links_count >= 10 && $page->outbound_links_count >= 5) {
            return 'pillar';
        }

        return 'cluster';
    }

    /**
     * Calculate visual position for a node (force-directed approximate).
     */
    protected function calculatePosition(InternalLinkPage $page, int $totalPages): array
    {
        $depth = $page->depth_from_homepage;

        // Radial layout: depth determines ring distance from center
        $angle = (crc32($page->url) % 360) * (M_PI / 180);
        $radius = min($depth * 15, 45); // Max 45% from center

        $x = 50 + ($radius * cos($angle));
        $y = 50 + ($radius * sin($angle));

        // Clamp to 5-95 range
        $x = max(5, min(95, $x));
        $y = max(5, min(95, $y));

        return ['x' => round($x, 1), 'y' => round($y, 1)];
    }

    /**
     * Get graph data as JSON for D3.js.
     */
    public function getGraphData(InternalLinkProject $project): array
    {
        $nodes = InternalLinkGraph::where('project_id', $project->id)->get();
        $links = InternalLink::where('project_id', $project->id)->get();

        // Build node list
        $nodeList = [];
        $nodeUrls = [];
        foreach ($nodes as $node) {
            $nodeUrls[$node->node_url] = true;
            $nodeList[] = [
                'id' => $node->node_url,
                'label' => $node->node_title ?: $node->node_url,
                'type' => $node->node_type,
                'authority' => round($node->authority_score),
                'inbound' => $node->inbound_count,
                'outbound' => $node->outbound_count,
                'x' => $node->x_position,
                'y' => $node->y_position,
            ];
        }

        // Build edge list (deduplicate and count)
        $edgeMap = [];
        foreach ($links as $link) {
            // Only include edges where both nodes exist
            if (!isset($nodeUrls[$link->source_url]) || !isset($nodeUrls[$link->target_url])) {
                continue;
            }

            $key = $link->source_url . '|' . $link->target_url;
            if (!isset($edgeMap[$key])) {
                $edgeMap[$key] = [
                    'source' => $link->source_url,
                    'target' => $link->target_url,
                    'anchor' => $link->anchor_text,
                    'weight' => 0,
                ];
            }
            $edgeMap[$key]['weight']++;
        }

        return [
            'nodes' => $nodeList,
            'edges' => array_values($edgeMap),
        ];
    }
}
