@extends('layouts.app')
@section('title', 'Missing URLs — ' . $sitemap->name)

@section('content')
<div x-data="{ tab: 'high' }">
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Missing from Sitemap</h1>
            <p class="page-subtitle">{{ $highPriority->count() + $mediumPriority->count() + $lowPriority->count() }} pages found during crawl or in GSC but not in sitemap</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    {{-- Priority tabs --}}
    <div class="tab-nav mb-4">
        <button @click="tab = 'high'" :class="tab === 'high' ? 'active' : ''" class="tab-link">
            High Priority ({{ $highPriority->count() }})
        </button>
        <button @click="tab = 'medium'" :class="tab === 'medium' ? 'active' : ''" class="tab-link">
            Medium ({{ $mediumPriority->count() }})
        </button>
        <button @click="tab = 'low'" :class="tab === 'low' ? 'active' : ''" class="tab-link">
            Low ({{ $lowPriority->count() }})
        </button>
    </div>

    @foreach(['high' => $highPriority, 'medium' => $mediumPriority, 'low' => $lowPriority] as $priority => $urls)
        <div x-show="tab === '{{ $priority }}'" x-transition>
            @if($priority === 'high')
                <div class="mb-3 p-3 bg-red-50 rounded-lg border border-red-100">
                    <p class="text-xs text-red-700">These pages have GSC traffic (clicks > 0) — adding them to the sitemap is a high priority.</p>
                </div>
            @endif

            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="table-header">
                                <th class="th">URL</th>
                                <th class="th text-center">Source</th>
                                <th class="th text-center">Impressions</th>
                                <th class="th text-center">Clicks</th>
                                <th class="th text-center">Avg Position</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($urls as $url)
                                <tr class="table-row">
                                    <td class="td">
                                        <a href="{{ $url->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block max-w-md">{{ Str::limit($url->url, 70) }}</a>
                                    </td>
                                    <td class="td text-center">
                                        @if($url->in_crawl && $url->in_gsc)
                                            <span class="badge bg-purple-100 text-purple-700">Both</span>
                                        @elseif($url->in_crawl)
                                            <span class="badge badge-info">Crawl</span>
                                        @else
                                            <span class="badge badge-success">GSC</span>
                                        @endif
                                    </td>
                                    <td class="td text-center text-sm text-gray-700">{{ number_format($url->gsc_impressions) }}</td>
                                    <td class="td text-center text-sm text-gray-700">{{ number_format($url->gsc_clicks) }}</td>
                                    <td class="td text-center text-sm text-gray-500">{{ $url->gsc_position ? number_format($url->gsc_position, 1) : '&mdash;' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="td py-8 text-center text-sm text-gray-500">No missing URLs in this priority level.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
