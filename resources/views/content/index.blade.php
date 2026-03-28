@extends('layouts.app')

@section('title', 'Content Optimization')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Content Optimization</h1>
        <p class="page-subtitle">Analyze and optimize your content for SEO, readability, and AI visibility</p>
    </div>
    <a href="{{ route('content.create') }}" class="btn btn-primary">+ New Project</a>
</div>

@if($projects->isEmpty())
<div class="empty-state">
    <div class="empty-state-icon">
        <svg class="h-7 w-7 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
    </div>
    <h2 class="empty-state-title">No content projects yet</h2>
    <p class="empty-state-text">Create your first project to start analyzing and optimizing your content.</p>
    <a href="{{ route('content.create') }}" class="btn btn-primary">Create Project</a>
</div>
@else
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($projects as $project)
    <div class="card p-5 hover:shadow-md transition-shadow relative">
        <a href="{{ route('content.show', $project) }}" class="block">
            <h3 class="text-sm font-semibold text-gray-900 mb-1 pr-6">{{ $project->name }}</h3>
            <p class="text-xs text-gray-500 mb-3">{{ $project->domain }}</p>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $project->pages_count }}</p>
                    <p class="text-[10px] text-gray-500 uppercase tracking-wider">Pages</p>
                </div>
                <div>
                    <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $project->briefs_count }}</p>
                    <p class="text-[10px] text-gray-500 uppercase tracking-wider">Briefs</p>
                </div>
                <div>
                    <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $project->gaps_count }}</p>
                    <p class="text-[10px] text-gray-500 uppercase tracking-wider">Gaps</p>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between">
                <span class="badge bg-{{ $project->brand_voice === 'professional' ? 'blue' : ($project->brand_voice === 'casual' ? 'amber' : ($project->brand_voice === 'technical' ? 'violet' : 'emerald')) }}-100 text-{{ $project->brand_voice === 'professional' ? 'blue' : ($project->brand_voice === 'casual' ? 'amber' : ($project->brand_voice === 'technical' ? 'violet' : 'emerald')) }}-700">{{ ucfirst($project->brand_voice) }}</span>
                <span class="text-[11px] text-gray-400">{{ $project->created_at->diffForHumans() }}</span>
            </div>
        </a>
        <form method="POST" action="{{ route('content.destroy', $project) }}" class="absolute top-3 right-3" onsubmit="return confirm('Delete project &quot;{{ $project->name }}&quot; and all its pages, briefs, and gaps?')">
            @csrf @method('DELETE')
            <button type="submit" class="p-1.5 rounded-lg text-gray-300 hover:text-red-500 hover:bg-red-50 transition-colors" title="Delete project">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </form>
    </div>
    @endforeach
</div>
@endif
@endsection
