<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BacklinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\KeywordResearchController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RankTrackingController;
use App\Http\Controllers\SearchConsoleController;
use App\Http\Controllers\CompetitorAnalysisController;
use App\Http\Controllers\CompetitorExportController;
use App\Http\Controllers\CompetitorProjectController;
use App\Http\Controllers\SiteSpeedController;
use App\Http\Controllers\ContentProjectController;
use App\Http\Controllers\ContentBriefController;
use App\Http\Controllers\ContentAnalysisController;
use App\Http\Controllers\ContentSuggestionController;
use App\Http\Controllers\InternalLinkProjectController;
use App\Http\Controllers\InternalLinkAnalysisController;
use App\Http\Controllers\SchemaProjectController;
use App\Http\Controllers\SchemaAnalysisController;
use App\Http\Controllers\LocalSeoProjectController;
use App\Http\Controllers\LocalGbpController;
use App\Http\Controllers\LocalKeywordController;
use App\Http\Controllers\LocalNapController;
use App\Http\Controllers\LocalCompetitorController;
use App\Http\Controllers\LocalAuditController;
use App\Http\Controllers\LocalExportController;
use App\Http\Controllers\SitemapProjectController;
use App\Http\Controllers\SitemapAnalysisController;
use App\Http\Controllers\SitemapGeneratorController;
use App\Http\Controllers\RedirectProjectController;
use App\Http\Controllers\RedirectAnalysisController;
use App\Http\Controllers\CannibalizationProjectController;
use App\Http\Controllers\CannibalizationAnalysisController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('auth.login');
})->name('home');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

/*
|--------------------------------------------------------------------------
| Google OAuth Routes
|--------------------------------------------------------------------------
*/
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::post('/auth/logout', [GoogleAuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Projects
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

    // Keywords (Module 1)
    Route::get('/projects/{project}/keywords', [KeywordController::class, 'index'])->name('keywords.index');
    Route::get('/projects/{project}/keywords/opportunities', [KeywordController::class, 'opportunities'])->name('keywords.opportunities');
    Route::post('/projects/{project}/keywords/sync', [KeywordController::class, 'sync'])->name('keywords.sync');
    Route::patch('/keywords/{keyword}/status', [KeywordController::class, 'updateStatus'])->name('keywords.updateStatus');
    Route::post('/projects/{project}/keywords/bulk-status', [KeywordController::class, 'bulkUpdateStatus'])->name('keywords.bulkUpdateStatus');

    // Keyword Research (AI-powered)
    Route::get('/projects/{project}/keyword-research', [KeywordResearchController::class, 'show'])->name('keyword-research.show');
    Route::get('/projects/{project}/keyword-research/discover', [KeywordResearchController::class, 'discover'])->name('keyword-research.discover');
    Route::post('/projects/{project}/keyword-research/discover', [KeywordResearchController::class, 'runDiscover'])->name('keyword-research.runDiscover');
    Route::post('/projects/{project}/keyword-research/add-keywords', [KeywordResearchController::class, 'addKeywords'])->name('keyword-research.addKeywords');
    Route::get('/projects/{project}/keyword-research/opportunities', [KeywordResearchController::class, 'opportunities'])->name('keyword-research.opportunities');
    Route::get('/projects/{project}/keyword-research/keyword/{keyword}/recommendation', [KeywordResearchController::class, 'recommendation'])->name('keyword-research.recommendation');
    Route::get('/projects/{project}/keyword-research/clusters', [KeywordResearchController::class, 'clusters'])->name('keyword-research.clusters');
    Route::post('/projects/{project}/keyword-research/clusters', [KeywordResearchController::class, 'buildCluster'])->name('keyword-research.buildCluster');
    Route::get('/projects/{project}/keyword-research/forecast', [KeywordResearchController::class, 'forecast'])->name('keyword-research.forecast');
    Route::post('/projects/{project}/keyword-research/sync-gsc', [KeywordResearchController::class, 'syncGsc'])->name('keyword-research.syncGsc');
    Route::post('/projects/{project}/keyword-research/run-analysis', [KeywordResearchController::class, 'runAnalysis'])->name('keyword-research.runAnalysis');
    Route::get('/projects/{project}/keyword-research/export', [KeywordResearchController::class, 'exportCsv'])->name('keyword-research.export');

    // Audits (Module 2)
    Route::get('/projects/{project}/audits', [AuditController::class, 'index'])->name('projects.audits.index');
    Route::get('/projects/{project}/audits/crawls', [AuditController::class, 'crawls'])->name('projects.audits.crawls');
    Route::post('/projects/{project}/audits/crawl', [AuditController::class, 'startCrawl'])->name('projects.audits.start-crawl');
    Route::get('/projects/{project}/audits/crawl/{batch}', [AuditController::class, 'crawlStatus'])->name('projects.audits.crawl-status');
    Route::get('/projects/{project}/audits/issues', [AuditController::class, 'issues'])->name('projects.audits.issues');
    Route::get('/projects/{project}/audits/crawl-progress', [AuditController::class, 'crawlProgress'])->name('projects.audits.crawl-progress');
    Route::get('/projects/{project}/audits/roadmap', [AuditController::class, 'roadmap'])->name('projects.audits.roadmap');
    Route::get('/projects/{project}/audits/export/{batch}', [AuditController::class, 'exportCsv'])->name('projects.audits.export');
    Route::get('/projects/{project}/audits/{audit}', [AuditController::class, 'show'])->name('projects.audits.show');
    Route::patch('/projects/{project}/issues/{issue}', [AuditController::class, 'updateIssue'])->name('projects.audits.update-issue');
    Route::patch('/projects/{project}/issues/bulk', [AuditController::class, 'bulkUpdateIssues'])->name('projects.audits.bulk-update-issues');

    // Backlinks (Module 3)
    Route::get('/projects/{project}/backlinks', [BacklinkController::class, 'index'])->name('backlinks.index');
    Route::get('/projects/{project}/backlinks/list', [BacklinkController::class, 'list'])->name('backlinks.list');
    Route::get('/projects/{project}/backlinks/anchors', [BacklinkController::class, 'anchors'])->name('backlinks.anchors');
    Route::get('/projects/{project}/backlinks/domains', [BacklinkController::class, 'domains'])->name('backlinks.domains');
    Route::post('/projects/{project}/backlinks', [BacklinkController::class, 'store'])->name('backlinks.store');
    Route::post('/projects/{project}/backlinks/import', [BacklinkController::class, 'import'])->name('backlinks.import');
    Route::post('/projects/{project}/backlinks/check', [BacklinkController::class, 'check'])->name('backlinks.check');
    Route::delete('/projects/{project}/backlinks/{backlink}', [BacklinkController::class, 'destroy'])->name('backlinks.destroy');

    // Analytics (Module 5 — GA4)
    Route::get('/projects/{project}/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/projects/{project}/analytics/snapshot', [AnalyticsController::class, 'snapshot'])->name('analytics.snapshot');
    Route::post('/projects/{project}/analytics/sync', [AnalyticsController::class, 'sync'])->name('analytics.sync');
    Route::get('/projects/{project}/analytics/settings', [AnalyticsController::class, 'settings'])->name('analytics.settings');
    Route::post('/projects/{project}/analytics/settings', [AnalyticsController::class, 'saveSettings'])->name('analytics.saveSettings');

    // Search Console (GSC)
    Route::get('/projects/{project}/search-console', [SearchConsoleController::class, 'performance'])->name('search-console.performance');
    Route::post('/projects/{project}/search-console/sync', [SearchConsoleController::class, 'sync'])->name('search-console.sync');

    // Rank Tracking (Module 4)
    Route::get('/projects/{project}/rankings', [RankTrackingController::class, 'index'])->name('rankings.index');
    Route::get('/projects/{project}/rankings/history', [RankTrackingController::class, 'history'])->name('rankings.history');
    Route::get('/projects/{project}/rankings/keyword/{keyword}', [RankTrackingController::class, 'keyword'])->name('rankings.keyword');
    Route::get('/projects/{project}/rankings/manage', [RankTrackingController::class, 'manage'])->name('rankings.manage');
    Route::post('/projects/{project}/rankings/keywords', [RankTrackingController::class, 'addKeywords'])->name('rankings.addKeywords');
    Route::delete('/projects/{project}/rankings/keywords', [RankTrackingController::class, 'removeKeywords'])->name('rankings.removeKeywords');
    Route::post('/projects/{project}/rankings/track', [RankTrackingController::class, 'track'])->name('rankings.track');

    // Competitive Research
    Route::get('/competitors', [CompetitorProjectController::class, 'index'])->name('competitors.index');
    Route::get('/competitors/create', [CompetitorProjectController::class, 'create'])->name('competitors.create');
    Route::post('/competitors', [CompetitorProjectController::class, 'store'])->name('competitors.store');
    Route::get('/competitors/{competitor}', [CompetitorProjectController::class, 'show'])->name('competitors.show');
    Route::get('/competitors/{competitor}/traffic', [CompetitorAnalysisController::class, 'traffic'])->name('competitors.traffic');
    Route::get('/competitors/{competitor}/keywords', [CompetitorAnalysisController::class, 'keywords'])->name('competitors.keywords');
    Route::get('/competitors/{competitor}/gaps', [CompetitorAnalysisController::class, 'gaps'])->name('competitors.gaps');
    Route::get('/competitors/{competitor}/serp', [CompetitorAnalysisController::class, 'serp'])->name('competitors.serp');
    Route::get('/competitors/{competitor}/ads', [CompetitorAnalysisController::class, 'ads'])->name('competitors.ads');
    Route::get('/competitors/{competitor}/dynamics', [CompetitorAnalysisController::class, 'dynamics'])->name('competitors.dynamics');
    Route::post('/competitors/{competitor}/refresh', [CompetitorAnalysisController::class, 'refresh'])->name('competitors.refresh');
    Route::get('/competitors/{competitor}/export/keywords', [CompetitorExportController::class, 'keywords'])->name('competitors.export.keywords');
    Route::get('/competitors/{competitor}/export/traffic', [CompetitorExportController::class, 'traffic'])->name('competitors.export.traffic');
    Route::get('/competitors/{competitor}/export/report', [CompetitorExportController::class, 'report'])->name('competitors.export.report');

    // Site Speed (Module 8 — Core Web Vitals)
    Route::get('/projects/{project}/site-speed', [SiteSpeedController::class, 'index'])->name('site-speed.index');
    Route::get('/projects/{project}/site-speed/pages', [SiteSpeedController::class, 'pages'])->name('site-speed.pages');
    Route::get('/projects/{project}/site-speed/page/{url}', [SiteSpeedController::class, 'show'])->name('site-speed.show')->where('url', '.*');
    Route::post('/projects/{project}/site-speed/test', [SiteSpeedController::class, 'test'])->name('site-speed.test');
    Route::post('/projects/{project}/site-speed/test-all', [SiteSpeedController::class, 'testAll'])->name('site-speed.testAll');
    Route::get('/projects/{project}/site-speed/manage', [SiteSpeedController::class, 'manage'])->name('site-speed.manage');
    Route::post('/projects/{project}/site-speed/pages', [SiteSpeedController::class, 'addPages'])->name('site-speed.addPages');
    Route::delete('/projects/{project}/site-speed/pages', [SiteSpeedController::class, 'removePages'])->name('site-speed.removePages');

    // Content Optimization
    Route::get('/content', [ContentProjectController::class, 'index'])->name('content.index');
    Route::get('/content/create', [ContentProjectController::class, 'create'])->name('content.create');
    Route::post('/content', [ContentProjectController::class, 'store'])->name('content.store');
    Route::get('/content/{content}', [ContentProjectController::class, 'show'])->name('content.show');
    Route::get('/content/{content}/briefs', [ContentBriefController::class, 'index'])->name('content.briefs.index');
    Route::get('/content/{content}/briefs/create', [ContentBriefController::class, 'create'])->name('content.briefs.create');
    Route::post('/content/{content}/briefs', [ContentBriefController::class, 'store'])->name('content.briefs.store');
    Route::get('/content/{content}/briefs/{brief}', [ContentBriefController::class, 'show'])->name('content.briefs.show');
    Route::get('/content/{content}/briefs/{brief}/edit', [ContentBriefController::class, 'edit'])->name('content.briefs.edit');
    Route::put('/content/{content}/briefs/{brief}', [ContentBriefController::class, 'update'])->name('content.briefs.update');
    Route::get('/content/{content}/briefs/{brief}/export', [ContentBriefController::class, 'export'])->name('content.briefs.export');
    Route::get('/content/{content}/pages', [ContentAnalysisController::class, 'pages'])->name('content.pages');
    Route::get('/content/{content}/pages/{page}', [ContentAnalysisController::class, 'page'])->name('content.page');
    Route::post('/content/{content}/analyze', [ContentAnalysisController::class, 'analyze'])->name('content.analyze');
    Route::get('/content/{content}/gaps', [ContentAnalysisController::class, 'gaps'])->name('content.gaps');
    Route::delete('/content/{content}', [ContentProjectController::class, 'destroy'])->name('content.destroy');
    Route::delete('/content/{content}/briefs/{brief}', [ContentBriefController::class, 'destroy'])->name('content.briefs.destroy');
    Route::delete('/content/{content}/pages/{page}', [ContentAnalysisController::class, 'destroyPage'])->name('content.pages.destroy');
    Route::post('/content/suggestions/{suggestion}/accept', [ContentSuggestionController::class, 'accept'])->name('content.suggestions.accept');
    Route::post('/content/suggestions/{suggestion}/reject', [ContentSuggestionController::class, 'reject'])->name('content.suggestions.reject');
    Route::post('/content/suggestions/bulk', [ContentSuggestionController::class, 'bulk'])->name('content.suggestions.bulk');

    // Internal Linking Analysis
    Route::get('/internal-links', [InternalLinkProjectController::class, 'index'])->name('internal-links.index');
    Route::get('/internal-links/create', [InternalLinkProjectController::class, 'create'])->name('internal-links.create');
    Route::post('/internal-links', [InternalLinkProjectController::class, 'store'])->name('internal-links.store');
    Route::get('/internal-links/{internalLink}', [InternalLinkProjectController::class, 'show'])->name('internal-links.show');
    Route::get('/internal-links/{internalLink}/status', [InternalLinkProjectController::class, 'status'])->name('internal-links.status');
    Route::post('/internal-links/{internalLink}/refresh', [InternalLinkProjectController::class, 'refresh'])->name('internal-links.refresh');
    Route::delete('/internal-links/{internalLink}', [InternalLinkProjectController::class, 'destroy'])->name('internal-links.destroy');
    Route::get('/internal-links/{internalLink}/pages', [InternalLinkAnalysisController::class, 'pages'])->name('internal-links.pages');
    Route::get('/internal-links/{internalLink}/links', [InternalLinkAnalysisController::class, 'links'])->name('internal-links.links');
    Route::get('/internal-links/{internalLink}/issues', [InternalLinkAnalysisController::class, 'issues'])->name('internal-links.issues');
    Route::patch('/internal-links/{internalLink}/issues/{issue}', [InternalLinkAnalysisController::class, 'updateIssue'])->name('internal-links.updateIssue');
    Route::get('/internal-links/{internalLink}/opportunities', [InternalLinkAnalysisController::class, 'opportunities'])->name('internal-links.opportunities');
    Route::patch('/internal-links/{internalLink}/opportunities/{opportunity}', [InternalLinkAnalysisController::class, 'updateOpportunity'])->name('internal-links.updateOpportunity');
    Route::get('/internal-links/{internalLink}/graph', [InternalLinkAnalysisController::class, 'graph'])->name('internal-links.graph');
    Route::get('/internal-links/{internalLink}/graph/data', [InternalLinkAnalysisController::class, 'graphData'])->name('internal-links.graphData');
    Route::get('/internal-links/{internalLink}/orphans', [InternalLinkAnalysisController::class, 'orphans'])->name('internal-links.orphans');
    Route::get('/internal-links/{internalLink}/anchors', [InternalLinkAnalysisController::class, 'anchors'])->name('internal-links.anchors');
    Route::get('/internal-links/{internalLink}/export/issues', [InternalLinkAnalysisController::class, 'exportIssues'])->name('internal-links.exportIssues');
    Route::get('/internal-links/{internalLink}/export/links', [InternalLinkAnalysisController::class, 'exportLinks'])->name('internal-links.exportLinks');

    // Schema Markup Manager
    Route::get('/schema', [SchemaProjectController::class, 'index'])->name('schema.index');
    Route::get('/schema/create', [SchemaProjectController::class, 'create'])->name('schema.create');
    Route::post('/schema', [SchemaProjectController::class, 'store'])->name('schema.store');
    Route::get('/schema/{schema}', [SchemaProjectController::class, 'show'])->name('schema.show');
    Route::get('/schema/{schema}/status', [SchemaProjectController::class, 'status'])->name('schema.status');
    Route::post('/schema/{schema}/scan', [SchemaProjectController::class, 'scan'])->name('schema.scan');
    Route::delete('/schema/{schema}', [SchemaProjectController::class, 'destroy'])->name('schema.destroy');
    Route::get('/schema/{schema}/pages', [SchemaAnalysisController::class, 'pages'])->name('schema.pages');
    Route::get('/schema/{schema}/pages/{pageId}', [SchemaAnalysisController::class, 'page'])->name('schema.page')->where('pageId', '.*');
    Route::get('/schema/{schema}/issues', [SchemaAnalysisController::class, 'issues'])->name('schema.issues');
    Route::patch('/schema/{schema}/issues/{issue}', [SchemaAnalysisController::class, 'updateIssue'])->name('schema.updateIssue');
    Route::get('/schema/{schema}/generate', [SchemaAnalysisController::class, 'generateForm'])->name('schema.generateForm');
    Route::post('/schema/{schema}/generate', [SchemaAnalysisController::class, 'generate'])->name('schema.generate');
    Route::get('/schema/{schema}/generated', [SchemaAnalysisController::class, 'generatedList'])->name('schema.generated');
    Route::get('/schema/{schema}/generated/{generated}', [SchemaAnalysisController::class, 'generatedShow'])->name('schema.generated.show');
    Route::put('/schema/{schema}/generated/{generated}', [SchemaAnalysisController::class, 'generatedUpdate'])->name('schema.generated.update');
    Route::post('/schema/{schema}/generated/{generated}/deploy', [SchemaAnalysisController::class, 'deploy'])->name('schema.generated.deploy');
    Route::get('/schema/{schema}/templates', [SchemaAnalysisController::class, 'templates'])->name('schema.templates');
    Route::get('/schema/{schema}/templates/{template}', [SchemaAnalysisController::class, 'templateShow'])->name('schema.template.show');
    Route::post('/schema/{schema}/templates/{template}/fill', [SchemaAnalysisController::class, 'templateFill'])->name('schema.template.fill');
    Route::get('/schema/{schema}/export/csv', [SchemaAnalysisController::class, 'exportCsv'])->name('schema.exportCsv');

    // Local SEO / Google Business Profile
    Route::get('/local-seo', [LocalSeoProjectController::class, 'index'])->name('local-seo.index');
    Route::get('/local-seo/create', [LocalSeoProjectController::class, 'create'])->name('local-seo.create');
    Route::post('/local-seo', [LocalSeoProjectController::class, 'store'])->name('local-seo.store');
    Route::get('/local-seo/{localSeo}', [LocalSeoProjectController::class, 'show'])->name('local-seo.show');
    Route::get('/local-seo/{localSeo}/status', [LocalSeoProjectController::class, 'status'])->name('local-seo.status');
    Route::delete('/local-seo/{localSeo}', [LocalSeoProjectController::class, 'destroy'])->name('local-seo.destroy');

    // GBP
    Route::get('/local-seo/{localSeo}/gbp', [LocalGbpController::class, 'profile'])->name('local-seo.gbp.profile');
    Route::get('/local-seo/{localSeo}/gbp/insights', [LocalGbpController::class, 'insights'])->name('local-seo.gbp.insights');
    Route::get('/local-seo/{localSeo}/gbp/reviews', [LocalGbpController::class, 'reviews'])->name('local-seo.gbp.reviews');
    Route::post('/local-seo/{localSeo}/gbp/reviews/{review}/generate-reply', [LocalGbpController::class, 'generateReply'])->name('local-seo.gbp.generateReply');
    Route::post('/local-seo/{localSeo}/gbp/reviews/{review}/reply', [LocalGbpController::class, 'reply'])->name('local-seo.gbp.reply');
    Route::post('/local-seo/{localSeo}/gbp/refresh', [LocalGbpController::class, 'refresh'])->name('local-seo.gbp.refresh');

    // Local Keywords
    Route::get('/local-seo/{localSeo}/keywords', [LocalKeywordController::class, 'index'])->name('local-seo.keywords.index');
    Route::get('/local-seo/{localSeo}/keywords/create', [LocalKeywordController::class, 'create'])->name('local-seo.keywords.create');
    Route::post('/local-seo/{localSeo}/keywords', [LocalKeywordController::class, 'store'])->name('local-seo.keywords.store');
    Route::post('/local-seo/{localSeo}/keywords/refresh', [LocalKeywordController::class, 'refresh'])->name('local-seo.keywords.refresh');
    Route::get('/local-seo/{localSeo}/keywords/suggestions', [LocalKeywordController::class, 'suggestions'])->name('local-seo.keywords.suggestions');

    // NAP Consistency
    Route::get('/local-seo/{localSeo}/nap', [LocalNapController::class, 'index'])->name('local-seo.nap.index');
    Route::post('/local-seo/{localSeo}/nap/scan', [LocalNapController::class, 'scan'])->name('local-seo.nap.scan');
    Route::get('/local-seo/{localSeo}/nap/citations', [LocalNapController::class, 'citations'])->name('local-seo.nap.citations');
    Route::get('/local-seo/{localSeo}/nap/issues', [LocalNapController::class, 'issues'])->name('local-seo.nap.issues');
    Route::patch('/local-seo/{localSeo}/nap/issues/{issue}', [LocalNapController::class, 'fix'])->name('local-seo.nap.fix');

    // Local Competitors
    Route::get('/local-seo/{localSeo}/competitors', [LocalCompetitorController::class, 'index'])->name('local-seo.competitors.index');
    Route::post('/local-seo/{localSeo}/competitors', [LocalCompetitorController::class, 'store'])->name('local-seo.competitors.store');
    Route::delete('/local-seo/{localSeo}/competitors/{competitor}', [LocalCompetitorController::class, 'destroy'])->name('local-seo.competitors.destroy');
    Route::get('/local-seo/{localSeo}/competitors/rankings', [LocalCompetitorController::class, 'rankings'])->name('local-seo.competitors.rankings');

    // Local Audit
    Route::get('/local-seo/{localSeo}/audit', [LocalAuditController::class, 'index'])->name('local-seo.audit.index');
    Route::post('/local-seo/{localSeo}/audit/run', [LocalAuditController::class, 'run'])->name('local-seo.audit.run');
    Route::get('/local-seo/{localSeo}/audit/issues', [LocalAuditController::class, 'issues'])->name('local-seo.audit.issues');
    Route::patch('/local-seo/{localSeo}/audit/issues/{issue}', [LocalAuditController::class, 'updateIssue'])->name('local-seo.audit.update');

    // Local SEO Exports
    Route::get('/local-seo/{localSeo}/export/keywords', [LocalExportController::class, 'keywords'])->name('local-seo.export.keywords');
    Route::get('/local-seo/{localSeo}/export/citations', [LocalExportController::class, 'citations'])->name('local-seo.export.citations');
    Route::get('/local-seo/{localSeo}/export/report', [LocalExportController::class, 'report'])->name('local-seo.export.report');

    // Sitemap Analyzer
    Route::get('/sitemaps', [SitemapProjectController::class, 'index'])->name('sitemaps.index');
    Route::get('/sitemaps/create', [SitemapProjectController::class, 'create'])->name('sitemaps.create');
    Route::post('/sitemaps', [SitemapProjectController::class, 'store'])->name('sitemaps.store');
    Route::get('/sitemaps/{sitemap}', [SitemapProjectController::class, 'show'])->name('sitemaps.show');
    Route::delete('/sitemaps/{sitemap}', [SitemapProjectController::class, 'destroy'])->name('sitemaps.destroy');
    Route::get('/sitemaps/{sitemap}/files', [SitemapAnalysisController::class, 'files'])->name('sitemaps.files');
    Route::get('/sitemaps/{sitemap}/urls', [SitemapAnalysisController::class, 'urls'])->name('sitemaps.urls');
    Route::get('/sitemaps/{sitemap}/issues', [SitemapAnalysisController::class, 'issues'])->name('sitemaps.issues');
    Route::patch('/sitemaps/{sitemap}/issues/{issue}', [SitemapAnalysisController::class, 'updateIssue'])->name('sitemaps.updateIssue');
    Route::get('/sitemaps/{sitemap}/missing', [SitemapAnalysisController::class, 'missing'])->name('sitemaps.missing');
    Route::get('/sitemaps/{sitemap}/orphaned', [SitemapAnalysisController::class, 'orphaned'])->name('sitemaps.orphaned');
    Route::get('/sitemaps/{sitemap}/comparison', [SitemapAnalysisController::class, 'comparison'])->name('sitemaps.comparison');
    Route::get('/sitemaps/{sitemap}/gsc', [SitemapAnalysisController::class, 'gsc'])->name('sitemaps.gsc');
    Route::post('/sitemaps/{sitemap}/refresh', [SitemapAnalysisController::class, 'refresh'])->name('sitemaps.refresh');
    Route::get('/sitemaps/{sitemap}/status', [SitemapAnalysisController::class, 'status'])->name('sitemaps.status');
    Route::get('/sitemaps/{sitemap}/generate', [SitemapGeneratorController::class, 'create'])->name('sitemaps.generate');
    Route::post('/sitemaps/{sitemap}/generate', [SitemapGeneratorController::class, 'generate'])->name('sitemaps.generate.run');
    Route::post('/sitemaps/{sitemap}/fix', [SitemapGeneratorController::class, 'fix'])->name('sitemaps.fix');
    Route::get('/sitemaps/{sitemap}/download', [SitemapGeneratorController::class, 'download'])->name('sitemaps.download');

    // Redirect Manager
    Route::get('/redirects', [RedirectProjectController::class, 'index'])->name('redirects.index');
    Route::get('/redirects/create', [RedirectProjectController::class, 'create'])->name('redirects.create');
    Route::post('/redirects', [RedirectProjectController::class, 'store'])->name('redirects.store');
    Route::get('/redirects/{redirect}', [RedirectProjectController::class, 'show'])->name('redirects.show');
    Route::delete('/redirects/{redirect}', [RedirectProjectController::class, 'destroy'])->name('redirects.destroy');
    Route::get('/redirects/{redirect}/rules', [RedirectAnalysisController::class, 'rules'])->name('redirects.rules');
    Route::post('/redirects/{redirect}/rules', [RedirectAnalysisController::class, 'storeRule'])->name('redirects.rules.store');
    Route::delete('/redirects/{redirect}/rules/{rule}', [RedirectAnalysisController::class, 'destroyRule'])->name('redirects.rules.destroy');
    Route::get('/redirects/{redirect}/chains', [RedirectAnalysisController::class, 'chains'])->name('redirects.chains');
    Route::get('/redirects/{redirect}/monitors', [RedirectAnalysisController::class, 'monitors'])->name('redirects.monitors');
    Route::post('/redirects/{redirect}/monitors', [RedirectAnalysisController::class, 'storeMonitor'])->name('redirects.monitors.store');
    Route::get('/redirects/{redirect}/import', [RedirectAnalysisController::class, 'import'])->name('redirects.import');
    Route::post('/redirects/{redirect}/import', [RedirectAnalysisController::class, 'importRun'])->name('redirects.import.run');
    Route::get('/redirects/{redirect}/export', [RedirectAnalysisController::class, 'export'])->name('redirects.export');
    Route::post('/redirects/{redirect}/refresh', [RedirectAnalysisController::class, 'refresh'])->name('redirects.refresh');

    // Cannibalization Detector
    Route::get('/cannibalization', [CannibalizationProjectController::class, 'index'])->name('cannibalization.index');
    Route::get('/cannibalization/create', [CannibalizationProjectController::class, 'create'])->name('cannibalization.create');
    Route::post('/cannibalization', [CannibalizationProjectController::class, 'store'])->name('cannibalization.store');
    Route::get('/cannibalization/{cannibalization}', [CannibalizationProjectController::class, 'show'])->name('cannibalization.show');
    Route::delete('/cannibalization/{cannibalization}', [CannibalizationProjectController::class, 'destroy'])->name('cannibalization.destroy');
    Route::get('/cannibalization/{cannibalization}/groups', [CannibalizationAnalysisController::class, 'groups'])->name('cannibalization.groups');
    Route::get('/cannibalization/{cannibalization}/groups/{group}', [CannibalizationAnalysisController::class, 'groupDetail'])->name('cannibalization.group-detail');
    Route::patch('/cannibalization/{cannibalization}/groups/{group}', [CannibalizationAnalysisController::class, 'updateGroup'])->name('cannibalization.update-group');
    Route::post('/cannibalization/{cannibalization}/groups/{group}/ai-recommend', [CannibalizationAnalysisController::class, 'aiRecommend'])->name('cannibalization.ai-recommend');
    Route::post('/cannibalization/{cannibalization}/refresh', [CannibalizationAnalysisController::class, 'refresh'])->name('cannibalization.refresh');
    Route::get('/cannibalization/{cannibalization}/status', [CannibalizationAnalysisController::class, 'status'])->name('cannibalization.status');

    // SEO Reports (Module 17)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{report}/preview', [ReportController::class, 'preview'])->name('reports.preview');
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
    Route::post('/reports/{report}/generate', [ReportController::class, 'generate'])->name('reports.generate');
    Route::get('/reports/{report}/schedule', [ReportController::class, 'schedule'])->name('reports.schedule');
    Route::post('/reports/{report}/schedule', [ReportController::class, 'storeSchedule'])->name('reports.schedule.store');
    Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');

    // Google Account
    Route::post('/auth/google/disconnect', [GoogleAuthController::class, 'disconnect'])->name('auth.google.disconnect');
});
