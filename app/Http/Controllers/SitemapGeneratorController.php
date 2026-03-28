<?php

namespace App\Http\Controllers;

use App\Jobs\Sitemap\GenerateSitemapJob;
use App\Models\SitemapProject;
use App\Services\Sitemap\SitemapGeneratorService;
use Illuminate\Http\Request;

class SitemapGeneratorController extends Controller
{
    public function create(SitemapProject $sitemap)
    {
        $this->authorizeProject($sitemap);

        $sitemap->loadCount(['urls', 'crawlUrls']);

        // Stats for fix tab
        $brokenCount = $sitemap->crawlUrls()->broken()->count();
        $noindexCount = $sitemap->crawlUrls()->nonIndexable()->count();
        $blockedCount = $sitemap->crawlUrls()->where('is_blocked_by_robots', true)->count();
        $httpCount = $sitemap->crawlUrls()->where('is_https', false)->count();
        $duplicateCount = $sitemap->issues()->byType('duplicate_url')->open()->count();
        $redirectCount = $sitemap->crawlUrls()->redirected()->count();

        return view('sitemaps.generate', compact(
            'sitemap', 'brokenCount', 'noindexCount', 'blockedCount',
            'httpCount', 'duplicateCount', 'redirectCount'
        ));
    }

    public function generate(Request $request, SitemapProject $sitemap, SitemapGeneratorService $generator)
    {
        $this->authorizeProject($sitemap);

        $options = [
            'auto_priority' => $request->boolean('auto_priority', true),
            'auto_changefreq' => $request->boolean('auto_changefreq', true),
            'include_lastmod' => $request->boolean('include_lastmod', true),
            'max_urls_per_file' => $request->integer('max_urls_per_file', 50000),
            'exclude_patterns' => $request->input('exclude_patterns', ''),
            'include_patterns' => $request->input('include_patterns', ''),
        ];

        $xml = $generator->generateFromCrawl($sitemap, $options);
        $generator->storeGenerated($sitemap, $xml);

        return redirect()->route('sitemaps.generate', $sitemap)
            ->with('success', 'Sitemap generated! You can download it below.')
            ->with('generated_xml', $xml);
    }

    public function fix(Request $request, SitemapProject $sitemap, SitemapGeneratorService $generator)
    {
        $this->authorizeProject($sitemap);

        $options = [
            'remove_broken' => $request->boolean('remove_broken', true),
            'remove_noindex' => $request->boolean('remove_noindex', true),
            'remove_blocked' => $request->boolean('remove_blocked', true),
            'fix_http' => $request->boolean('fix_http', true),
            'remove_duplicates' => $request->boolean('remove_duplicates', true),
            'remove_redirects' => $request->boolean('remove_redirects', false),
        ];

        $xml = $generator->fixExisting($sitemap, $options);
        $generator->storeGenerated($sitemap, $xml);

        return redirect()->route('sitemaps.generate', $sitemap)
            ->with('success', 'Fixed sitemap generated!')
            ->with('generated_xml', $xml);
    }

    public function download(SitemapProject $sitemap, SitemapGeneratorService $generator)
    {
        $this->authorizeProject($sitemap);

        $path = $generator->getDownloadPath($sitemap);

        if (!$path) {
            return back()->with('error', 'No generated sitemap found. Generate one first.');
        }

        return response()->download($path, 'sitemap.xml', [
            'Content-Type' => 'application/xml',
        ]);
    }

    private function authorizeProject(SitemapProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
