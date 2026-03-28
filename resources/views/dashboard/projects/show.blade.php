<x-app-layout>
    <x-slot:title>{{ $project->name }} — SEO Platform</x-slot:title>

    <style>
        .prj-hero { position: relative; background: linear-gradient(135deg, #0f172a 0%, #1e293b 45%, #334155 100%); border-radius: 1rem; padding: 2rem 2.5rem; margin-bottom: 1.75rem; overflow: hidden; }
        .prj-hero::before { content: ''; position: absolute; top: -50%; right: -10%; width: 50%; height: 200%; background: radial-gradient(circle, rgba(56,189,248,0.1) 0%, transparent 55%); pointer-events: none; }
        .prj-hero::after { content: ''; position: absolute; bottom: -30%; left: -5%; width: 30%; height: 140%; background: radial-gradient(circle, rgba(99,102,241,0.08) 0%, transparent 50%); pointer-events: none; }
        .prj-metric { background: white; border: 1px solid #e5e7eb; border-radius: 0.875rem; padding: 1.25rem; position: relative; overflow: hidden; transition: all 0.2s ease; }
        .prj-metric:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.05); transform: translateY(-1px); }
        .prj-metric-bar { position: absolute; top: 0; left: 0; width: 3px; height: 100%; border-radius: 3px 0 0 3px; }
        .prj-module-link { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem; background: white; border: 1px solid #e5e7eb; border-radius: 0.875rem; transition: all 0.2s cubic-bezier(0.4,0,0.2,1); text-decoration: none; }
        .prj-module-link:hover { border-color: #c7d2fe; box-shadow: 0 4px 20px rgba(79,70,229,0.08); transform: translateY(-1px); }
        .prj-kw-row { transition: background 0.1s ease; }
        .prj-kw-row:hover { background: #f8fafc; }
        .prj-report-card { background: white; border: 1px solid #e5e7eb; border-radius: 1rem; overflow: hidden; }
        .prj-report-header { background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 1.25rem 1.5rem; border-bottom: 1px solid #e5e7eb; }
        .prj-section-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
    </style>

    <div>
        {{-- Back --}}
        <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm -ml-2 mb-4 text-gray-500">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            All Projects
        </a>

        {{-- Hero Header --}}
        <div class="prj-hero">
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2.5 mb-2">
                            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-white/10 backdrop-blur-sm">
                                <svg class="h-5 w-5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                            </div>
                            <div>
                                <h1 class="text-xl font-bold text-white tracking-tight">{{ $project->name }}</h1>
                                <p class="text-sm text-slate-400 font-mono">{{ $project->domain }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        @if($project->gsc_property)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium" style="background: rgba(16,185,129,0.12); color: #6ee7b7;">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> GSC
                        </span>
                        @endif
                        @if($project->ga_property_id)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium" style="background: rgba(59,130,246,0.12); color: #93c5fd;">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span> GA4
                        </span>
                        @endif
                        <span class="badge badge-success text-xs">{{ ucfirst($project->status) }}</span>
                    </div>
                </div>

                {{-- Hero Stats --}}
                <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mt-6 pt-5 border-t border-white/10">
                    <div>
                        <p class="text-2xl font-bold text-white tabular-nums">{{ number_format($totalKeywords) }}</p>
                        <p class="text-[11px] text-slate-400/60 font-medium uppercase tracking-wider mt-0.5">Keywords</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-emerald-400 tabular-nums">{{ $avgPosition ? number_format($avgPosition, 1) : '—' }}</p>
                        <p class="text-[11px] text-slate-400/60 font-medium uppercase tracking-wider mt-0.5">Avg Position</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-sky-400 tabular-nums">{{ number_format($totalClicks) }}</p>
                        <p class="text-[11px] text-slate-400/60 font-medium uppercase tracking-wider mt-0.5">Total Clicks</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-violet-400 tabular-nums">{{ number_format($totalImpressions) }}</p>
                        <p class="text-[11px] text-slate-400/60 font-medium uppercase tracking-wider mt-0.5">Impressions</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-amber-400 tabular-nums">{{ number_format($totalBacklinks) }}</p>
                        <p class="text-[11px] text-slate-400/60 font-medium uppercase tracking-wider mt-0.5">Backlinks</p>
                    </div>
                    <div>
                        @php $perfScore = $avgPerformance ? round($avgPerformance) : null; @endphp
                        <p class="text-2xl font-bold tabular-nums {{ $perfScore && $perfScore >= 90 ? 'text-emerald-400' : ($perfScore && $perfScore >= 50 ? 'text-amber-400' : 'text-white') }}">{{ $perfScore ?? '—' }}</p>
                        <p class="text-[11px] text-slate-400/60 font-medium uppercase tracking-wider mt-0.5">Speed Score</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Column --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Key Metrics Grid --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
                    <div class="prj-metric">
                        <div class="prj-metric-bar bg-indigo-500"></div>
                        <div class="pl-2">
                            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Keywords</p>
                            <p class="text-xl font-bold text-gray-900 tabular-nums">{{ number_format($totalKeywords) }}</p>
                            <p class="text-[11px] text-gray-400 mt-1">{{ $rankCount }} tracked</p>
                        </div>
                    </div>
                    <div class="prj-metric">
                        <div class="prj-metric-bar bg-amber-500"></div>
                        <div class="pl-2">
                            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Backlinks</p>
                            <p class="text-xl font-bold text-gray-900 tabular-nums">{{ number_format($totalBacklinks) }}</p>
                            <p class="text-[11px] text-emerald-600 mt-1">{{ number_format($activeBacklinks) }} active</p>
                        </div>
                    </div>
                    <div class="prj-metric">
                        <div class="prj-metric-bar bg-cyan-500"></div>
                        <div class="pl-2">
                            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Avg DA</p>
                            <p class="text-xl font-bold text-gray-900 tabular-nums">{{ $avgDa ? number_format($avgDa, 1) : '—' }}</p>
                            <p class="text-[11px] text-gray-400 mt-1">Domain authority</p>
                        </div>
                    </div>
                    <div class="prj-metric">
                        <div class="prj-metric-bar bg-emerald-500"></div>
                        <div class="pl-2">
                            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">CTR</p>
                            @php $ctr = $totalImpressions > 0 ? ($totalClicks / $totalImpressions) * 100 : 0; @endphp
                            <p class="text-xl font-bold text-gray-900 tabular-nums">{{ number_format($ctr, 1) }}%</p>
                            <p class="text-[11px] text-gray-400 mt-1">Click-through rate</p>
                        </div>
                    </div>
                </div>

                {{-- Top Keywords --}}
                @if($topKeywords->count() > 0)
                <div class="card overflow-hidden">
                    <div class="card-header flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                            <h3 class="text-sm font-semibold text-gray-700">Top Keywords</h3>
                            <span class="text-[11px] text-gray-400">(by impressions)</span>
                        </div>
                        <a href="{{ route('keywords.index', $project) }}" class="btn btn-ghost btn-xs text-indigo-600">View All</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="table-header">
                                    <th class="th">Keyword</th>
                                    <th class="th text-right">Position</th>
                                    <th class="th text-right">Clicks</th>
                                    <th class="th text-right">Impressions</th>
                                    <th class="th text-right">Volume</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach($topKeywords as $kw)
                                <tr class="prj-kw-row">
                                    <td class="td">
                                        <span class="text-sm font-medium text-gray-800">{{ Str::limit($kw->keyword, 40) }}</span>
                                    </td>
                                    <td class="td text-right">
                                        @if($kw->avg_position)
                                        <span class="inline-flex items-center justify-center min-w-[2.5rem] px-2 py-0.5 rounded-md text-xs font-bold tabular-nums
                                            {{ $kw->avg_position <= 3 ? 'bg-emerald-50 text-emerald-700' : ($kw->avg_position <= 10 ? 'bg-sky-50 text-sky-700' : ($kw->avg_position <= 20 ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600')) }}">
                                            {{ number_format($kw->avg_position, 1) }}
                                        </span>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="td text-right text-sm font-medium text-gray-700 tabular-nums">{{ number_format($kw->total_clicks) }}</td>
                                    <td class="td text-right text-sm text-gray-500 tabular-nums">{{ number_format($kw->total_impressions) }}</td>
                                    <td class="td text-right text-sm text-gray-500 tabular-nums">{{ $kw->search_volume ? number_format($kw->search_volume) : '—' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Latest Report --}}
                @if($latestReport)
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <h2 class="text-sm font-semibold text-gray-700">Latest Report</h2>
                        </div>
                        <a href="{{ route('reports.index') }}" class="btn btn-ghost btn-xs text-indigo-600">All Reports ({{ $reportsCount }})</a>
                    </div>

                    <div class="prj-report-card">
                        <div class="prj-report-header">
                            <div class="flex items-center justify-between">
                                <div class="min-w-0">
                                    <a href="{{ route('reports.show', $latestReport) }}" class="text-sm font-semibold text-gray-800 hover:text-indigo-600 transition-colors">{{ $latestReport->title }}</a>
                                    <div class="flex items-center gap-2 mt-1">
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
                                    <a href="{{ route('reports.download', $latestReport) }}" class="btn btn-ghost btn-icon btn-xs text-emerald-600" title="Download PDF">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($latestReportSections && $latestReportSections->count() > 0)
                        <div class="p-5">
                            @php
                                $sectionColors = [
                                    'overview' => '#6366f1', 'keywords' => '#8b5cf6', 'rankings' => '#06b6d4',
                                    'backlinks' => '#f59e0b', 'audit' => '#ef4444', 'speed' => '#10b981',
                                    'schema' => '#ec4899', 'sitemaps' => '#14b8a6', 'gsc' => '#3b82f6',
                                    'analytics' => '#f97316', 'competitors' => '#8b5cf6', 'content' => '#6366f1',
                                    'internal_links' => '#0ea5e9', 'local_seo' => '#22c55e', 'redirects' => '#a855f7',
                                    'cannibalization' => '#e11d48',
                                ];
                            @endphp
                            <div class="flex flex-wrap gap-2">
                                @foreach($latestReportSections as $section)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-white border border-gray-100 text-gray-600">
                                    <span class="prj-section-dot" style="background: {{ $sectionColors[$section['type']] ?? '#6b7280' }}"></span>
                                    {{ $section['title'] }}
                                </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="px-5 py-3 bg-gray-50/50 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-[11px] text-gray-400">
                                @if($latestReport->generated_at)
                                    Generated {{ $latestReport->generated_at->diffForHumans() }}
                                @else
                                    Updated {{ $latestReport->updated_at->diffForHumans() }}
                                @endif
                            </span>
                            <a href="{{ route('reports.show', $latestReport) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                                View Report
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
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
                    </div>
                </div>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-5">

                {{-- Crawl Health --}}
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

                {{-- Speed Results --}}
                @if($speedResults->count() > 0)
                <div class="card p-5">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <h3 class="text-sm font-semibold text-gray-700">Performance</h3>
                    </div>

                    <div class="flex items-center justify-center mb-3">
                        @php $avgPerf = $avgPerformance ? round($avgPerformance) : null; @endphp
                        <div class="text-center">
                            <p class="text-3xl font-bold tabular-nums {{ $avgPerf && $avgPerf >= 90 ? 'text-emerald-600' : ($avgPerf && $avgPerf >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $avgPerf ?? '—' }}</p>
                            <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider mt-1">Avg Score</p>
                        </div>
                    </div>

                    <div class="space-y-1.5 mt-3">
                        @foreach($speedResults->take(5) as $speed)
                        <div class="flex items-center justify-between py-1.5 px-2 rounded-md hover:bg-gray-50">
                            <span class="text-[11px] text-gray-500 truncate max-w-[140px]">{{ $speed->tested_at?->format('M d, H:i') }}</span>
                            @php $sc = round($speed->performance_score); @endphp
                            <span class="text-xs font-bold tabular-nums {{ $sc >= 90 ? 'text-emerald-600' : ($sc >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $sc }}</span>
                        </div>
                        @endforeach
                    </div>

                    <a href="{{ route('site-speed.index', $project) }}" class="btn btn-secondary w-full justify-center btn-sm mt-3">
                        All Speed Tests
                    </a>
                </div>
                @endif

                {{-- Quick Modules --}}
                <div class="card p-5">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Modules</h3>
                    <div class="space-y-2">
                        <a href="{{ route('keywords.index', $project) }}" class="prj-module-link">
                            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50 flex-shrink-0">
                                <svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700">Keywords</span>
                                <p class="text-[10px] text-gray-400">{{ number_format($totalKeywords) }} tracked</p>
                            </div>
                            <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('backlinks.index', $project) }}" class="prj-module-link">
                            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-amber-50 flex-shrink-0">
                                <svg class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700">Backlinks</span>
                                <p class="text-[10px] text-gray-400">{{ number_format($activeBacklinks) }} active</p>
                            </div>
                            <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('projects.audits.index', $project) }}" class="prj-module-link">
                            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 flex-shrink-0">
                                <svg class="h-4 w-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700">Site Audit</span>
                                <p class="text-[10px] text-gray-400">{{ $latestCrawl ? number_format($latestCrawl->pages_crawled ?? 0) . ' pages' : 'Not crawled' }}</p>
                            </div>
                            <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('rankings.index', $project) }}" class="prj-module-link">
                            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-cyan-50 flex-shrink-0">
                                <svg class="h-4 w-4 text-cyan-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700">Rank Tracking</span>
                                <p class="text-[10px] text-gray-400">{{ $rankCount }} keywords</p>
                            </div>
                            <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('site-speed.index', $project) }}" class="prj-module-link">
                            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 flex-shrink-0">
                                <svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700">Site Speed</span>
                                <p class="text-[10px] text-gray-400">{{ $speedResults->count() }} tests</p>
                            </div>
                            <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('reports.create') }}" class="prj-module-link">
                            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-50 flex-shrink-0">
                                <svg class="h-4 w-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700">New Report</span>
                                <p class="text-[10px] text-gray-400">Generate SEO report</p>
                            </div>
                            <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
