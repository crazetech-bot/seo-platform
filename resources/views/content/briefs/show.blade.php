@extends('layouts.app')

@section('title', $brief->keyword . ' Brief — ' . $project->name)

@section('content')
@php $data = $brief->brief_data ?? []; @endphp

<div class="mb-6">
    <a href="{{ route('content.briefs.index', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Briefs
    </a>
    <div class="flex items-center justify-between mt-3">
        <div>
            <h1 class="page-title">{{ $brief->keyword }}</h1>
            <p class="page-subtitle">{{ str_replace('_', ' ', ucfirst($brief->content_type)) }} · {{ number_format($brief->target_word_count ?? 0) }} words target</p>
        </div>
        <div class="flex gap-2">
            <span class="badge {{ $brief->getStatusBadge() }}">{{ ucfirst(str_replace('_', ' ', $brief->status)) }}</span>
            <a href="{{ route('content.briefs.export', [$project, $brief]) }}" class="btn btn-secondary text-sm">Export PDF</a>
        </div>
    </div>
</div>

{{-- Tabs --}}
<div x-data="{ tab: 'overview' }" class="mb-6">
    <nav class="tab-nav mb-4">
        @foreach(['overview' => 'Overview', 'outline' => 'Outline', 'keywords' => 'Keywords', 'faq' => 'FAQ', 'schema' => 'Schema', 'ai_tips' => 'AI Tips'] as $key => $label)
        <button @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'tab-link active' : 'tab-link'" class="">{{ $label }}</button>
        @endforeach
    </nav>

    {{-- Overview Tab --}}
    <div x-show="tab === 'overview'" class="space-y-4">
        {{-- Title Options --}}
        @if(!empty($data['title_options']))
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Title Options</h3>
            @foreach($data['title_options'] as $opt)
            <div class="p-3 rounded-lg border border-gray-100 mb-2 last:mb-0">
                <p class="text-sm font-medium text-gray-900">{{ $opt['title'] ?? '' }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $opt['why'] ?? '' }}</p>
            </div>
            @endforeach
        </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-2">Meta Description</h3>
                <p class="text-sm text-gray-600">{{ $data['meta_description'] ?? '—' }}</p>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-2">Content Details</h3>
                <div class="space-y-1 text-sm">
                    <p><span class="text-gray-500">Search Intent:</span> <span class="badge bg-indigo-100 text-indigo-700">{{ $data['search_intent'] ?? '—' }}</span></p>
                    <p><span class="text-gray-500">Content Freshness:</span> <span class="badge bg-gray-100 text-gray-600">{{ $data['content_freshness'] ?? '—' }}</span></p>
                    <p><span class="text-gray-500">Schema Type:</span> <span class="badge bg-cyan-100 text-cyan-700">{{ $data['schema_type'] ?? '—' }}</span></p>
                    <p><span class="text-gray-500">Est. Traffic:</span> <span class="font-medium">{{ $data['estimated_traffic_potential'] ?? '—' }}</span> visits/mo</p>
                </div>
            </div>
        </div>

        @if(!empty($data['content_angle']))
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Content Angle</h3>
            <p class="text-sm text-gray-600">{{ $data['content_angle'] }}</p>
        </div>
        @endif

        @if(!empty($data['unique_value_proposition']))
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Unique Value Proposition</h3>
            <p class="text-sm text-gray-600">{{ $data['unique_value_proposition'] }}</p>
        </div>
        @endif
    </div>

    {{-- Outline Tab --}}
    <div x-show="tab === 'outline'" x-cloak>
        @if($brief->sections->isNotEmpty())
        <div class="space-y-3">
            @foreach($brief->sections as $section)
            <div class="card p-5" x-data="{ open: true }">
                <div class="flex items-center justify-between cursor-pointer" @click="open = !open">
                    <div class="flex items-center gap-3">
                        <span class="badge bg-indigo-100 text-indigo-700">{{ $section->getSectionLabel() }}</span>
                        <h3 class="text-sm font-semibold text-gray-900">{{ $section->heading }}</h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400">{{ $section->word_count_target }} words</span>
                        <svg :class="open ? 'rotate-180' : ''" class="h-4 w-4 text-gray-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div x-show="open" x-cloak class="mt-3 space-y-2">
                    @if(!empty($section->talking_points))
                    <p class="text-xs text-gray-500 font-medium">Talking Points:</p>
                    <ul class="space-y-1">
                        @foreach($section->talking_points as $point)
                        <li class="text-sm text-gray-600 flex items-start gap-2">
                            <svg class="h-4 w-4 text-indigo-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                            {{ $point }}
                        </li>
                        @endforeach
                    </ul>
                    @endif
                    @if(!empty($section->keywords_to_include))
                    <div class="flex flex-wrap gap-1 mt-2">
                        @foreach($section->keywords_to_include as $kw)
                        <span class="badge bg-gray-100 text-gray-500">{{ $kw }}</span>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="card p-8 text-center">
            <p class="text-sm text-gray-400">No outline sections available.</p>
        </div>
        @endif
    </div>

    {{-- Keywords Tab --}}
    <div x-show="tab === 'keywords'" x-cloak>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Primary Keyword</h3>
                <span class="badge bg-indigo-100 text-indigo-700 text-sm">{{ $data['primary_keyword'] ?? $brief->keyword }}</span>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Secondary Keywords</h3>
                <div class="flex flex-wrap gap-1">
                    @foreach($data['secondary_keywords'] ?? [] as $kw)
                    <span class="badge bg-blue-100 text-blue-700">{{ $kw }}</span>
                    @endforeach
                </div>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">LSI Keywords</h3>
                <div class="flex flex-wrap gap-1">
                    @foreach($data['lsi_keywords'] ?? [] as $kw)
                    <span class="badge bg-gray-100 text-gray-600">{{ $kw }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- FAQ Tab --}}
    <div x-show="tab === 'faq'" x-cloak>
        @if(!empty($data['faq_section']))
        <div class="space-y-3">
            @foreach($data['faq_section'] as $faq)
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ $faq['question'] ?? '' }}</h3>
                <p class="text-sm text-gray-600">{{ $faq['answer_guide'] ?? '' }}</p>
            </div>
            @endforeach
        </div>
        @else
        <div class="card p-8 text-center"><p class="text-sm text-gray-400">No FAQ data available.</p></div>
        @endif
    </div>

    {{-- Schema Tab --}}
    <div x-show="tab === 'schema'" x-cloak>
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Recommended Schema: {{ $data['schema_type'] ?? 'Article' }}</h3>
            @if(!empty($data['serp_features_to_target']))
            <p class="text-xs text-gray-500 mb-2">SERP Features to Target:</p>
            <div class="flex flex-wrap gap-1 mb-4">
                @foreach($data['serp_features_to_target'] as $feature)
                <span class="badge bg-violet-100 text-violet-700">{{ $feature }}</span>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    {{-- AI Tips Tab --}}
    <div x-show="tab === 'ai_tips'" x-cloak>
        <div class="space-y-4">
            @if(!empty($data['ai_answer_optimization_tips']))
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">AI Answer Optimization</h3>
                <ul class="space-y-2">
                    @foreach($data['ai_answer_optimization_tips'] as $tip)
                    <li class="text-sm text-gray-600 flex items-start gap-2">
                        <svg class="h-4 w-4 text-violet-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
                        {{ $tip }}
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(!empty($data['competitor_gaps_to_fill']))
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Competitor Gaps to Fill</h3>
                <ul class="space-y-2">
                    @foreach($data['competitor_gaps_to_fill'] as $gap)
                    <li class="text-sm text-gray-600 flex items-start gap-2">
                        <svg class="h-4 w-4 text-emerald-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        {{ $gap }}
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
