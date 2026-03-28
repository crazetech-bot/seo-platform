@extends('layouts.app')
@section('title', 'Cannibalization Detector')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Cannibalization Detector</h1>
            <p class="page-subtitle">Find keywords where multiple pages compete against each other</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('cannibalization.create') }}" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New Analysis
            </a>
        </div>
    </div>

    @if($projects->isEmpty())
        <div class="card empty-state">
            <div class="empty-state-icon">
                <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
            </div>
            <h3 class="empty-state-title">No cannibalization analyses yet</h3>
            <p class="empty-state-text">Detect keywords where your own pages compete for the same search queries.</p>
            <a href="{{ route('cannibalization.create') }}" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Run First Analysis
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($projects as $project)
                <a href="{{ route('cannibalization.show', $project) }}" class="card p-5 block hover:border-indigo-200">
                    <div class="flex items-start justify-between mb-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-gray-900 truncate">{{ $project->name }}</h3>
                            <p class="text-xs text-gray-500 truncate mt-0.5">{{ $project->domain }}</p>
                        </div>
                        @if($project->total_groups > 0)
                            <span class="flex-shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-full text-sm font-bold
                                {{ ($project->critical_count ?? 0) > 0 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $project->total_groups }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-4 text-xs text-gray-500 mb-3">
                        <span>{{ $project->total_groups }} groups</span>
                        <span>{{ $project->total_affected_urls }} URLs</span>
                        @if(($project->critical_count ?? 0) > 0)
                            <span class="text-red-600 font-medium">{{ $project->critical_count }} critical</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="badge {{ match($project->status) {
                            'completed' => 'badge-success',
                            'failed' => 'badge-danger',
                            'pending' => 'badge-neutral',
                            default => 'badge-info',
                        } }}">
                            {{ ucfirst($project->status) }}
                        </span>
                        <div class="flex items-center gap-2">
                            @if($project->last_analyzed_at)
                                <span class="text-xs text-gray-400">{{ $project->last_analyzed_at->diffForHumans() }}</span>
                            @endif
                            <form method="POST" action="{{ route('cannibalization.destroy', $project) }}" onsubmit="event.stopPropagation(); return confirm('Delete this project and all its data?');" onclick="event.preventDefault(); event.stopPropagation();">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1 text-gray-400 hover:text-red-600 transition-colors" title="Delete" onclick="event.stopPropagation(); this.closest('form').submit();">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
