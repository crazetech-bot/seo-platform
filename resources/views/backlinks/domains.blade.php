@extends('layouts.app')

@section('title', 'Referring Domains — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Referring Domains</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ number_format($totalDomains) }} unique referring domains</p>
    </div>
    <a href="{{ route('backlinks.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Overview
    </a>
</div>

{{-- Domains Table --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
        <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
        <h2 class="text-sm font-semibold text-gray-700">All Referring Domains</h2>
    </div>
    @if(count($domains) > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="th text-left">Domain</th>
                    <th class="th text-center">Backlinks</th>
                    <th class="th text-center">Active</th>
                    <th class="th text-center">Avg DA</th>
                    <th class="th text-center">First Seen</th>
                    <th class="th text-center">Last Seen</th>
                    <th class="th text-left">Link Share</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @php $maxLinks = collect($domains)->max('link_count') ?: 1; @endphp
                @foreach($domains as $domain)
                <tr class="table-row">
                    <td class="td">
                        <span class="text-sm font-medium text-gray-900">{{ $domain['source_domain'] }}</span>
                    </td>
                    <td class="td text-center">
                        <span class="text-sm font-bold text-indigo-600 tabular-nums">{{ number_format($domain['link_count']) }}</span>
                    </td>
                    <td class="td text-center text-sm text-gray-600 tabular-nums">
                        {{ number_format($domain['active_count']) }}
                    </td>
                    <td class="td text-center">
                        @if($domain['avg_da'])
                            @php $da = round($domain['avg_da']); @endphp
                            <span class="badge {{ $da >= 50 ? 'badge-success' : ($da >= 30 ? 'badge-warning' : 'badge-neutral') }}">
                                {{ $da }}
                            </span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="td text-center text-sm text-gray-500 tabular-nums">
                        {{ $domain['first_seen'] ? \Carbon\Carbon::parse($domain['first_seen'])->format('M d, Y') : '—' }}
                    </td>
                    <td class="td text-center text-sm text-gray-500 tabular-nums">
                        {{ $domain['last_seen'] ? \Carbon\Carbon::parse($domain['last_seen'])->format('M d, Y') : '—' }}
                    </td>
                    <td class="td">
                        <div class="w-full bg-gray-100 rounded-full h-1.5">
                            <div class="bg-indigo-500 h-1.5 rounded-full transition-all" style="width: {{ ($domain['link_count'] / $maxLinks) * 100 }}%"></div>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
        </div>
        <p class="empty-state-title">No referring domains found</p>
        <p class="empty-state-text">Import backlink data to see referring domain analysis.</p>
    </div>
    @endif
</div>
@endsection
