@extends('layouts.app')

@section('title', 'Ranking History — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Ranking History</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ $rankings->count() }} keywords tracked</p>
    </div>
    <a href="{{ route('rankings.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Dashboard
    </a>
</div>

<div class="card overflow-hidden">
    @if($rankings->isNotEmpty())
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="th text-left">Keyword</th>
                    <th class="th text-center">Position</th>
                    <th class="th text-center">Previous</th>
                    <th class="th text-center">Change</th>
                    <th class="th text-left">URL</th>
                    <th class="th text-right">Tracked</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($rankings as $ranking)
                @php $change = $ranking->getChangeIndicator(); @endphp
                <tr class="table-row">
                    <td class="td">
                        <a href="{{ route('rankings.keyword', [$project, urlencode($ranking->keyword_text)]) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600 transition-colors">
                            {{ $ranking->keyword_text }}
                        </a>
                    </td>
                    <td class="td text-center">
                        @if($ranking->position)
                            <span class="text-sm font-bold {{ $ranking->getPositionColor() }} tabular-nums">{{ $ranking->position }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="td text-center text-sm text-gray-400 tabular-nums">
                        {{ $ranking->previous_position ?? '—' }}
                    </td>
                    <td class="td text-center">
                        <span class="inline-flex items-center gap-0.5 text-sm font-semibold {{ $change['color'] }}">
                            {{ $change['icon'] }} {{ $change['label'] }}
                        </span>
                    </td>
                    <td class="td">
                        @if($ranking->url)
                            <span class="text-[11px] text-gray-400 truncate block max-w-[250px]">{{ $ranking->url }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="td text-right text-sm text-gray-500 tabular-nums">
                        {{ $ranking->tracked_at->format('M d, Y') }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
        </div>
        <p class="empty-state-title">No ranking data yet</p>
        <p class="empty-state-text">Add keywords and run tracking to see position history.</p>
    </div>
    @endif
</div>
@endsection
