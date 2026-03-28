@extends('layouts.app')
@section('title', $group->keyword . ' — Cannibalization Detail')

@section('content')
    {{-- Breadcrumb --}}
    <div class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-gray-500 mb-2">
            <a href="{{ route('cannibalization.index') }}" class="hover:text-gray-700">Cannibalization</a>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('cannibalization.show', $cannibalization) }}" class="hover:text-gray-700">{{ $cannibalization->name }}</a>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('cannibalization.groups', $cannibalization) }}" class="hover:text-gray-700">Groups</a>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span class="text-gray-900 font-medium">{{ \Illuminate\Support\Str::limit($group->keyword, 40) }}</span>
        </nav>
    </div>

    {{-- Header with keyword and severity --}}
    <div class="card p-5 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-lg font-bold text-gray-900">{{ $group->keyword }}</h1>
                    <span class="badge {{ match($group->severity) {
                        'critical' => 'badge-danger',
                        'high' => 'badge-warning',
                        'medium' => 'badge-warning',
                        'low' => 'badge-success',
                        default => 'badge-neutral',
                    } }}">{{ ucfirst($group->severity) }} severity</span>
                </div>
                <div class="flex items-center gap-4 mt-2 text-sm text-gray-500">
                    <span>{{ $group->url_count }} competing URLs</span>
                    <span>{{ number_format($group->total_clicks) }} clicks</span>
                    <span>{{ number_format($group->total_impressions) }} impressions</span>
                    <span>Avg position: {{ $group->avg_position ? number_format($group->avg_position, 1) : '-' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                {{-- Status dropdown --}}
                <form method="POST" action="{{ route('cannibalization.update-group', [$cannibalization, $group]) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" onchange="this.form.submit()" class="form-select">
                        <option value="open" {{ $group->status === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="reviewing" {{ $group->status === 'reviewing' ? 'selected' : '' }}>Reviewing</option>
                        <option value="resolved" {{ $group->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="ignored" {{ $group->status === 'ignored' ? 'selected' : '' }}>Ignored</option>
                    </select>
                </form>
            </div>
        </div>
    </div>

    {{-- Competing URLs Table --}}
    <div class="card overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-900">Competing URLs</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="th text-left py-3 px-4">URL</th>
                        <th class="th text-right py-3 px-3">Clicks</th>
                        <th class="th text-right py-3 px-3">Impressions</th>
                        <th class="th text-right py-3 px-3">Avg Position</th>
                        <th class="th text-right py-3 px-3">CTR</th>
                        <th class="th text-center py-3 px-3">Primary</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($group->urls->sortByDesc('clicks') as $url)
                        <tr class="table-row {{ $url->is_primary ? 'bg-indigo-50/30' : '' }}">
                            <td class="td py-3 px-4">
                                <a href="{{ $url->url }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 truncate block max-w-md" title="{{ $url->url }}">
                                    {{ \Illuminate\Support\Str::limit($url->url, 70) }}
                                    <svg class="inline h-3 w-3 ml-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </td>
                            <td class="td py-3 px-3 text-right text-gray-600 font-medium">{{ number_format($url->clicks) }}</td>
                            <td class="td py-3 px-3 text-right text-gray-600">{{ number_format($url->impressions) }}</td>
                            <td class="td py-3 px-3 text-right text-gray-600">{{ $url->avg_position ? number_format($url->avg_position, 1) : '-' }}</td>
                            <td class="td py-3 px-3 text-right text-gray-600">{{ $url->ctr !== null ? number_format($url->ctr * 100, 2) . '%' : '-' }}</td>
                            <td class="td py-3 px-3 text-center">
                                @if($url->is_primary)
                                    <svg class="inline h-5 w-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- AI Recommendation Panel --}}
    <div class="card overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">AI Recommendation</h2>
            @if(!$recommendation)
                <form method="POST" action="{{ route('cannibalization.ai-recommend', [$cannibalization, $group]) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                        Get AI Recommendation
                    </button>
                </form>
            @endif
        </div>

        <div class="p-5">
            @if($recommendation)
                {{-- Summary --}}
                <div class="mb-5 p-4 bg-indigo-50/50 rounded-lg border border-indigo-100">
                    <p class="text-sm text-gray-700">{{ $recommendation['summary'] ?? 'No summary available.' }}</p>
                </div>

                @if(!empty($recommendation['primary_url']))
                    <div class="mb-4">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Recommended Primary URL</p>
                        <a href="{{ $recommendation['primary_url'] }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 break-all">{{ $recommendation['primary_url'] }}</a>
                    </div>
                @endif

                {{-- Action Plan --}}
                @if(!empty($recommendation['action_plan']))
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Action Plan</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50/80">
                                <tr>
                                    <th class="th text-left py-2.5 px-4">URL</th>
                                    <th class="th text-left py-2.5 px-3">Action</th>
                                    <th class="th text-left py-2.5 px-3">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($recommendation['action_plan'] as $action)
                                    <tr class="table-row">
                                        <td class="td py-2.5 px-4 max-w-xs truncate">
                                            <a href="{{ $action['url'] ?? '#' }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 truncate block" title="{{ $action['url'] ?? '' }}">{{ \Illuminate\Support\Str::limit($action['url'] ?? '-', 50) }}</a>
                                        </td>
                                        <td class="td py-2.5 px-3">
                                            <span class="badge {{ match($action['action'] ?? '') {
                                                'keep_as_primary' => 'badge-success',
                                                '301_redirect' => 'badge-danger',
                                                'consolidate_content' => 'badge-info',
                                                'differentiate_angle' => 'badge-warning',
                                                'add_noindex' => 'badge-warning',
                                                'add_canonical' => 'badge-warning',
                                                default => 'badge-neutral',
                                            } }}">{{ str_replace('_', ' ', ucfirst($action['action'] ?? '-')) }}</span>
                                        </td>
                                        <td class="td py-2.5 px-3 text-gray-600 text-xs">{{ $action['reason'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @else
                <div class="empty-state" style="padding: 2rem;">
                    <div class="empty-state-icon">
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    </div>
                    <p class="empty-state-text">No AI recommendation yet. Click the button above to generate one.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Bottom Actions --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('cannibalization.groups', $cannibalization) }}" class="btn btn-ghost">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Back to Groups
        </a>

        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('cannibalization.update-group', [$cannibalization, $group]) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="resolved">
                <button type="submit" class="btn btn-primary" style="background: #059669;">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Mark as Resolved
                </button>
            </form>
            <form method="POST" action="{{ route('cannibalization.update-group', [$cannibalization, $group]) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="ignored">
                <button type="submit" class="btn btn-secondary">
                    Mark as Ignored
                </button>
            </form>
        </div>
    </div>
@endsection
