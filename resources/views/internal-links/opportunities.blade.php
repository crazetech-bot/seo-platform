@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">Linking Opportunities</h1>
            <p class="page-subtitle">{{ $opportunities->total() }} opportunities found by AI + rules</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search URL or anchor..."
                   class="form-input w-64">
            <select name="impact" class="form-select">
                <option value="">All Impact</option>
                <option value="high" {{ request('impact') === 'high' ? 'selected' : '' }}>High Impact</option>
                <option value="medium" {{ request('impact') === 'medium' ? 'selected' : '' }}>Medium Impact</option>
                <option value="low" {{ request('impact') === 'low' ? 'selected' : '' }}>Low Impact</option>
            </select>
            <select name="status" class="form-select">
                <option value="pending" {{ request('status', 'pending') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="accepted" {{ request('status') === 'accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="dismissed" {{ request('status') === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    {{-- Opportunities --}}
    <div class="space-y-3">
        @forelse($opportunities as $opp)
            <div class="card p-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        {{-- Source → Target --}}
                        <div class="flex items-center gap-2 mb-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-gray-400 mb-0.5">Add link from:</p>
                                <a href="{{ $opp->source_url }}" target="_blank" class="text-sm text-gray-700 hover:text-indigo-600 truncate block" title="{{ $opp->source_url }}">
                                    {{ parse_url($opp->source_url, PHP_URL_PATH) ?: '/' }}
                                </a>
                            </div>
                            <svg class="h-5 w-5 text-indigo-400 flex-shrink-0 mt-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-gray-400 mb-0.5">Link to:</p>
                                <a href="{{ $opp->target_url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block" title="{{ $opp->target_url }}">
                                    {{ parse_url($opp->target_url, PHP_URL_PATH) ?: '/' }}
                                </a>
                            </div>
                        </div>

                        {{-- Suggested anchor --}}
                        @if($opp->suggested_anchor)
                            <div class="flex items-center gap-2 mb-2" x-data>
                                <span class="text-xs text-gray-500">Anchor:</span>
                                <code class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-xs rounded font-mono">{{ $opp->suggested_anchor }}</code>
                                <button @click="navigator.clipboard.writeText('{{ addslashes($opp->suggested_anchor) }}')" class="text-gray-400 hover:text-indigo-600" title="Copy anchor text">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                            </div>
                        @endif

                        {{-- Reason --}}
                        @if($opp->reason)
                            <p class="text-xs text-gray-500">{{ $opp->reason }}</p>
                        @endif
                    </div>

                    <div class="flex flex-col items-end gap-2 flex-shrink-0">
                        {{-- Relevance + Impact badges --}}
                        <span class="badge {{ $opp->relevance_score >= 80 ? 'badge-success' : ($opp->relevance_score >= 50 ? 'badge-warning' : 'badge-neutral') }}">
                            {{ $opp->relevance_score }}% relevance
                        </span>
                        @php
                            $impactColors = ['high' => 'badge-danger', 'medium' => 'badge-warning', 'low' => 'badge-neutral'];
                        @endphp
                        <span class="badge {{ $impactColors[$opp->traffic_impact] ?? '' }}">{{ ucfirst($opp->traffic_impact) }} impact</span>

                        {{-- Actions --}}
                        @if($opp->status === 'pending')
                            <div class="flex gap-1.5 mt-1">
                                <form method="POST" action="{{ route('internal-links.updateOpportunity', [$project, $opp]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="accepted">
                                    <button type="submit" class="btn btn-xs badge-success">Accept</button>
                                </form>
                                <form method="POST" action="{{ route('internal-links.updateOpportunity', [$project, $opp]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="dismissed">
                                    <button type="submit" class="btn btn-xs btn-ghost">Dismiss</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-8 text-center">
                <p class="text-gray-400">No opportunities found. AI analysis may still be running in the background.</p>
            </div>
        @endforelse
    </div>

    @if($opportunities->hasPages())
        <div class="mt-4">{{ $opportunities->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
