<x-app-layout>
    <x-slot:title>Keywords - {{ $project->name }}</x-slot:title>

    <div x-data="{ selectedIds: [], selectAll: false }">
        {{-- Header --}}
        <div class="page-header mb-6">
            <div>
                <h1 class="page-title">Keywords</h1>
                <p class="page-subtitle">{{ $project->domain }} — keyword performance data</p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('keywords.opportunities', $project) }}" class="btn btn-secondary">
                    <svg class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Opportunities
                </a>
                <form method="POST" action="{{ route('keywords.sync', $project) }}" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Sync GSC Data
                    </button>
                </form>
            </div>
        </div>

        {{-- Stats cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="stat-card">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-indigo-50">
                        <svg class="h-[18px] w-[18px] text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Total Keywords</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format($stats['total_keywords']) }}</p>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-emerald-50">
                        <svg class="h-[18px] w-[18px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Total Clicks</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format($stats['total_clicks']) }}</p>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50">
                        <svg class="h-[18px] w-[18px] text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Total Impressions</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format($stats['total_impressions']) }}</p>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-amber-50">
                        <svg class="h-[18px] w-[18px] text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Avg Position</p>
                        <p class="text-lg font-bold text-gray-900">{{ $stats['avg_position'] ?? '-' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Position distribution --}}
        @php
            $dist = $stats['position_distribution'];
            $total = array_sum($dist) ?: 1;
        @endphp
        <div class="card p-5 mb-6">
            <p class="text-sm font-semibold text-gray-700 mb-3">Position Distribution</p>
            <div class="flex rounded-full overflow-hidden h-3">
                <div class="bg-emerald-500 transition-all" style="width: {{ ($dist['top_3'] / $total) * 100 }}%" title="Top 3: {{ $dist['top_3'] }}"></div>
                <div class="bg-blue-500 transition-all" style="width: {{ ($dist['positions_4_10'] / $total) * 100 }}%" title="4-10: {{ $dist['positions_4_10'] }}"></div>
                <div class="bg-amber-400 transition-all" style="width: {{ ($dist['positions_11_20'] / $total) * 100 }}%" title="11-20: {{ $dist['positions_11_20'] }}"></div>
                <div class="bg-orange-500 transition-all" style="width: {{ ($dist['positions_21_50'] / $total) * 100 }}%" title="21-50: {{ $dist['positions_21_50'] }}"></div>
                <div class="bg-rose-400 transition-all" style="width: {{ ($dist['positions_51_plus'] / $total) * 100 }}%" title="51+: {{ $dist['positions_51_plus'] }}"></div>
            </div>
            <div class="flex flex-wrap gap-x-5 gap-y-1 mt-3 text-xs text-gray-500">
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Top 3 <span class="font-semibold text-gray-700">{{ $dist['top_3'] }}</span></span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-500"></span> 4-10 <span class="font-semibold text-gray-700">{{ $dist['positions_4_10'] }}</span></span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400"></span> 11-20 <span class="font-semibold text-gray-700">{{ $dist['positions_11_20'] }}</span></span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-orange-500"></span> 21-50 <span class="font-semibold text-gray-700">{{ $dist['positions_21_50'] }}</span></span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-400"></span> 51+ <span class="font-semibold text-gray-700">{{ $dist['positions_51_plus'] }}</span></span>
            </div>
        </div>

        {{-- Filters --}}
        <div class="card p-4 mb-5">
            <form method="GET" action="{{ route('keywords.index', $project) }}" class="flex flex-wrap gap-3 items-end">
                <div>
                    <label class="form-label">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search keywords..." class="form-input w-48">
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="discovered" {{ request('status') == 'discovered' ? 'selected' : '' }}>Discovered</option>
                        <option value="selected" {{ request('status') == 'selected' ? 'selected' : '' }}>Selected</option>
                        <option value="targeted" {{ request('status') == 'targeted' ? 'selected' : '' }}>Targeted</option>
                        <option value="ignored" {{ request('status') == 'ignored' ? 'selected' : '' }}>Ignored</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Position Range</label>
                    <div class="flex gap-1 items-center">
                        <input type="number" name="position_min" value="{{ request('position_min') }}" placeholder="Min" class="form-input w-16 px-2">
                        <span class="text-gray-300">-</span>
                        <input type="number" name="position_max" value="{{ request('position_max') }}" placeholder="Max" class="form-input w-16 px-2">
                    </div>
                </div>
                <div>
                    <label class="form-label">Min Impressions</label>
                    <input type="number" name="min_impressions" value="{{ request('min_impressions') }}" placeholder="0" class="form-input w-24">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('keywords.index', $project) }}" class="btn btn-ghost btn-sm">Reset</a>
            </form>
        </div>

        {{-- Bulk actions --}}
        <div x-show="selectedIds.length > 0" x-transition class="bg-indigo-50/80 rounded-xl border border-indigo-200/60 p-3 mb-4 flex items-center justify-between">
            <span class="text-sm font-medium text-indigo-700" x-text="selectedIds.length + ' keywords selected'"></span>
            <div class="flex gap-3 items-center">
                {{-- Add to Rank Tracking --}}
                <form method="POST" action="{{ route('rankings.addKeywords', $project) }}" x-ref="rankForm">
                    @csrf
                    <input type="hidden" name="redirect_back" value="{{ request()->fullUrl() }}">
                    <input type="hidden" name="keywords" x-bind:value="selectedIds.map(id => {
                        const row = document.querySelector(`input[value='${id}'][type='checkbox']`);
                        return row ? row.closest('tr').querySelector('td:nth-child(2) .text-sm')?.textContent?.trim() : '';
                    }).filter(k => k).join(',')">
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-emerald-500 transition-colors">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        Add to Rank Tracking
                    </button>
                </form>
                {{-- Status update --}}
                <form method="POST" action="{{ route('keywords.bulkUpdateStatus', $project) }}" class="flex gap-2">
                    @csrf
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="keyword_ids[]" :value="id">
                    </template>
                    <select name="status" class="rounded-lg border-indigo-200 text-sm px-3 py-1.5 bg-white">
                        <option value="selected">Mark Selected</option>
                        <option value="targeted">Mark Targeted</option>
                        <option value="ignored">Mark Ignored</option>
                        <option value="discovered">Reset to Discovered</option>
                    </select>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-indigo-500 transition-colors">
                        Apply
                    </button>
                </form>
            </div>
        </div>

        {{-- Keywords table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-200/60">
                            <th class="px-4 py-3 w-8">
                                <input type="checkbox" x-model="selectAll"
                                       @change="selectedIds = selectAll ? {{ $keywords->pluck('id') }} : []"
                                       class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            </th>
                            @php
                                $sortLink = fn($col, $label) => route('keywords.index', array_merge(
                                    request()->query(), ['sort' => $col, 'dir' => request('sort') == $col && request('dir') != 'asc' ? 'asc' : 'desc', 'project' => $project->id]
                                ));
                            @endphp
                            <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                <a href="{{ $sortLink('keyword', 'Keyword') }}" class="hover:text-gray-700">Keyword</a>
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                <a href="{{ $sortLink('avg_position', 'Position') }}" class="hover:text-gray-700">Position</a>
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                <a href="{{ $sortLink('total_clicks', 'Clicks') }}" class="hover:text-gray-700">Clicks</a>
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                <a href="{{ $sortLink('total_impressions', 'Impressions') }}" class="hover:text-gray-700">Impr.</a>
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                <a href="{{ $sortLink('avg_ctr', 'CTR') }}" class="hover:text-gray-700">CTR</a>
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                <a href="{{ $sortLink('priority_score', 'Score') }}" class="hover:text-gray-700">Score</a>
                            </th>
                            <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($keywords as $kw)
                            <tr class="table-row">
                                <td class="px-4 py-3">
                                    <input type="checkbox" value="{{ $kw->id }}" x-model="selectedIds"
                                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-sm font-medium text-gray-900">{{ $kw->keyword }}</p>
                                    @if($kw->page_url)
                                        <p class="text-[11px] text-gray-400 truncate max-w-xs mt-0.5">{{ $kw->page_url }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @php
                                        $posColor = match(true) {
                                            $kw->avg_position <= 3 => 'text-emerald-600 bg-emerald-50',
                                            $kw->avg_position <= 10 => 'text-blue-600 bg-blue-50',
                                            $kw->avg_position <= 20 => 'text-amber-600 bg-amber-50',
                                            default => 'text-gray-500 bg-gray-50',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-xs font-bold {{ $posColor }}">{{ $kw->avg_position }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm text-gray-700 tabular-nums">{{ number_format($kw->total_clicks) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-700 tabular-nums">{{ number_format($kw->total_impressions) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-700 tabular-nums">{{ number_format($kw->avg_ctr * 100, 1) }}%</td>
                                <td class="px-4 py-3 text-right">
                                    @php
                                        $scoreColor = match(true) {
                                            $kw->priority_score >= 70 => 'bg-emerald-100 text-emerald-700',
                                            $kw->priority_score >= 40 => 'bg-blue-100 text-blue-700',
                                            default => 'bg-gray-100 text-gray-600',
                                        };
                                    @endphp
                                    <span class="badge {{ $scoreColor }}">
                                        {{ $kw->priority_score ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <form method="POST" action="{{ route('keywords.updateStatus', $kw) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()"
                                                class="rounded-md text-xs border border-gray-200 py-1 px-2 bg-gray-50 focus:ring-indigo-500 focus:border-indigo-500
                                                {{ $kw->status === 'selected' ? '!bg-blue-50 !text-blue-700 !border-blue-200' : '' }}
                                                {{ $kw->status === 'targeted' ? '!bg-emerald-50 !text-emerald-700 !border-emerald-200' : '' }}
                                                {{ $kw->status === 'ignored' ? '!bg-gray-100 !text-gray-400 !border-gray-200' : '' }}">
                                            <option value="discovered" {{ $kw->status === 'discovered' ? 'selected' : '' }}>Discovered</option>
                                            <option value="selected" {{ $kw->status === 'selected' ? 'selected' : '' }}>Selected</option>
                                            <option value="targeted" {{ $kw->status === 'targeted' ? 'selected' : '' }}>Targeted</option>
                                            <option value="ignored" {{ $kw->status === 'ignored' ? 'selected' : '' }}>Ignored</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-16 text-center">
                                    <div class="flex items-center justify-center w-12 h-12 mx-auto rounded-xl bg-gray-100 mb-3">
                                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                    <p class="text-sm font-medium text-gray-600">No keywords found</p>
                                    <p class="text-xs text-gray-400 mt-1">Click "Sync GSC Data" to pull keyword data from Google Search Console.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($keywords->hasPages())
                <div class="px-4 py-3 border-t border-gray-100">
                    {{ $keywords->links() }}
                </div>
            @endif
        </div>

        @if($lastSync)
            <p class="mt-4 text-xs text-gray-400">
                Last synced: {{ $lastSync->completed_at->diffForHumans() }}
                ({{ number_format($lastSync->rows_fetched) }} rows from {{ $lastSync->date_from->format('M j') }} - {{ $lastSync->date_to->format('M j, Y') }})
            </p>
        @endif
    </div>
</x-app-layout>
