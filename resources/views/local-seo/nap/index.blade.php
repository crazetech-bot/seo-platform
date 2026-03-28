@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">NAP Consistency</h1>
        </div>
        <form method="POST" action="{{ route('local-seo.nap.scan', $project) }}">
            @csrf
            <button type="submit" class="btn btn-primary">Re-scan Directories</button>
        </form>
    </div>

    {{-- Score --}}
    <div class="card p-6 mb-6">
        <div class="flex items-center gap-4 mb-4">
            <div class="flex-1">
                <p class="text-sm text-gray-500 mb-1">Overall NAP Consistency Score</p>
                <div class="flex items-center gap-3">
                    <div class="flex-1 bg-gray-200 rounded-full h-4">
                        <div class="h-4 rounded-full {{ $napScore >= 80 ? 'bg-emerald-500' : ($napScore >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $napScore }}%"></div>
                    </div>
                    <span class="text-2xl font-bold {{ $napScore >= 80 ? 'text-emerald-600' : ($napScore >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $napScore }}%</span>
                </div>
            </div>
        </div>

        {{-- Field scores --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
            @foreach($fieldScores as $field => $score)
                <div class="text-center">
                    <p class="text-lg font-bold {{ $score >= 80 ? 'text-emerald-600' : ($score >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $score }}%</p>
                    <p class="text-xs text-gray-500">{{ ucfirst($field) }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Canonical NAP --}}
    <div class="card p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-900 mb-3">Canonical NAP (Source of Truth)</h3>
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            <div><dt class="text-gray-500">Name</dt><dd class="font-medium text-gray-900">{{ $project->business_name }}</dd></div>
            <div><dt class="text-gray-500">Address</dt><dd class="font-medium text-gray-900">{{ $project->full_address }}</dd></div>
            <div><dt class="text-gray-500">Phone</dt><dd class="font-medium text-gray-900">{{ $project->primary_phone ?? '-' }}</dd></div>
            <div><dt class="text-gray-500">Website</dt><dd class="font-medium text-indigo-600">{{ $project->website_url ?? '-' }}</dd></div>
        </dl>
    </div>

    {{-- Issue summary --}}
    <div class="grid grid-cols-2 gap-4 mb-4">
        <a href="{{ route('local-seo.nap.issues', $project) }}?severity=critical" class="stat-card text-center hover:border-red-200">
            <p class="text-2xl font-bold {{ $criticalIssues > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ $criticalIssues }}</p>
            <p class="text-xs text-gray-500 mt-1">Critical Issues</p>
        </a>
        <a href="{{ route('local-seo.nap.issues', $project) }}?severity=warning" class="stat-card text-center hover:border-amber-200">
            <p class="text-2xl font-bold {{ $warningIssues > 0 ? 'text-amber-600' : 'text-gray-400' }}">{{ $warningIssues }}</p>
            <p class="text-xs text-gray-500 mt-1">Warnings</p>
        </a>
    </div>

    {{-- Quick links --}}
    <div class="flex gap-3">
        <a href="{{ route('local-seo.nap.citations', $project) }}" class="px-4 py-2 text-sm text-indigo-600 hover:text-indigo-800 font-medium">View All Citations &rarr;</a>
        <a href="{{ route('local-seo.nap.issues', $project) }}" class="px-4 py-2 text-sm text-indigo-600 hover:text-indigo-800 font-medium">View All Issues &rarr;</a>
    </div>
</div>
@endsection