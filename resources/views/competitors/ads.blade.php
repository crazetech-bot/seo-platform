@extends('layouts.app')

@section('title', 'Ad Intelligence — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Overview
    </a>
    <h1 class="page-title mt-3">Paid Campaign Intelligence</h1>
    <p class="page-subtitle">{{ $project->my_domain }} — competitor ad strategy analysis</p>
</div>

@if(!$aiConfigured)
<div class="empty-state">
    <div class="empty-state-icon">
        <svg class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
    </div>
    <h2 class="empty-state-title">AI Required</h2>
    <p class="empty-state-text">Add <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">ANTHROPIC_API_KEY</code> to your <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">.env</code> file to enable ad intelligence.</p>
</div>
@else

@foreach($competitors as $comp)
@php $analysis = $adAnalysis[$comp->id] ?? []; @endphp
<div class="mb-8">
    <h2 class="text-base font-semibold text-gray-900 mb-4">{{ $comp->getDisplayName() }} — {{ $comp->domain }}</h2>

    @if(!empty($analysis))
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-4">
        {{-- Tone & Value Props --}}
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Ad Strategy Overview</h3>
            <div class="mb-3">
                <span class="text-xs text-gray-500">Messaging Tone:</span>
                <span class="badge bg-indigo-100 text-indigo-700 ml-1">{{ $analysis['tone'] ?? 'unknown' }}</span>
            </div>
            @if(!empty($analysis['value_propositions']))
            <p class="text-xs text-gray-500 mb-1">Value Propositions:</p>
            <ul class="space-y-1">
                @foreach($analysis['value_propositions'] as $prop)
                <li class="text-sm text-gray-700 flex items-start gap-2">
                    <svg class="h-4 w-4 text-indigo-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                    {{ $prop }}
                </li>
                @endforeach
            </ul>
            @endif
        </div>

        {{-- Ad Themes --}}
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Ad Themes</h3>
            @if(!empty($analysis['ad_themes']))
            <div class="space-y-2">
                @foreach($analysis['ad_themes'] as $theme)
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-sm font-medium text-gray-900">{{ $theme['theme'] ?? '' }}</span>
                        <p class="text-xs text-gray-500">{{ $theme['description'] ?? '' }}</p>
                    </div>
                    <span class="badge {{ ($theme['frequency'] ?? '') === 'high' ? 'bg-rose-100 text-rose-700' : (($theme['frequency'] ?? '') === 'medium' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600') }}">{{ $theme['frequency'] ?? '' }}</span>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-sm text-gray-400">No theme data available.</p>
            @endif
        </div>
    </div>

    {{-- Sample Ads (Google-style cards) --}}
    @if($adData[$comp->id]['ads']->isNotEmpty())
    <div class="mb-4">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">Sample Ads</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($adData[$comp->id]['ads']->take(6) as $ad)
            <div class="card p-4 border-l-4 border-l-blue-500">
                <p class="text-xs text-emerald-700 mb-0.5">Ad · {{ $ad->display_url ?? $comp->domain }}</p>
                <h4 class="text-blue-700 text-sm font-medium mb-1 hover:underline cursor-default">{{ $ad->headline }}</h4>
                <p class="text-xs text-gray-600">{{ $ad->description }}</p>
                @if($ad->keywords)
                <div class="flex flex-wrap gap-1 mt-2">
                    @foreach(array_slice($ad->keywords, 0, 3) as $kw)
                    <span class="badge bg-gray-100 text-gray-500">{{ $kw }}</span>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Counter Messaging --}}
    @if(!empty($analysis['counter_messaging']))
    <div class="card p-5 bg-emerald-50/50 border-emerald-200">
        <h3 class="text-sm font-semibold text-emerald-800 mb-3">Recommended Counter-Messaging</h3>
        <div class="space-y-3">
            @foreach($analysis['counter_messaging'] as $counter)
            <div class="p-3 bg-white rounded-lg border border-emerald-100">
                <div class="flex items-start justify-between mb-1">
                    <span class="text-sm font-medium text-gray-900">{{ $counter['angle'] ?? '' }}</span>
                </div>
                <p class="text-sm text-gray-700 mb-1">{{ $counter['message'] ?? '' }}</p>
                <p class="text-xs text-gray-400">{{ $counter['why'] ?? '' }}</p>
            </div>
            @endforeach
        </div>
    </div>
    @endif
    @else
    <div class="card p-8 text-center">
        <p class="text-sm text-gray-400">No ad analysis available yet. Run a refresh to generate insights.</p>
    </div>
    @endif
</div>
@endforeach
@endif
@endsection
