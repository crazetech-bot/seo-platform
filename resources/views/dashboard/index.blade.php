<x-app-layout>
    <x-slot:title>Dashboard - SEO Platform</x-slot:title>

    <style>
        .dash-hero { position: relative; background: linear-gradient(135deg, #1e1b4b 0%, #312e81 40%, #4338ca 100%); border-radius: 1rem; padding: 2rem 2.5rem; margin-bottom: 1.75rem; overflow: hidden; }
        .dash-hero::before { content: ''; position: absolute; top: -60%; right: -15%; width: 55%; height: 220%; background: radial-gradient(circle, rgba(129,140,248,0.15) 0%, transparent 55%); pointer-events: none; }
        .dash-hero::after { content: ''; position: absolute; bottom: -40%; left: -8%; width: 35%; height: 160%; background: radial-gradient(circle, rgba(167,139,250,0.08) 0%, transparent 50%); pointer-events: none; }
        .dash-stat { background: white; border: 1px solid #e5e7eb; border-radius: 0.875rem; padding: 1.25rem; position: relative; overflow: hidden; transition: all 0.2s ease; }
        .dash-stat:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.05); transform: translateY(-1px); }
        .dash-stat-accent { position: absolute; top: 0; left: 0; width: 3px; height: 100%; border-radius: 3px 0 0 3px; }
        .dash-project { background: white; border: 1px solid #e5e7eb; border-radius: 0.875rem; transition: all 0.25s cubic-bezier(0.4,0,0.2,1); position: relative; overflow: hidden; }
        .dash-project:hover { border-color: #c7d2fe; box-shadow: 0 8px 30px rgba(79,70,229,0.08), 0 2px 8px rgba(0,0,0,0.04); transform: translateY(-2px); }
        .dash-project::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #6366f1, #8b5cf6); opacity: 0; transition: opacity 0.25s ease; }
        .dash-project:hover::before { opacity: 1; }
        .dash-report-card { background: white; border: 1px solid #e5e7eb; border-radius: 1rem; overflow: hidden; }
        .dash-report-header { background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 1.25rem 1.5rem; border-bottom: 1px solid #e5e7eb; }
        .dash-report-stat { background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 0.625rem; padding: 0.75rem; text-align: center; }
        .dash-report-stat p:first-child { font-size: 0.5625rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 0.25rem; }
        .dash-report-stat p:last-child { font-size: 1rem; font-weight: 700; color: #1e293b; font-variant-numeric: tabular-nums; }
        .dash-section-pill { display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.375rem 0.75rem; border-radius: 0.5rem; font-size: 0.6875rem; font-weight: 500; background: white; border: 1px solid #e5e7eb; color: #475569; transition: all 0.15s ease; }
        .dash-section-pill:hover { border-color: #c7d2fe; background: #fafaff; }
        .dash-quick-link { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 0.625rem; border: 1px solid #f1f5f9; transition: all 0.15s ease; text-decoration: none; }
        .dash-quick-link:hover { background: #f8fafc; border-color: #e5e7eb; }
    </style>

    <div>
        {{-- Hero Header --}}
        <div class="dash-hero">
            <div class="relative z-10 flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <span class="text-[10px] font-semibold text-indigo-300/60 uppercase tracking-[0.15em]">{{ now()->format('l, M d Y') }}</span>
                    </div>
                    <h1 class="text-xl font-bold text-white tracking-tight">Welcome back{{ auth()->user()->name ? ', ' . Str::before(auth()->user()->name, ' ') : '' }}</h1>
                    <p class="text-sm text-indigo-200/60 mt-1">Here's an overview of your SEO portfolio</p>
                </div>
                <div class="flex items-center gap-2.5">
                    @unless($hasGoogleToken)
                    <a href="{{ route('auth.google') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8);">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z" opacity=".7"/></svg>
                        Connect Google
                    </a>
                    @endunless
                    <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white text-indigo-700 font-semibold text-sm hover:bg-indigo-50 transition-all shadow-lg shadow-indigo-900/20">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        New Project
                    </a>
                </div>
            </div>

            {{-- Hero Stats --}}
            @if(!$projects->isEmpty())
            <div class="relative z-10 grid grid-cols-2 md:grid-cols-5 gap-4 mt-6 pt-5 border-t border-white/10">
                <div>
                    <p class="text-2xl font-bold text-white tabular-nums">{{ $projects->count() }}</p>
                    <p class="text-[11px] text-indigo-300/50 font-medium uppercase tracking-wider mt-0.5">Projects</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-white tabular-nums">{{ number_format($totalKeywords) }}</p>
                    <p class="text-[11px] text-indigo-300/50 font-medium uppercase tracking-wider mt-0.5">Keywords</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-white tabular-nums">{{ number_format($totalBacklinks) }}</p>
                    <p class="text-[11px] text-indigo-300/50 font-medium uppercase tracking-wider mt-0.5">Backlinks</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-emerald-400 tabular-nums">{{ $avgPosition ? number_format($avgPosition, 1) : '—' }}</p>
                    <p class="text-[11px] text-indigo-300/50 font-medium uppercase tracking-wider mt-0.5">Avg Position</p>
                </div>
                <div>
                    @php $perfScore = $avgPerformance ? round($avgPerformance) : null; @endphp
                    <p class="text-2xl font-bold tabular-nums {{ $perfScore && $perfScore >= 90 ? 'text-emerald-400' : ($perfScore && $perfScore >= 50 ? 'text-amber-400' : 'text-white') }}">{{ $perfScore ?? '—' }}</p>
                    <p class="text-[11px] text-indigo-300/50 font-medium uppercase tracking-wider mt-0.5">Avg Speed</p>
                </div>
            </div>
            @endif
        </div>

        {{-- Google connection banner (only if no token AND has projects) --}}
        @if(!$hasGoogleToken && !$projects->isEmpty())
            <div class="mb-6 rounded-xl bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/60 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-amber-100 flex-shrink-0">
                        <svg class="h-4 w-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm text-amber-800"><strong>Google not connected.</strong> Link your account for Search Console and Analytics data.</p>
                    </div>
                    <a href="{{ route('auth.google') }}" class="btn btn-sm" style="background: #d97706; color: white;">Connect</a>
                </div>
            </div>
        @endif

        @if($projects->isEmpty())
            {{-- Empty State --}}
            <div class="card" style="padding: 5rem 2rem; text-align: center;">
                <div class="flex items-center justify-center w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-indigo-50 to-violet-50 mb-4">
                    <svg class="h-7 w-7 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">No projects yet</h3>
                <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">Create your first project to start tracking keywords, auditing your site, and monitoring SEO performance.</p>
                <a href="{{ route('projects.create') }}" class="btn btn-primary mt-5">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Create Your First Project
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Main Column --}}
                <div class="lg:col-span-2 space-y-6">
                    {{-- Projects --}}
                    <div>
                        <div class="flex items-center justify-between mb-3.5">
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                <h2 class="text-sm font-semibold text-gray-700">Projects</h2>
                                <span class="text-xs text-gray-400">({{ $projects->count() }})</span>
                            </div>
                            <a href="{{ route('projects.create') }}" class="btn btn-ghost btn-xs text-indigo-600">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                Add
                            </a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @foreach($projects as $project)
                                <a href="{{ route('projects.show', $project) }}" class="dash-project p-5 block group">
                                    <div class="flex items-start justify-between mb-3">
                                        <div class="flex items-start gap-3">
                                            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 group-hover:bg-indigo-100 transition-colors flex-shrink-0">
                                                <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="font-semibold text-gray-900 group-hover:text-indigo-600 transition-colors text-sm">{{ $project->name }}</h3>
                                                <p class="text-[11px] text-gray-400 font-mono truncate mt-0.5">{{ $project->domain }}</p>
                                            </div>
                                        </div>
                                        <span class="badge badge-success flex items-center gap-1">
                                            <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                                            {{ ucfirst($project->status) }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-4 pt-3 border-t border-gray-100">
                                        <div class="flex items-center gap-1.5">
                                            <svg class="h-3 w-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                                            <span class="text-xs font-medium text-gray-500">{{ $project->keywords_count }} keywords</span>
                                        </div>
                                        @if($project->gsc_property)
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span class="text-xs font-medium text-emerald-600">GSC</span>
                                            </div>
                                        @endif
                                        @if($project->ga_property_id)
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                <span class="text-xs font-medium text-blue-600">GA4</span>
                                            </div>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    {{-- Latest Report Summary --}}
                    @if($latestReport)
                    <div>
                        <div class="flex items-center justify-between mb-3.5">
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <h2 class="text-sm font-semibold text-gray-700">Latest Report</h2>
                            </div>
                            <a href="{{ route('reports.index') }}" class="btn btn-ghost btn-xs text-indigo-600">
                                View All ({{ $reportsCount }})
                            </a>
                        </div>

                        <div class="dash-report-card">
                            <div class="dash-report-header">
                                <div class="flex items-center justify-between">
                                    <div class="min-w-0">
                                        <a href="{{ route('reports.show', $latestReport) }}" class="text-sm font-semibold text-gray-800 hover:text-indigo-600 transition-colors">{{ $latestReport->title }}</a>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-[11px] text-gray-500">{{ $latestReport->project->name ?? 'Cross-project' }}</span>
                                            <span class="text-gray-300">&middot;</span>
                                            <span class="text-[11px] text-gray-400 tabular-nums">{{ $latestReport->date_from->format('M d') }} — {{ $latestReport->date_to->format('M d, Y') }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0 ml-4">
                                        @php
                                            $rptColor = $latestReport->getStatusColor();
                                            $rptBadge = match($rptColor) {
                                                'green', 'emerald' => 'badge-success',
                                                'blue' => 'badge-info',
                                                'red', 'rose' => 'badge-danger',
                                                default => 'badge-neutral',
                                            };
                                        @endphp
                                        <span class="badge {{ $rptBadge }}">{{ $latestReport->getStatusLabel() }}</span>
                                        @if($latestReport->status === 'ready' && $latestReport->file_path)
                                        <a href="{{ route('reports.download', $latestReport) }}" class="btn btn-ghost btn-icon btn-xs text-emerald-600" title="Download">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if($latestReportSections && $latestReportSections->count() > 0)
                            <div class="p-5">
                                {{-- Key metrics from report data --}}
                                @php
                                    $overviewData = $latestReportSections->firstWhere('type', 'overview');
                                    $keywordData = $latestReportSections->firstWhere('type', 'keywords');
                                    $backlinkData = $latestReportSections->firstWhere('type', 'backlinks');
                                    $auditData = $latestReportSections->firstWhere('type', 'audit');
                                    $gscData = $latestReportSections->firstWhere('type', 'gsc');
                                @endphp

                                <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 mb-4">
                                    @if($keywordData && !isset($keywordData['data']['error']))
                                    <div class="dash-report-stat">
                                        <p>Keywords</p>
                                        <p>{{ number_format($keywordData['data']['total'] ?? 0) }}</p>
                                    </div>
                                    @endif
                                    @if($gscData && !isset($gscData['data']['error']))
                                    <div class="dash-report-stat">
                                        <p>Clicks</p>
                                        <p class="text-emerald-700">{{ number_format($gscData['data']['total_clicks'] ?? 0) }}</p>
                                    </div>
                                    <div class="dash-report-stat">
                                        <p>Impressions</p>
                                        <p class="text-blue-700">{{ number_format($gscData['data']['total_impressions'] ?? 0) }}</p>
                                    </div>
                                    <div class="dash-report-stat">
                                        <p>Avg Position</p>
                                        <p>{{ $gscData['data']['avg_position'] ?? '—' }}</p>
                                    </div>
                                    @elseif($keywordData && !isset($keywordData['data']['error']))
                                    <div class="dash-report-stat">
                                        <p>Clicks</p>
                                        <p class="text-emerald-700">{{ number_format($keywordData['data']['total_clicks'] ?? 0) }}</p>
                                    </div>
                                    <div class="dash-report-stat">
                                        <p>Impressions</p>
                                        <p class="text-blue-700">{{ number_format($keywordData['data']['total_impressions'] ?? 0) }}</p>
                                    </div>
                                    <div class="dash-report-stat">
                                        <p>Avg Pos</p>
                                        <p>{{ $keywordData['data']['avg_position'] ?? '—' }}</p>
                                    </div>
                                    @endif
                                </div>

                                @if($backlinkData && !isset($backlinkData['data']['error']) && ($backlinkData['data']['total'] ?? 0) > 0)
                                <div class="grid grid-cols-3 gap-2.5 mb-4">
                                    <div class="dash-report-stat">
                                        <p>Backlinks</p>
                                        <p>{{ number_format($backlinkData['data']['total'] ?? 0) }}</p>
                                    </div>
                                    <div class="dash-report-stat">
                                        <p>Active</p>
                                        <p class="text-emerald-700">{{ number_format($backlinkData['data']['active'] ?? 0) }}</p>
                                    </div>
                                    <div class="dash-report-stat">
                                        <p>Avg DA</p>
                                        <p>{{ $backlinkData['data']['avg_da'] ?? '—' }}</p>
                                    </div>
                                </div>
                                @endif

                                {{-- Sections included --}}
                                <div class="flex flex-wrap gap-1.5 mt-1">
                                    @php
                                        $sectionColors = [
                                            'overview' => '#6366f1', 'keywords' => '#8b5cf6', 'rankings' => '#06b6d4',
                                            'backlinks' => '#f59e0b', 'audit' => '#ef4444', 'speed' => '#10b981',
                                            'schema' => '#ec4899', 'sitemaps' => '#14b8a6', 'gsc' => '#3b82f6',
                                        ];
                                    @endphp
                                    @foreach($latestReportSections as $section)
                                    <span class="dash-section-pill">
                                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background: {{ $sectionColors[$section['type']] ?? '#6b7280' }}"></span>
                                        {{ $section['title'] }}
                                    </span>
                                    @endforeach
                                </div>
                            </div>
                            @else
                            <div class="p-5 text-center">
                                <p class="text-sm text-gray-500">
                                    @if($latestReport->status === 'draft')
                                        Report is in draft — <a href="{{ route('reports.show', $latestReport) }}" class="text-indigo-600 font-medium hover:underline">generate it</a> to see data.
                                    @elseif($latestReport->status === 'generating')
                                        Report is being generated...
                                    @else
                                        No section data available.
                                    @endif
                                </p>
                            </div>
                            @endif

                            {{-- Footer --}}
                            <div class="px-5 py-3 bg-gray-50/50 border-t border-gray-100 flex items-center justify-between">
                                <span class="text-[11px] text-gray-400">
                                    @if($latestReport->generated_at)
                                        Generated {{ $latestReport->generated_at->diffForHumans() }}
                                    @else
                                        Updated {{ $latestReport->updated_at->diffForHumans() }}
                                    @endif
                                </span>
                                <a href="{{ route('reports.show', $latestReport) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors flex items-center gap-1">
                                    View Report
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Sidebar --}}
                <div class="space-y-5">
                    {{-- Health Overview --}}
                    @if($latestCrawl)
                    <div class="card p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <h3 class="text-sm font-semibold text-gray-700">Site Health</h3>
                        </div>

                        @php $healthScore = $latestCrawl->health_score ? round($latestCrawl->health_score) : null; @endphp
                        <div class="flex items-center justify-center mb-4">
                            <div class="relative">
                                <svg class="w-24 h-24 -rotate-90" viewBox="0 0 100 100">
                                    <circle cx="50" cy="50" r="42" fill="none" stroke="#f1f5f9" stroke-width="8"/>
                                    @if($healthScore)
                                    <circle cx="50" cy="50" r="42" fill="none"
                                            stroke="{{ $healthScore >= 80 ? '#10b981' : ($healthScore >= 50 ? '#f59e0b' : '#ef4444') }}"
                                            stroke-width="8" stroke-linecap="round"
                                            stroke-dasharray="{{ 2 * 3.14159 * 42 * ($healthScore / 100) }} {{ 2 * 3.14159 * 42 * (1 - $healthScore / 100) }}"/>
                                    @endif
                                </svg>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <span class="text-2xl font-bold {{ $healthScore && $healthScore >= 80 ? 'text-emerald-600' : ($healthScore && $healthScore >= 50 ? 'text-amber-600' : 'text-gray-400') }} tabular-nums">{{ $healthScore ?? '—' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="text-center p-2 rounded-lg bg-gray-50">
                                <p class="text-lg font-bold text-gray-900 tabular-nums">{{ number_format($latestCrawl->pages_crawled ?? 0) }}</p>
                                <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Pages</p>
                            </div>
                            <div class="text-center p-2 rounded-lg bg-gray-50">
                                <p class="text-lg font-bold {{ ($latestCrawl->total_issues ?? 0) > 0 ? 'text-amber-600' : 'text-emerald-600' }} tabular-nums">{{ number_format($latestCrawl->total_issues ?? 0) }}</p>
                                <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Issues</p>
                            </div>
                        </div>

                        <p class="text-[11px] text-gray-400 text-center mt-3">Last crawl {{ $latestCrawl->completed_at ? $latestCrawl->completed_at->diffForHumans() : 'recently' }}</p>
                    </div>
                    @endif

                    {{-- Reports Summary --}}
                    <div class="card p-5">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <h3 class="text-sm font-semibold text-gray-700">Reports</h3>
                            </div>
                            <a href="{{ route('reports.create') }}" class="btn btn-ghost btn-icon btn-xs text-indigo-600" title="New Report">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            </a>
                        </div>

                        <div class="flex items-center gap-4 mb-4">
                            <div class="text-center flex-1">
                                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $reportsCount }}</p>
                                <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Total</p>
                            </div>
                            <div class="w-px h-10 bg-gray-100"></div>
                            <div class="text-center flex-1">
                                <p class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $reportsReady }}</p>
                                <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Ready</p>
                            </div>
                        </div>

                        <a href="{{ route('reports.index') }}" class="btn btn-secondary w-full justify-center btn-sm">
                            View All Reports
                        </a>
                    </div>

                    {{-- Quick Links --}}
                    <div class="card p-5">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Quick Actions</h3>
                        @php $firstProject = $projects->first(); @endphp
                        <div class="space-y-1.5">
                            <a href="{{ route('projects.audits.index', $firstProject) }}" class="dash-quick-link">
                                <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-red-50 flex-shrink-0">
                                    <svg class="h-3.5 w-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </div>
                                <span class="text-xs font-medium text-gray-600">Site Audit</span>
                            </a>
                            <a href="{{ route('site-speed.index', $firstProject) }}" class="dash-quick-link">
                                <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 flex-shrink-0">
                                    <svg class="h-3.5 w-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <span class="text-xs font-medium text-gray-600">Site Speed</span>
                            </a>
                            <a href="{{ route('backlinks.index', $firstProject) }}" class="dash-quick-link">
                                <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-amber-50 flex-shrink-0">
                                    <svg class="h-3.5 w-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                </div>
                                <span class="text-xs font-medium text-gray-600">Backlinks</span>
                            </a>
                            <a href="{{ route('rankings.index', $firstProject) }}" class="dash-quick-link">
                                <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-cyan-50 flex-shrink-0">
                                    <svg class="h-3.5 w-3.5 text-cyan-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                </div>
                                <span class="text-xs font-medium text-gray-600">Rank Tracking</span>
                            </a>
                            <a href="{{ route('reports.create') }}" class="dash-quick-link">
                                <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-violet-50 flex-shrink-0">
                                    <svg class="h-3.5 w-3.5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                </div>
                                <span class="text-xs font-medium text-gray-600">New Report</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
