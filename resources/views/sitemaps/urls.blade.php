@extends('layouts.app')
@section('title', 'Sitemap URLs — ' . $sitemap->name)

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Sitemap URLs</h1>
            <p class="page-subtitle">{{ number_format($totalUrls) }} URLs across all sitemaps</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($totalUrls) }}</p>
            <p class="text-xs text-gray-500 mt-1">Total</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ number_format($healthyCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Healthy</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-red-600">{{ number_format($brokenCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Broken</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-amber-600">{{ number_format($redirectedCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Redirected</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-red-600">{{ number_format($noindexCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Noindex</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" action="{{ route('sitemaps.urls', $sitemap) }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="healthy" {{ request('status') === 'healthy' ? 'selected' : '' }}>Healthy</option>
                    <option value="broken" {{ request('status') === 'broken' ? 'selected' : '' }}>Broken</option>
                    <option value="redirected" {{ request('status') === 'redirected' ? 'selected' : '' }}>Redirected</option>
                    <option value="noindex" {{ request('status') === 'noindex' ? 'selected' : '' }}>Noindex</option>
                    <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    <option value="soft_404" {{ request('status') === 'soft_404' ? 'selected' : '' }}>Soft 404</option>
                </select>
            </div>
            <div>
                <label class="form-label">Sitemap File</label>
                <select name="file_id" class="form-select">
                    <option value="">All files</option>
                    @foreach($files as $id => $fileUrl)
                        <option value="{{ $id }}" {{ request('file_id') == $id ? 'selected' : '' }}>{{ Str::limit($fileUrl, 40) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Lastmod</label>
                <select name="lastmod" class="form-select">
                    <option value="">All</option>
                    <option value="present" {{ request('lastmod') === 'present' ? 'selected' : '' }}>Has lastmod</option>
                    <option value="missing" {{ request('lastmod') === 'missing' ? 'selected' : '' }}>Missing lastmod</option>
                </select>
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="form-label">Search URL</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Filter by URL..."
                       class="form-input">
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('sitemaps.urls', $sitemap) }}" class="btn btn-ghost">Clear</a>
        </form>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">URL</th>
                        <th class="th text-center">HTTP</th>
                        <th class="th text-center">Indexable</th>
                        <th class="th text-center">Canonical</th>
                        <th class="th text-center">Priority</th>
                        <th class="th text-center">Changefreq</th>
                        <th class="th text-center">Last Modified</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($urls as $url)
                        <tr class="table-row">
                            <td class="td">
                                <a href="{{ $url->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block max-w-sm" title="{{ $url->url }}">
                                    {{ Str::limit($url->url, 60) }}
                                    <svg class="inline h-3 w-3 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                                <p class="text-xs text-gray-400 mt-0.5 truncate">{{ Str::limit($url->file->url ?? '', 50) }}</p>
                            </td>
                            <td class="td text-center">
                                @if($url->crawlUrl)
                                    @php $s = $url->crawlUrl->http_status; @endphp
                                    <span class="badge {{ $s && $s < 300 ? 'badge-success' : ($s && $s < 400 ? 'badge-warning' : 'badge-danger') }}">
                                        {{ $s ?? '?' }}
                                    </span>
                                @else
                                    <span class="badge badge-neutral">&mdash;</span>
                                @endif
                            </td>
                            <td class="td text-center">
                                @if($url->crawlUrl && $url->crawlUrl->is_indexable === true)
                                    <svg class="h-4 w-4 text-emerald-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @elseif($url->crawlUrl && $url->crawlUrl->is_indexable === false)
                                    <svg class="h-4 w-4 text-red-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                @else
                                    <span class="text-gray-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="td text-center">
                                @if($url->crawlUrl && $url->crawlUrl->has_canonical_mismatch)
                                    <span class="badge badge-warning">Mismatch</span>
                                @elseif($url->crawlUrl && $url->crawlUrl->canonical_url)
                                    <svg class="h-4 w-4 text-emerald-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <span class="text-gray-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="td text-center text-sm text-gray-600">{{ $url->priority ?? '&mdash;' }}</td>
                            <td class="td text-center text-sm text-gray-600">{{ $url->changefreq ?? '&mdash;' }}</td>
                            <td class="td text-center text-sm text-gray-500">{{ $url->lastmod ? $url->lastmod->format('M d, Y') : '&mdash;' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-8 text-center text-sm text-gray-500">No URLs found matching your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $urls->links() }}</div>
@endsection
