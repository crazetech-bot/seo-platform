@extends('layouts.app')

@section('title', ($page->title ?? 'Page Analysis') . ' — Content Optimization')

@section('content')
<div class="mb-6">
    <a href="{{ route('content.pages', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Pages
    </a>
    <h1 class="page-title mt-3">{{ $page->title ?? 'Untitled Page' }}</h1>
    <p class="text-sm text-gray-500 mt-0.5">{{ $page->url }}</p>
    <p class="text-xs text-gray-400 mt-1">Last analyzed: {{ $page->last_analyzed_at?->format('M d, Y H:i') ?? 'Never' }} · {{ number_format($page->word_count) }} words</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Overall Score Ring --}}
    <div class="card p-6 text-center">
        <div style="height: 180px; position: relative;">
            <canvas id="overallRing"></canvas>
        </div>
        <p class="text-sm font-medium text-gray-500 mt-2">Overall Score</p>
    </div>

    {{-- Score Cards --}}
    <div class="lg:col-span-2 grid grid-cols-2 gap-4">
        @php
            $scoreCards = [
                ['label' => 'SEO Score', 'score' => $seoScore, 'color' => 'indigo'],
                ['label' => 'Readability', 'score' => $readabilityScore, 'color' => 'emerald'],
                ['label' => 'AI Visibility', 'score' => $aiScore, 'color' => 'violet'],
                ['label' => 'Content Coverage', 'score' => $gapScore, 'color' => 'amber'],
            ];
        @endphp
        @foreach($scoreCards as $card)
        <div class="card p-4" x-data="{ open: false }">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-medium text-gray-700">{{ $card['label'] }}</h3>
                <span class="text-lg font-bold text-{{ $card['color'] }}-600 tabular-nums">{{ $card['score'] ? round($card['score']->score) : '—' }}</span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2 mb-2">
                <div class="bg-{{ $card['color'] }}-500 h-2 rounded-full transition-all" style="width: {{ $card['score'] ? min(100, $card['score']->score) : 0 }}%"></div>
            </div>
            @if($card['score'] && !empty($card['score']->issues))
            <button @click="open = !open" class="text-xs text-gray-400 hover:text-gray-600">
                <span x-text="open ? 'Hide issues' : '{{ count($card['score']->issues) }} issue(s)'"></span>
            </button>
            <div x-show="open" x-cloak class="mt-2 space-y-1">
                @foreach($card['score']->issues as $issue)
                <p class="text-xs text-gray-500">• {{ is_array($issue) ? ($issue['issue'] ?? $issue['topic'] ?? json_encode($issue)) : $issue }}</p>
                @endforeach
            </div>
            @endif
        </div>
        @endforeach
    </div>
</div>

{{-- Readability Metrics --}}
@if($page->readability)
<div class="card p-5 mb-6">
    <h2 class="text-sm font-semibold text-gray-700 mb-4">Readability Metrics</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums {{ $page->readability->flesch_score >= 60 ? 'text-emerald-600' : ($page->readability->flesch_score >= 40 ? 'text-amber-600' : 'text-red-600') }}">{{ round($page->readability->flesch_score, 1) }}</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Flesch Score</p>
            <span class="badge {{ $page->readability->getReadingEaseColor() }} mt-1">{{ $page->readability->getReadingEaseLabel() }}</span>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-gray-900 tabular-nums">{{ round($page->readability->flesch_kincaid_grade, 1) }}</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Grade Level</p>
            <span class="badge bg-gray-100 text-gray-600 mt-1">{{ $page->readability->getGradeLabel() }}</span>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-gray-900 tabular-nums">{{ round($page->readability->avg_sentence_length, 1) }}</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Avg Sentence</p>
            @if($page->readability->avg_sentence_length > 20)
                <span class="badge bg-amber-100 text-amber-700 mt-1">Too long</span>
            @endif
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-gray-900 tabular-nums">{{ round($page->readability->avg_word_length, 1) }}</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Avg Word Len</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $page->readability->passive_voice_count }}</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Passive Voice</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $page->readability->complex_words_count }}</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Complex Words</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $page->readability->getReadingTime() }} min</p>
            <p class="text-[10px] text-gray-500 uppercase tracking-wider">Reading Time</p>
        </div>
    </div>
</div>
@endif

{{-- Inline Suggestions --}}
@if($suggestions->isNotEmpty())
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">Inline Suggestions</h2>
    </div>
    @foreach($suggestions as $type => $typeSuggestions)
    <div class="border-b border-gray-50 last:border-0">
        <div class="px-5 py-2 bg-gray-50/50">
            <span class="badge {{ $typeSuggestions->first()->getTypeColor() }}">{{ $typeSuggestions->first()->getTypeLabel() }}</span>
        </div>
        @foreach($typeSuggestions as $suggestion)
        <div class="px-5 py-3 border-t border-gray-50">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    @if($suggestion->original_text)
                    <p class="text-xs text-gray-400 line-through mb-1">{{ Str::limit($suggestion->original_text, 120) }}</p>
                    @endif
                    <p class="text-sm text-gray-800">{{ Str::limit($suggestion->suggested_text, 200) }}</p>
                    <p class="text-xs text-gray-400 mt-1">{{ $suggestion->reason }}</p>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="badge bg-amber-100 text-amber-700">{{ $suggestion->impact_score }}/10</span>
                    @if($suggestion->status === 'pending')
                    <form method="POST" action="{{ route('content.suggestions.accept', $suggestion) }}">@csrf <button class="p-1 text-emerald-500 hover:text-emerald-700" title="Accept"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></button></form>
                    <form method="POST" action="{{ route('content.suggestions.reject', $suggestion) }}">@csrf <button class="p-1 text-red-400 hover:text-red-600" title="Reject"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></form>
                    @else
                    <span class="badge {{ $suggestion->status === 'accepted' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ ucfirst($suggestion->status) }}</span>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endforeach
</div>
@endif

{{-- Content Gaps --}}
@if($page->gaps->isNotEmpty())
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">Content Gaps</h2>
    </div>
    <div class="divide-y divide-gray-100">
        @foreach($page->gaps as $gap)
        <div class="px-5 py-3 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-900">{{ $gap->missing_topic }}</p>
                @if($gap->competitor_url)
                <p class="text-xs text-gray-400">Covered by: {{ $gap->competitor_url }}</p>
                @endif
            </div>
            <span class="badge {{ $gap->getPriorityBadge() }}">{{ $gap->getPriorityLabel() }}</span>
        </div>
        @endforeach
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    const score = {{ $page->overall_score ?? 0 }};
    const color = score >= 80 ? '#10b981' : (score >= 50 ? '#f59e0b' : '#ef4444');

    new Chart(document.getElementById('overallRing'), {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [score, 100 - score],
                backgroundColor: [color, '#f3f4f6'],
                borderWidth: 0,
                cutout: '78%',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { enabled: false },
            }
        },
        plugins: [{
            id: 'centerText',
            afterDraw: function(chart) {
                const ctx = chart.ctx;
                const { width, height } = chart;
                ctx.save();
                ctx.font = 'bold 36px system-ui';
                ctx.fillStyle = color;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(Math.round(score), width / 2, height / 2);
                ctx.restore();
            }
        }]
    });
});
</script>
@endsection
