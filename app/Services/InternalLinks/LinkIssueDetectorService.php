<?php

namespace App\Services\InternalLinks;

use App\Models\InternalLink;
use App\Models\InternalLinkIssue;
use App\Models\InternalLinkPage;
use App\Models\InternalLinkProject;
use Illuminate\Support\Facades\Log;

class LinkIssueDetectorService
{
    protected const GENERIC_ANCHORS = [
        'click here', 'here', 'read more', 'more', 'link', 'this',
        'page', 'article', 'learn more', 'find out more', 'see more',
        'continue reading', 'go', 'visit', 'website',
    ];

    /**
     * Detect all internal linking issues for a project.
     */
    public function detect(InternalLinkProject $project): int
    {
        // Clear previous issues
        InternalLinkIssue::where('project_id', $project->id)->delete();

        $issueCount = 0;

        $issueCount += $this->detectBrokenLinks($project);
        $issueCount += $this->detectOrphanPages($project);
        $issueCount += $this->detectSinkPages($project);
        $issueCount += $this->detectGenericAnchors($project);
        $issueCount += $this->detectDeepPages($project);
        $issueCount += $this->detectOverLinkedPages($project);
        $issueCount += $this->detectNofollowInternal($project);
        $issueCount += $this->detectWeakPages($project);
        $issueCount += $this->detectLongAnchors($project);
        $issueCount += $this->detectNavOnlyPages($project);

        Log::info("Detected {$issueCount} internal link issues for project {$project->id}");

        return $issueCount;
    }

    /**
     * CRITICAL: Broken internal links (4xx/5xx targets).
     */
    protected function detectBrokenLinks(InternalLinkProject $project): int
    {
        $brokenPages = InternalLinkPage::where('project_id', $project->id)
            ->where(function ($q) {
                $q->where('http_status', '>=', 400)
                  ->orWhere('http_status', 0);
            })
            ->get();

        $count = 0;
        foreach ($brokenPages as $page) {
            $linkingPages = InternalLink::where('project_id', $project->id)
                ->where('target_url', $page->url)
                ->get();

            foreach ($linkingPages as $link) {
                InternalLinkIssue::create([
                    'project_id' => $project->id,
                    'issue_type' => 'broken_link',
                    'severity' => 'critical',
                    'source_url' => $link->source_url,
                    'target_url' => $page->url,
                    'anchor_text' => $link->anchor_text,
                    'description' => "Broken link found: \"{$link->anchor_text}\" on {$link->source_url} links to {$page->url} which returns HTTP {$page->http_status}.",
                    'recommendation' => 'Fix the broken link by updating the href to a valid URL, or remove the link if the page no longer exists.',
                ]);
                $count++;
            }

            // Mark the links as broken
            InternalLink::where('project_id', $project->id)
                ->where('target_url', $page->url)
                ->update(['is_broken' => true, 'http_status' => $page->http_status]);
        }

        return $count;
    }

    /**
     * CRITICAL: Orphan pages — no inbound internal links.
     */
    protected function detectOrphanPages(InternalLinkProject $project): int
    {
        $orphans = InternalLinkPage::where('project_id', $project->id)
            ->where('is_orphan', true)
            ->get();

        $count = 0;
        foreach ($orphans as $page) {
            InternalLinkIssue::create([
                'project_id' => $project->id,
                'issue_type' => 'orphan_page',
                'severity' => 'critical',
                'source_url' => null,
                'target_url' => $page->url,
                'description' => "Orphan page: \"{$page->title}\" ({$page->url}) has no internal links pointing to it. Search engines may not discover this page.",
                'recommendation' => 'Add internal links from relevant pages to this URL. Consider linking from related content, category pages, or the navigation.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * WARNING: Sink pages — no outbound links.
     */
    protected function detectSinkPages(InternalLinkProject $project): int
    {
        $sinks = InternalLinkPage::where('project_id', $project->id)
            ->where('is_sink', true)
            ->where('http_status', 200)
            ->get();

        $count = 0;
        foreach ($sinks as $page) {
            InternalLinkIssue::create([
                'project_id' => $project->id,
                'issue_type' => 'sink_page',
                'severity' => 'warning',
                'source_url' => $page->url,
                'target_url' => null,
                'description' => "Sink page: \"{$page->title}\" ({$page->url}) has no outbound internal links. Link equity flows in but never flows out.",
                'recommendation' => 'Add relevant outbound internal links to distribute link equity and help users discover more content.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * WARNING: Generic anchor text.
     */
    protected function detectGenericAnchors(InternalLinkProject $project): int
    {
        $links = InternalLink::where('project_id', $project->id)
            ->whereNotNull('anchor_text')
            ->where('anchor_text', '!=', '')
            ->get();

        $count = 0;
        foreach ($links as $link) {
            $anchor = strtolower(trim($link->anchor_text));
            if (in_array($anchor, self::GENERIC_ANCHORS)) {
                InternalLinkIssue::create([
                    'project_id' => $project->id,
                    'issue_type' => 'generic_anchor',
                    'severity' => 'warning',
                    'source_url' => $link->source_url,
                    'target_url' => $link->target_url,
                    'anchor_text' => $link->anchor_text,
                    'description' => "Generic anchor text \"{$link->anchor_text}\" used on {$link->source_url} linking to {$link->target_url}.",
                    'recommendation' => 'Replace with descriptive, keyword-rich anchor text that tells users and search engines what the target page is about.',
                ]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * WARNING: Deep pages (depth > 4 from homepage).
     */
    protected function detectDeepPages(InternalLinkProject $project): int
    {
        $deepPages = InternalLinkPage::where('project_id', $project->id)
            ->where('depth_from_homepage', '>', 4)
            ->where('http_status', 200)
            ->get();

        $count = 0;
        foreach ($deepPages as $page) {
            InternalLinkIssue::create([
                'project_id' => $project->id,
                'issue_type' => 'deep_page',
                'severity' => 'warning',
                'source_url' => null,
                'target_url' => $page->url,
                'description' => "Deep page: \"{$page->title}\" ({$page->url}) is {$page->depth_from_homepage} clicks from homepage. Pages deeper than 3-4 clicks rarely rank well.",
                'recommendation' => 'Add links from higher-level pages (homepage, category pages, pillar content) to reduce depth to 3 clicks or fewer.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * WARNING: Over-linked pages (same page linked 10+ times from same source).
     */
    protected function detectOverLinkedPages(InternalLinkProject $project): int
    {
        $overLinked = InternalLink::where('project_id', $project->id)
            ->selectRaw('source_url, target_url, COUNT(*) as link_count')
            ->groupBy('source_url', 'target_url')
            ->havingRaw('COUNT(*) >= 10')
            ->get();

        $count = 0;
        foreach ($overLinked as $item) {
            InternalLinkIssue::create([
                'project_id' => $project->id,
                'issue_type' => 'over_linked',
                'severity' => 'warning',
                'source_url' => $item->source_url,
                'target_url' => $item->target_url,
                'description' => "Over-linked: {$item->source_url} links to {$item->target_url} {$item->link_count} times. Excessive duplicate links dilute their value.",
                'recommendation' => 'Reduce to 1-2 meaningful links per page pair. Remove duplicate links from navigation, footer, or repetitive content blocks.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * WARNING: Nofollow on internal links.
     */
    protected function detectNofollowInternal(InternalLinkProject $project): int
    {
        $nofollowLinks = InternalLink::where('project_id', $project->id)
            ->where('is_follow', false)
            ->get();

        $count = 0;
        foreach ($nofollowLinks as $link) {
            InternalLinkIssue::create([
                'project_id' => $project->id,
                'issue_type' => 'no_follow_internal',
                'severity' => 'warning',
                'source_url' => $link->source_url,
                'target_url' => $link->target_url,
                'anchor_text' => $link->anchor_text,
                'description' => "Internal nofollow link: \"{$link->anchor_text}\" on {$link->source_url} linking to {$link->target_url} has rel=\"nofollow\".",
                'recommendation' => 'Remove the nofollow attribute from internal links so link equity can flow freely between your pages.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * INFO: Pages with only 1 inbound link.
     */
    protected function detectWeakPages(InternalLinkProject $project): int
    {
        $weakPages = InternalLinkPage::where('project_id', $project->id)
            ->where('unique_inbound_count', 1)
            ->where('http_status', 200)
            ->where('is_orphan', false)
            ->get();

        $count = 0;
        foreach ($weakPages as $page) {
            InternalLinkIssue::create([
                'project_id' => $project->id,
                'issue_type' => 'missing_opportunity',
                'severity' => 'info',
                'source_url' => null,
                'target_url' => $page->url,
                'description' => "Weak page: \"{$page->title}\" ({$page->url}) has only 1 internal link pointing to it. This limits its authority and discoverability.",
                'recommendation' => 'Strengthen this page by adding internal links from 2-3 related pages to improve its ranking potential.',
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * INFO: Long anchor text (>8 words).
     */
    protected function detectLongAnchors(InternalLinkProject $project): int
    {
        $links = InternalLink::where('project_id', $project->id)
            ->whereNotNull('anchor_text')
            ->where('anchor_text', '!=', '')
            ->get();

        $count = 0;
        foreach ($links as $link) {
            $wordCount = str_word_count($link->anchor_text);
            if ($wordCount > 8) {
                InternalLinkIssue::create([
                    'project_id' => $project->id,
                    'issue_type' => 'generic_anchor',
                    'severity' => 'info',
                    'source_url' => $link->source_url,
                    'target_url' => $link->target_url,
                    'anchor_text' => $link->anchor_text,
                    'description' => "Long anchor text ({$wordCount} words): \"{$link->anchor_text}\" on {$link->source_url}.",
                    'recommendation' => 'Keep anchor text concise (2-5 words) and keyword-focused for maximum SEO impact.',
                ]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * INFO: Pages with no content links (only nav/footer).
     */
    protected function detectNavOnlyPages(InternalLinkProject $project): int
    {
        $pages = InternalLinkPage::where('project_id', $project->id)
            ->where('http_status', 200)
            ->where('inbound_links_count', '>', 0)
            ->get();

        $count = 0;
        foreach ($pages as $page) {
            $contentLinks = InternalLink::where('project_id', $project->id)
                ->where('target_url', $page->url)
                ->where('link_position', 'content')
                ->count();

            if ($contentLinks === 0 && $page->inbound_links_count > 0) {
                InternalLinkIssue::create([
                    'project_id' => $project->id,
                    'issue_type' => 'missing_opportunity',
                    'severity' => 'info',
                    'source_url' => null,
                    'target_url' => $page->url,
                    'description' => "No in-content links: \"{$page->title}\" ({$page->url}) only receives links from navigation/footer, not from within page content.",
                    'recommendation' => 'Add contextual in-content links from related articles or pages. Contextual links carry more SEO weight than nav links.',
                ]);
                $count++;
            }
        }

        return $count;
    }
}
