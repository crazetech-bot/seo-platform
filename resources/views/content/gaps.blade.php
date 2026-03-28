@extends('layouts.app')

@section('title', 'Content Gaps — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('content.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Dashboard
    </a>
    <h1 class="page-title mt-3">Content Gaps Board</h1>
    <p class="page-subtitle">{{ $project->domain }} — topics and content your pages are missing</p>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $summary['total'] }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider">Total Gaps</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-red-600 tabular-nums">{{ $summary['high'] }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider">High Priority</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-amber-600 tabular-nums">{{ $summary['medium'] }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider">Medium Priority</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $summary['addressed'] }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider">Addressed</p>
    </div>
</div>

{{-- Filters --}}
<div class="flex flex-wrap gap-2 mb-6">
    <a href="{{ route('content.gaps', $project) }}" class="btn {{ !$currentPriority ? 'btn-primary' : 'btn-secondary' }} text-sm">All</a>
    <a href="{{ route('content.gaps', [$project, 'priority' => 'high']) }}" class="btn {{ $currentPriority === 'high' ? 'btn-primary' : 'btn-secondary' }} text-sm">High Priority</a>
    <a href="{{ route('content.gaps', [$project, 'priority' => 'medium']) }}" class="btn {{ $currentPriority === 'medium' ? 'btn-primary' : 'btn-secondary' }} text-sm">Medium</a>
    <a href="{{ route('content.gaps', [$project, 'priority' => 'low']) }}" class="btn {{ $currentPriority === 'low' ? 'btn-primary' : 'btn-secondary' }} text-sm">Low</a>
</div>

@if($gaps->isEmpty())
<div class="card p-8 text-center">
    <p class="text-sm text-gray-400">No content gaps found. Analyze more pages to discover gaps.</p>
</div>
@else
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($gaps as $gap)
    <div class="card p-4">
        <div class="flex items-start justify-between mb-2">
            <h3 class="text-sm font-semibold text-gray-900">{{ $gap->missing_topic }}</h3>
            <span class="badge {{ $gap->getPriorityBadge() }}">{{ $gap->getPriorityLabel() }}</span>
        </div>
        @if($gap->page)
        <p class="text-xs text-gray-500 mb-2 truncate">Page: {{ $gap->page->title ?? $gap->page->url }}</p>
        @endif
        @if($gap->competitor_url)
        <p class="text-xs text-gray-400 mb-2 truncate">Competitor: {{ $gap->competitor_url }}</p>
        @endif
        @if($gap->search_volume)
        <p class="text-xs text-gray-500">Volume: {{ number_format($gap->search_volume) }}</p>
        @endif
        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
            <div class="w-full bg-gray-100 rounded-full h-1.5">
                <div class="bg-{{ $gap->priority_score >= 70 ? 'red' : ($gap->priority_score >= 40 ? 'amber' : 'gray') }}-500 h-1.5 rounded-full" style="width: {{ min(100, $gap->priority_score) }}%"></div>
            </div>
            <span class="text-xs text-gray-400 ml-2 tabular-nums">{{ round($gap->priority_score) }}</span>
        </div>
        <a href="{{ route('content.briefs.create', [$project, 'keyword' => $gap->missing_topic]) }}" class="mt-2 text-xs text-indigo-600 hover:text-indigo-800 font-medium block">Create Brief →</a>
    </div>
    @endforeach
</div>
@endif
@endsection
