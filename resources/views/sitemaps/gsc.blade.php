@extends('layouts.app')
@section('title', 'GSC Alignment — ' . $sitemap->name)

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">GSC Alignment</h1>
            <p class="page-subtitle">Compare sitemap coverage with Google Search Console data</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($totalInGsc) }}</p>
            <p class="text-xs text-gray-500 mt-1">Total in GSC</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ number_format($inBoth) }}</p>
            <p class="text-xs text-gray-500 mt-1">In Sitemap + GSC</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $gscOnly > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ number_format($gscOnly) }}</p>
            <p class="text-xs text-gray-500 mt-1">GSC Only (not in sitemap)</p>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">URL</th>
                        <th class="th text-center">In Sitemap</th>
                        <th class="th text-center">Impressions</th>
                        <th class="th text-center">Clicks</th>
                        <th class="th text-center">Avg Position</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($gscUrls as $url)
                        <tr class="table-row">
                            <td class="td">
                                <a href="{{ $url->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block max-w-lg">{{ Str::limit($url->url, 70) }}</a>
                            </td>
                            <td class="td text-center">
                                @if($url->in_sitemap)
                                    <svg class="h-4 w-4 text-emerald-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <svg class="h-4 w-4 text-red-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                @endif
                            </td>
                            <td class="td text-center text-sm text-gray-700">{{ number_format($url->gsc_impressions) }}</td>
                            <td class="td text-center text-sm text-gray-700">{{ number_format($url->gsc_clicks) }}</td>
                            <td class="td text-center text-sm text-gray-500">{{ $url->gsc_position ? number_format($url->gsc_position, 1) : '&mdash;' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-8 text-center text-sm text-gray-500">No GSC data available. Connect Google Search Console to see indexed URL data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $gscUrls->links() }}</div>
@endsection
