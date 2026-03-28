@extends('layouts.app')

@section('title', 'Competitive Research')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Competitive Research</h1>
        <p class="page-subtitle">Track and analyze your competitors</p>
    </div>
    <a href="{{ route('competitors.create') }}" class="btn btn-primary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Project
    </a>
</div>

@if($projects->isEmpty())
<div class="empty-state">
    <div class="empty-state-icon">
        <svg class="h-7 w-7 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
    </div>
    <h2 class="empty-state-title">No Competitor Projects Yet</h2>
    <p class="empty-state-text">Create a project to start tracking your competitors' SEO performance.</p>
    <a href="{{ route('competitors.create') }}" class="btn btn-primary">
        Create Your First Project
    </a>
</div>
@else
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($projects as $project)
    <a href="{{ route('competitors.show', $project) }}" class="card p-5 hover:border-indigo-300 hover:shadow-md transition-all group">
        <div class="flex items-start justify-between mb-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-100 group-hover:bg-indigo-200 transition-colors">
                <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
            </div>
            <span class="badge bg-indigo-100 text-indigo-700">{{ $project->competitors_count }} competitors</span>
        </div>
        <h3 class="text-sm font-semibold text-gray-900 mb-0.5">{{ $project->name }}</h3>
        <p class="text-xs text-gray-500">{{ $project->my_domain }}</p>
        <p class="text-[10px] text-gray-400 mt-2">Created {{ $project->created_at->diffForHumans() }}</p>
    </a>
    @endforeach
</div>
@endif
@endsection
