@extends('layouts.app')

@section('title', 'Keyword Comparison — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Overview
    </a>
    <h1 class="page-title mt-3">Keyword Comparison</h1>
    <p class="page-subtitle">{{ $project->my_domain }} — side-by-side keyword analysis</p>
</div>

<div x-data="keywordFilters()">
    {{-- Competitor Selector + Filters --}}
    <div class="card p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="form-label">Competitor</label>
                <select name="competitor_id" onchange="this.form.submit()" class="form-select">
                    @foreach($competitors as $comp)
                    <option value="{{ $comp->id }}" {{ $selected?->id === $comp->id ? 'selected' : '' }}>{{ $comp->getDisplayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Intent</label>
                <select name="intent" onchange="this.form.submit()" class="form-select">
                    <option value="">All</option>
                    <option value="informational" {{ ($filters['intent'] ?? '') === 'informational' ? 'selected' : '' }}>Informational</option>
                    <option value="commercial" {{ ($filters['intent'] ?? '') === 'commercial' ? 'selected' : '' }}>Commercial</option>
                    <option value="transactional" {{ ($filters['intent'] ?? '') === 'transactional' ? 'selected' : '' }}>Transactional</option>
                    <option value="navigational" {{ ($filters['intent'] ?? '') === 'navigational' ? 'selected' : '' }}>Navigational</option>
                </select>
            </div>
            <div>
                <label class="form-label">Min Volume</label>
                <input type="number" name="min_volume" value="{{ $filters['min_volume'] ?? '' }}" placeholder="0"
                    class="form-input w-24">
            </div>
            <div>
                <label class="form-label">Max Difficulty</label>
                <input type="number" name="max_difficulty" value="{{ $filters['max_difficulty'] ?? '' }}" placeholder="100"
                    class="form-input w-24">
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('competitors.export.keywords', $project) }}" class="btn btn-secondary">Export CSV</a>
        </form>
    </div>

    {{-- Legend --}}
    <div class="flex items-center gap-4 mb-4 text-xs">
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-red-100 border border-red-200"></span> They rank, we don't</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-100 border border-amber-200"></span> Both rank, they lead</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-200"></span> We rank higher</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-gray-100 border border-gray-200"></span> We rank, they don't</span>
    </div>

    {{-- Keywords Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/60">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keyword</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Their Pos</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Our Pos</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Volume</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Difficulty</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Intent</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">CPC</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($keywords as $kw)
                    @php
                        $ourPos = $ourPositions[$kw->keyword] ?? null;
                        $rowClass = match(true) {
                            $ourPos === null => 'bg-red-50/40',
                            $ourPos > $kw->position => 'bg-amber-50/40',
                            $ourPos < $kw->position => 'bg-emerald-50/40',
                            default => '',
                        };
                        $intent = $kw->getIntentBadge();
                    @endphp
                    <tr class="table-row {{ $rowClass }}">
                        <td class="px-4 py-3">
                            <span class="text-sm font-medium text-gray-900">{{ $kw->keyword }}</span>
                            @if($kw->url)
                                <p class="text-[10px] text-gray-400 truncate max-w-[250px]">{{ $kw->url }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center text-sm font-bold {{ $kw->getPositionColor() }} tabular-nums">{{ $kw->position ?? '—' }}</td>
                        <td class="px-4 py-3 text-center text-sm font-bold tabular-nums {{ $ourPos ? ($ourPos <= 3 ? 'text-emerald-600' : ($ourPos <= 10 ? 'text-blue-600' : ($ourPos <= 20 ? 'text-amber-600' : 'text-red-500'))) : 'text-gray-300' }}">{{ $ourPos ? round($ourPos) : '—' }}</td>
                        <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $kw->search_volume ? number_format($kw->search_volume) : '—' }}</td>
                        <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $kw->keyword_difficulty ?? '—' }}</td>
                        <td class="px-4 py-3 text-center"><span class="badge {{ $intent[0] }}">{{ $intent[1] }}</span></td>
                        <td class="px-4 py-3 text-center text-sm text-gray-500 tabular-nums">{{ $kw->cpc ? '$' . number_format($kw->cpc, 2) : '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-sm text-gray-400">No keywords found. Run an analysis to populate competitor keywords.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(method_exists($keywords, 'links'))
    <div class="mt-4">{{ $keywords->withQueryString()->links() }}</div>
    @endif
</div>

@push('scripts')
<script>
function keywordFilters() { return {} }
</script>
@endpush
@endsection
