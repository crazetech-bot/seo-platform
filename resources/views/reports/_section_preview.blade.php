@php
    // Shared stat card renderer
    $statCard = function($label, $value, $color = null) {
        $colorClass = $color ? "text-{$color}-700" : 'text-gray-900';
        return '<div class="rpt-preview-stat"><p>' . e($label) . '</p><p class="' . $colorClass . '">' . $value . '</p></div>';
    };
@endphp

@switch($type)
    @case('overview')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="rpt-preview-stat">
                <p>Project</p>
                <p class="!text-sm">{{ $data['project_name'] ?? '—' }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Keywords</p>
                <p>{{ number_format($data['total_keywords'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Backlinks</p>
                <p>{{ number_format($data['total_backlinks'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Pages Crawled</p>
                <p>{{ number_format($data['latest_crawl_pages'] ?? 0) }}</p>
            </div>
        </div>
        @if(!empty($data['date_range']))
        <div class="mt-3 flex items-center gap-2 text-xs text-gray-400">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            {{ $data['date_range'] }}
        </div>
        @endif
        @break

    @case('keywords')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div class="rpt-preview-stat">
                <p>Total Keywords</p>
                <p>{{ number_format($data['total'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg Position</p>
                <p>{{ $data['avg_position'] ?? '—' }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Total Clicks</p>
                <p class="text-emerald-700">{{ number_format($data['total_clicks'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Total Impressions</p>
                <p class="text-blue-700">{{ number_format($data['total_impressions'] ?? 0) }}</p>
            </div>
        </div>
        @if(!empty($data['top_keywords']))
        <div class="overflow-x-auto rounded-lg border border-gray-100">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80">
                        <th class="th text-left">Keyword</th>
                        <th class="th text-right">Volume</th>
                        <th class="th text-right">Position</th>
                        <th class="th text-right">Clicks</th>
                        <th class="th text-right">Impressions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach(array_slice($data['top_keywords'], 0, 15) as $kw)
                    <tr class="table-row">
                        <td class="td">
                            <span class="font-medium text-gray-800">{{ $kw['keyword'] }}</span>
                        </td>
                        <td class="td text-right text-gray-500 tabular-nums">{{ number_format($kw['search_volume'] ?? 0) }}</td>
                        <td class="td text-right tabular-nums">
                            @php $pos = $kw['avg_position'] ?? 0; @endphp
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-semibold {{ $pos <= 3 ? 'bg-emerald-50 text-emerald-700' : ($pos <= 10 ? 'bg-blue-50 text-blue-700' : ($pos <= 20 ? 'bg-amber-50 text-amber-700' : 'bg-gray-50 text-gray-600')) }}">
                                {{ $pos ? number_format($pos, 1) : '—' }}
                            </span>
                        </td>
                        <td class="td text-right text-gray-600 tabular-nums">{{ number_format($kw['total_clicks'] ?? 0) }}</td>
                        <td class="td text-right text-gray-500 tabular-nums">{{ number_format($kw['total_impressions'] ?? 0) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
        @break

    @case('rankings')
        @if(!empty($data['distribution']))
        @php
            $distColors = ['top3' => '#10b981', 'top10' => '#3b82f6', 'top20' => '#f59e0b', 'top50' => '#f97316', 'below50' => '#ef4444'];
            $distLabels = ['top3' => 'Top 3', 'top10' => '4-10', 'top20' => '11-20', 'top50' => '21-50', 'below50' => '50+'];
            $total = array_sum($data['distribution']);
        @endphp
        <div class="grid grid-cols-5 gap-3 mb-4">
            @foreach($data['distribution'] as $label => $count)
            <div class="text-center">
                <div class="relative mx-auto w-14 h-14 rounded-xl flex items-center justify-center mb-2" style="background: {{ $distColors[$label] ?? '#6b7280' }}10">
                    <span class="text-lg font-bold tabular-nums" style="color: {{ $distColors[$label] ?? '#6b7280' }}">{{ number_format($count) }}</span>
                </div>
                <p class="text-[11px] font-medium text-gray-500">{{ $distLabels[$label] ?? ucfirst($label) }}</p>
            </div>
            @endforeach
        </div>
        @if($total > 0)
        <div class="flex rounded-full overflow-hidden h-2.5 bg-gray-100">
            @foreach($data['distribution'] as $label => $count)
                @if($count > 0)
                <div style="width: {{ ($count / $total) * 100 }}%; background: {{ $distColors[$label] ?? '#6b7280' }}" class="transition-all duration-500"></div>
                @endif
            @endforeach
        </div>
        @endif
        <p class="text-xs text-gray-400 mt-3">Total tracked keywords: {{ number_format($data['total_tracked'] ?? 0) }}</p>
        @endif
        @break

    @case('backlinks')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div class="rpt-preview-stat">
                <p>Total</p>
                <p>{{ number_format($data['total'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Active</p>
                <p class="text-emerald-700">{{ number_format($data['active'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Lost</p>
                <p class="text-rose-700">{{ number_format($data['lost'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg DA</p>
                <p>{{ $data['avg_da'] ?? '—' }}</p>
            </div>
        </div>
        @if(!empty($data['top_anchors']))
        <div class="rounded-lg border border-gray-100 overflow-hidden">
            <div class="px-4 py-2.5 bg-gray-50/80 border-b border-gray-100">
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Top Anchor Texts</p>
            </div>
            <div class="divide-y divide-gray-50">
                @php $maxAnchor = max(array_values($data['top_anchors']) ?: [1]); @endphp
                @foreach($data['top_anchors'] as $anchor => $count)
                <div class="px-4 py-2.5 flex items-center gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm text-gray-700 truncate">{{ $anchor ?: '(empty)' }}</span>
                            <span class="text-xs text-gray-500 tabular-nums ml-2 flex-shrink-0">{{ $count }}</span>
                        </div>
                        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-400 rounded-full" style="width: {{ ($count / $maxAnchor) * 100 }}%"></div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
        @break

    @case('audit')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div class="rpt-preview-stat">
                <p>Total Pages</p>
                <p>{{ number_format($data['total_pages'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg Word Count</p>
                <p>{{ number_format($data['avg_word_count'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Missing Titles</p>
                <p class="{{ ($data['missing_titles'] ?? 0) > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $data['missing_titles'] ?? 0 }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Missing Descriptions</p>
                <p class="{{ ($data['missing_descriptions'] ?? 0) > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $data['missing_descriptions'] ?? 0 }}</p>
            </div>
        </div>
        @if(!empty($data['status_distribution']))
        @php
            $statusColors = ['2xx' => '#10b981', '3xx' => '#3b82f6', '4xx' => '#f59e0b', '5xx' => '#ef4444'];
            $statusTotal = array_sum($data['status_distribution']);
        @endphp
        <div class="rounded-lg border border-gray-100 overflow-hidden">
            <div class="px-4 py-2.5 bg-gray-50/80 border-b border-gray-100">
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">HTTP Status Distribution</p>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-4 gap-3 mb-3">
                    @foreach($data['status_distribution'] as $code => $count)
                    <div class="text-center">
                        <p class="text-lg font-bold tabular-nums" style="color: {{ $statusColors[$code] ?? '#6b7280' }}">{{ number_format($count) }}</p>
                        <p class="text-[11px] font-medium text-gray-400">{{ $code }}</p>
                    </div>
                    @endforeach
                </div>
                @if($statusTotal > 0)
                <div class="flex rounded-full overflow-hidden h-2 bg-gray-100">
                    @foreach($data['status_distribution'] as $code => $count)
                        @if($count > 0)
                        <div style="width: {{ ($count / $statusTotal) * 100 }}%; background: {{ $statusColors[$code] ?? '#6b7280' }}"></div>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Last crawl: {{ $data['crawl_date'] ?? '—' }}</p>
        @endif
        @break

    @case('speed')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div class="rpt-preview-stat">
                <p>Avg Performance</p>
                @php $perf = $data['avg_performance'] ?? 0; @endphp
                <p class="{{ $perf >= 90 ? 'text-emerald-700' : ($perf >= 50 ? 'text-amber-700' : 'text-rose-700') }}">{{ $perf ?: '—' }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg LCP</p>
                <p>{{ $data['avg_lcp'] ?? '—' }} <span class="text-xs font-normal text-gray-400">ms</span></p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg CLS</p>
                <p>{{ $data['avg_cls'] ?? '—' }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Pages Tested</p>
                <p>{{ $data['pages_tested'] ?? 0 }}</p>
            </div>
        </div>
        @if(!empty($data['top_pages']))
        <div class="overflow-x-auto rounded-lg border border-gray-100">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80">
                        <th class="th text-left">URL</th>
                        <th class="th text-right">Score</th>
                        <th class="th text-right">LCP</th>
                        <th class="th text-right">CLS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach(array_slice($data['top_pages'], 0, 10) as $page)
                    <tr class="table-row">
                        <td class="td text-gray-700 truncate max-w-[300px] text-xs font-mono">{{ $page['url'] }}</td>
                        <td class="td text-right tabular-nums">
                            @php $score = $page['score'] ?? 0; @endphp
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-xs font-bold {{ $score >= 90 ? 'bg-emerald-50 text-emerald-700' : ($score >= 50 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">{{ $score ?: '—' }}</span>
                        </td>
                        <td class="td text-right text-gray-600 tabular-nums">{{ $page['lcp'] ?? '—' }}</td>
                        <td class="td text-right text-gray-600 tabular-nums">{{ $page['cls'] ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
        @break

    @case('schema')
        <div class="grid grid-cols-3 gap-3">
            <div class="rpt-preview-stat">
                <p>Projects</p>
                <p>{{ $data['total_projects'] ?? 0 }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Pages Scanned</p>
                <p>{{ number_format($data['total_pages'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Schemas Found</p>
                <p class="text-emerald-700">{{ number_format($data['schemas_found'] ?? 0) }}</p>
            </div>
        </div>
        @break

    @case('sitemaps')
        <div class="grid grid-cols-3 gap-3">
            <div class="rpt-preview-stat">
                <p>Projects</p>
                <p>{{ $data['total_projects'] ?? 0 }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg Health</p>
                @php $health = $data['avg_health'] ?? 0; @endphp
                <p class="{{ $health >= 80 ? 'text-emerald-700' : ($health >= 50 ? 'text-amber-700' : 'text-rose-700') }}">{{ $health ?: '—' }}<span class="text-xs font-normal text-gray-400">%</span></p>
            </div>
            <div class="rpt-preview-stat">
                <p>Total URLs</p>
                <p>{{ number_format($data['total_urls'] ?? 0) }}</p>
            </div>
        </div>
        @break

    @case('gsc')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="rpt-preview-stat">
                <p>Total Queries</p>
                <p>{{ number_format($data['total_queries'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Total Clicks</p>
                <p class="text-emerald-700">{{ number_format($data['total_clicks'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Total Impressions</p>
                <p class="text-blue-700">{{ number_format($data['total_impressions'] ?? 0) }}</p>
            </div>
            <div class="rpt-preview-stat">
                <p>Avg Position</p>
                <p>{{ $data['avg_position'] ?? '—' }}</p>
            </div>
        </div>
        @break

    @default
        <div class="flex items-center gap-2 p-3 rounded-lg bg-gray-50">
            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-gray-500">No preview available for this section type.</p>
        </div>
@endswitch
