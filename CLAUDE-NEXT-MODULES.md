# SEO Platform — Architecture & Module Reference

## Tech Stack

- **Backend**: Laravel 12, PHP 8.3, MySQL 8.4
- **Frontend**: Tailwind CSS (CDN), Alpine.js 3.x, Chart.js 4
- **Auth**: Google OAuth via Laravel Socialite
- **APIs**: Google Search Console, Google Analytics (GA4), Anthropic Claude API
- **Queue**: Database driver, jobs processed via `php artisan queue:work`

## All 17 Modules (Complete)

| # | Module | Route Prefix | Tables | Migration Prefix |
|---|--------|-------------|--------|-----------------|
| 1 | Dashboard | /dashboard | — | — |
| 2 | Keyword Research | /projects/{project}/keywords | keywords, ai_keyword_cache | 2026_03_11 |
| 3 | On-Page SEO | /projects/{project}/audits | crawl_batches, page_audits, seo_issues | 2026_03_11 |
| 4 | Backlink Analysis | /projects/{project}/backlinks | backlinks, backlink_snapshots | 2026_03_11 |
| 5 | Rank Tracking | /projects/{project}/rankings | rank_trackings, rank_tracking_configs | 2026_03_11 |
| 6 | Site Speed | /projects/{project}/site-speed | site_speed_projects, site_speed_results | 2026_03_12 |
| 7 | Competitive Research | /competitors | competitor_projects + sub-tables | 2026_03_12 |
| 8 | Analytics (GA4) | /projects/{project}/analytics | — (API) | — |
| 9 | Search Console | /projects/{project}/search-console | — (API) | — |
| 10 | Content Optimization | /content | content_projects, content_briefs, content_pages | 2026_03_13 |
| 11 | Internal Linking | /internal-links | internal_link_projects + sub-tables | 2026_03_14 |
| 12 | Local SEO | /local-seo | local_seo_projects + 6 sub-tables | 2026_03_14 |
| 13 | Schema Markup | /schema | schema_projects + sub-tables | 2026_03_15 |
| 14 | Sitemap Analyzer | /sitemaps | 7 tables (sitemap_*) | 2026_03_15_93xxxx |
| 15 | Redirect Manager | /redirects | 4 tables (redirect_*) | 2026_03_18_94xxxx |
| 16 | Cannibalization | /cannibalization | 3 tables (cannibalization_*) | 2026_03_18_95xxxx |
| 17 | SEO Reporting | /reports | seo_reports, report_sections, report_schedules | 2026_03_18_96xxxx |

## Key Shared Services

| Service | Location | Used By |
|---------|----------|---------|
| `SearchConsoleService` | app/Services/SearchConsoleService.php | Keywords, GSC, Sitemaps, Cannibalization |
| `PageCrawlerService` | app/Services/PageCrawlerService.php | On-Page Audits, Sitemaps, Internal Linking |
| `GoogleAuthService` | app/Services/GoogleAuthService.php | All Google API modules |
| `AiKeywordService` | app/Services/Keywords/AiKeywordService.php | Keywords, Content |
| `AiCannibalizationService` | app/Services/Cannibalization/AiCannibalizationService.php | Cannibalization |
| `AiSitemapService` | app/Services/Sitemap/AiSitemapService.php | Sitemaps |

### SearchConsoleService — String-Based Methods
For modules that don't have a `Project` model (e.g., Sitemap, Cannibalization), use:
- `listSitemapsByProperty(User $user, string $gscProperty): array`
- `fetchSearchPerformanceByProperty(User $user, string $gscProperty, ..., array $dimensions): array`
- `fetchAllSearchPerformanceByProperty(User $user, string $gscProperty, ..., array $dimensions): array`

The original methods (`listSitemaps`, `fetchSearchPerformance`, etc.) still accept `Project` models.

## Coding Conventions

### Models
- `HasFactory`, `$fillable` (not `$guarded`), typed `$casts`
- Typed relationship methods: `BelongsTo`, `HasMany`, `HasOne`
- Status transition methods: `markAnalyzing()`, `markCompleted()`, `markFailed($msg)`
- Query scopes for common filters

### Controllers
- Thin — validate, call service, return view/redirect
- Flash messages via `session()->flash()`
- `view()` with `compact()` for data passing

### Services
- Constructor injection
- Business logic lives here, not in controllers
- External API calls wrapped in try/catch with `Log::error()`
- AI services use Claude API via `Http` facade + `AiKeywordCache` for caching

### Jobs
- `ShouldQueue`, `InteractsWithQueue`, `Queueable`, `SerializesModels`
- Set `$timeout`, `$tries`, `$backoff`
- Status transitions: markAnalyzing → markCompleted / markFailed
- Constructor takes the model (e.g., `SitemapProject`)

### Views
- `@extends('layouts.app')` with `@section('content')`
- Tailwind CSS classes (dark sidebar, light content area)
- Alpine.js for interactivity (filters, tabs, polling, modals)
- Chart.js for visualizations (doughnut, line, bar)
- Inline SVG icons (no icon library)

### Routes
- All inside `Route::middleware('auth')->group()`
- Standalone modules: `/module-name` (e.g., `/sitemaps`, `/redirects`)
- Project-scoped modules: `/projects/{project}/module` (e.g., `/projects/{project}/keywords`)

### Sidebar (layouts/app.blade.php)
- Section header: `<p class="px-3 mb-2 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">`
- Links: `sidebar-link` class with `active` state via `request()->routeIs()`
- Each module gets Overview + New/Create links

### Migrations
- Named: `YYYY_MM_DD_XXXXXX_create_{table}_table.php`
- Foreign keys: `foreignId('x_id')->constrained()->cascadeOnDelete()`
- URL columns: `string('url', 2048)`
- JSON columns: `json('column_name')->nullable()`

## Potential Future Modules

| Module | Priority | Description |
|--------|----------|-------------|
| Log File Analyzer | Medium | Parse server logs for bot crawl analysis |
| Robots.txt Manager | Medium | Visual editor with validation and testing |
| Hreflang / International SEO | Medium | Validate hreflang implementation |
| SERP Preview | Medium | Real-time Google SERP appearance preview |
| Topical Authority Map | Low | Content coverage visualization |
| SEO A/B Testing | Low | Title/meta CTR impact testing |
| Bulk Page Analyzer | Low | Instant multi-URL analysis without crawl |
