@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">Local Keywords</h1>
        </div>
        <div class="flex gap-2">
            <form method="POST" action="{{ route('local-seo.keywords.refresh', $project) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">Refresh Rankings</button>
            </form>
            <a href="{{ route('local-seo.keywords.create', $project) }}" class="btn btn-primary">Add Keywords</a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Total Keywords</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-indigo-600">{{ $stats['in_pack'] }}</p>
            <p class="text-xs text-gray-500 mt-1">In Local Pack</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ $stats['page1'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Page 1 Organic</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $stats['avg_pack'] ?: '-' }}</p>
            <p class="text-xs text-gray-500 mt-1">Avg Pack Position</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-3 mb-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search keywords..."
                   class="form-input w-48">
            <select name="filter" class="form-select">
                <option value="">All</option>
                <option value="in_pack" {{ request('filter') === 'in_pack' ? 'selected' : '' }}>In Pack</option>
                <option value="not_in_pack" {{ request('filter') === 'not_in_pack' ? 'selected' : '' }}>Not in Pack</option>
                <option value="page1" {{ request('filter') === 'page1' ? 'selected' : '' }}>Page 1</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Keyword</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Modifier</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Pack Pos</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Organic</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Pack?</th>
                        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Top Competitor</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Volume</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Checked</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($keywords as $kw)
                        <tr class="table-row">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $kw->keyword }}</td>
                            <td class="text-center px-3 py-3">
                                @if($kw->location_modifier)
                                    <span class="badge badge-info">{{ $kw->location_modifier }}</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3">
                                @if($kw->local_pack_position)
                                    <span class="text-lg font-bold {{ $kw->local_pack_position <= 3 ? 'text-emerald-600' : 'text-gray-900' }}">{{ $kw->local_pack_position }}</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3">
                                @if($kw->organic_position)
                                    <span class="font-medium {{ $kw->organic_position <= 10 ? 'text-emerald-600' : ($kw->organic_position <= 20 ? 'text-amber-600' : 'text-gray-500') }}">{{ $kw->organic_position }}</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3">
                                @if($kw->local_pack_present)
                                    <span class="badge badge-success">Yes</span>
                                @else
                                    <span class="badge badge-neutral">No</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-600">{{ $kw->competitor_name ?? '-' }}</td>
                            <td class="text-center px-3 py-3 text-gray-500">{{ $kw->search_volume ? number_format($kw->search_volume) : '-' }}</td>
                            <td class="text-center px-3 py-3 text-xs text-gray-400">{{ $kw->checked_at?->diffForHumans() ?? 'Never' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-8 text-gray-400">No keywords tracked yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($keywords->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">{{ $keywords->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection