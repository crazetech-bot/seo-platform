@extends('layouts.app')

@section('title', 'SERP Features — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Overview
    </a>
    <h1 class="page-title mt-3">SERP Features Map</h1>
    <p class="page-subtitle">{{ $project->my_domain }} — Google SERP features your competitors own</p>
</div>

{{-- Feature Type Grid --}}
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
    @php
        $allFeatureTypes = \App\Models\CompetitorSerpFeature::FEATURE_TYPES;
        $totalByType = [];
        foreach ($featureData as $data) {
            foreach ($data['features'] as $type => $count) {
                $totalByType[$type] = ($totalByType[$type] ?? 0) + $count;
            }
        }
    @endphp
    @foreach($allFeatureTypes as $type)
    <div class="card p-4 text-center" x-data x-on:click="$dispatch('show-feature', '{{ $type }}')">
        <div class="flex items-center justify-center w-10 h-10 mx-auto rounded-xl bg-indigo-100 mb-2">
            <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ (new \App\Models\CompetitorSerpFeature(['feature_type' => $type]))->getFeatureIcon() }}"/>
            </svg>
        </div>
        <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $totalByType[$type] ?? 0 }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider">{{ (new \App\Models\CompetitorSerpFeature(['feature_type' => $type]))->getFeatureLabel() }}</p>
    </div>
    @endforeach
</div>

{{-- Comparison Table --}}
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">SERP Feature Comparison by Competitor</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Feature Type</th>
                    @foreach($featureData as $compId => $data)
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">{{ $data['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($allFeatureTypes as $type)
                <tr class="table-row">
                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ (new \App\Models\CompetitorSerpFeature(['feature_type' => $type]))->getFeatureLabel() }}</td>
                    @foreach($featureData as $compId => $data)
                    <td class="px-4 py-3 text-center">
                        @php $count = $data['features'][$type] ?? 0; @endphp
                        @if($count > 0)
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700">{{ $count }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- AI Recommendations --}}
@if(!empty($serpOpportunities))
<div class="card p-5">
    <div class="flex items-center gap-2 mb-4">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-100">
            <svg class="h-4 w-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
        </div>
        <h2 class="text-sm font-semibold text-gray-700">AI SERP Opportunity Recommendations</h2>
    </div>
    <div class="space-y-3">
        @foreach($serpOpportunities as $opp)
        <div class="p-4 rounded-lg border border-gray-100 bg-gray-50/50">
            <div class="flex items-start justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-900">{{ (new \App\Models\CompetitorSerpFeature(['feature_type' => $opp['feature_type'] ?? '']))->getFeatureLabel() }}</h3>
                <div class="flex items-center gap-2">
                    <span class="badge {{ ($opp['difficulty'] ?? '') === 'easy' ? 'bg-emerald-100 text-emerald-700' : (($opp['difficulty'] ?? '') === 'medium' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">{{ $opp['difficulty'] ?? 'unknown' }}</span>
                    <span class="badge bg-indigo-100 text-indigo-700">Priority: {{ $opp['priority'] ?? '?' }}/10</span>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-1">{{ $opp['how_to_win'] ?? '' }}</p>
            <p class="text-xs text-gray-400">Format: {{ $opp['content_format'] ?? 'unknown' }}</p>
        </div>
        @endforeach
    </div>
</div>
@endif
@endsection
