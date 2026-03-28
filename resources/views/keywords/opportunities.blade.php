<x-app-layout>
    <x-slot:title>Opportunities - {{ $project->name }}</x-slot:title>

    <div>
        <div class="page-header mb-6">
            <div>
                <h1 class="page-title">Keyword Opportunities</h1>
                <p class="page-subtitle">{{ $project->name }} — quick wins and trending keywords</p>
            </div>
            <a href="{{ route('keywords.index', $project) }}" class="btn btn-secondary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Back to Keywords
            </a>
        </div>

        {{-- Quick Wins --}}
        <div class="mb-10">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-amber-50">
                    <svg class="h-[18px] w-[18px] text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Quick Wins</h2>
                    <p class="text-xs text-gray-500">Position 4-20 with 100+ impressions — low-hanging fruit for optimization</p>
                </div>
            </div>

            @if($opportunities->isEmpty())
                <div class="card p-10 text-center">
                    <div class="flex items-center justify-center w-12 h-12 mx-auto rounded-xl bg-amber-50 mb-3">
                        <svg class="h-6 w-6 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-600">No quick wins found yet</p>
                    <p class="text-xs text-gray-400 mt-1">Sync more GSC data to discover opportunities.</p>
                </div>
            @else
                <div class="grid gap-3">
                    @foreach($opportunities as $kw)
                        <div class="card p-4 flex items-center justify-between hover:shadow-md transition-all duration-200 group">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-900 text-sm group-hover:text-indigo-600 transition-colors">{{ $kw->keyword }}</p>
                                @if($kw->page_url)
                                    <p class="text-[11px] text-gray-400 truncate mt-0.5">{{ $kw->page_url }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-5 ml-4">
                                <div class="text-center px-2">
                                    <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider">Pos</p>
                                    @php
                                        $posStyle = match(true) {
                                            $kw->avg_position <= 10 => 'text-blue-600 bg-blue-50',
                                            $kw->avg_position <= 20 => 'text-amber-600 bg-amber-50',
                                            default => 'text-gray-600 bg-gray-50',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-xs font-bold {{ $posStyle }} mt-0.5">{{ $kw->avg_position }}</span>
                                </div>
                                <div class="text-center px-2">
                                    <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider">Impr</p>
                                    <p class="font-semibold text-gray-700 text-sm mt-0.5">{{ number_format($kw->total_impressions) }}</p>
                                </div>
                                <div class="text-center px-2">
                                    <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider">CTR</p>
                                    <p class="font-semibold text-gray-700 text-sm mt-0.5">{{ number_format($kw->avg_ctr * 100, 1) }}%</p>
                                </div>
                                <div class="text-center px-2">
                                    <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider">Score</p>
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700 mt-0.5">
                                        {{ $kw->priority_score }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Trending Keywords --}}
        <div>
            <div class="flex items-center gap-2.5 mb-4">
                <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50">
                    <svg class="h-[18px] w-[18px] text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Trending Up</h2>
                    <p class="text-xs text-gray-500">Impression growth > 20% in last 28 days</p>
                </div>
            </div>

            @if($trending->isEmpty())
                <div class="card p-10 text-center">
                    <div class="flex items-center justify-center w-12 h-12 mx-auto rounded-xl bg-emerald-50 mb-3">
                        <svg class="h-6 w-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-600">Not enough data yet</p>
                    <p class="text-xs text-gray-400 mt-1">Check back after a few weeks of syncing to detect trends.</p>
                </div>
            @else
                <div class="card overflow-hidden">
                    <table class="min-w-full">
                        <thead>
                            <tr class="bg-gray-50/80 border-b border-gray-200/60">
                                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keyword</th>
                                <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Position</th>
                                <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Recent Impr.</th>
                                <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Previous Impr.</th>
                                <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Growth</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($trending as $t)
                                <tr class="table-row">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $t->keyword }}</td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-700 tabular-nums">{{ number_format($t->avg_position, 1) }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-medium text-gray-700 tabular-nums">{{ number_format($t->recent_impressions) }}</td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-400 tabular-nums">{{ number_format($t->older_impressions) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="inline-flex items-center gap-0.5 text-sm font-semibold text-emerald-600">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                                            {{ number_format($t->growth_pct, 0) }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
