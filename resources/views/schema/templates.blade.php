@extends('layouts.app')

@section('title', 'Schema Templates — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('schema.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Project
    </a>
    <h1 class="page-title mt-3">Schema Templates</h1>
    <p class="page-subtitle">{{ $project->domain }} — pre-built and custom schema templates</p>
</div>

{{-- Built-in Templates --}}
<div class="mb-8">
    <h2 class="text-base font-semibold text-gray-900 mb-4">Built-in Templates</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($builtIn as $template)
        <div class="card p-5 hover:shadow-md transition-shadow">
            <h3 class="font-semibold text-gray-900 mb-1">{{ $template->name }}</h3>
            <p class="text-sm text-gray-500 mb-4">{{ $template->description }}</p>
            <a href="{{ route('schema.template.show', [$project, $template]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                Use Template &rarr;
            </a>
        </div>
        @endforeach
    </div>
</div>

{{-- My Templates --}}
<div>
    <h2 class="text-base font-semibold text-gray-900 mb-4">My Templates</h2>
    @if($custom->isNotEmpty())
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($custom as $template)
        <div class="card p-5 hover:shadow-md transition-shadow">
            <h3 class="font-semibold text-gray-900 mb-1">{{ $template->name }}</h3>
            <p class="text-sm text-gray-500 mb-4">{{ $template->description }}</p>
            <a href="{{ route('schema.template.show', [$project, $template]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                Use Template &rarr;
            </a>
        </div>
        @endforeach
    </div>
    @else
    <div class="empty-state">
        <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
        <h3 class="empty-state-title">No custom templates yet.</h3>
        <p class="empty-state-text">Custom templates you create will appear here.</p>
    </div>
    @endif
</div>
@endsection
