@extends('layouts.app')
@section('title', 'Orphaned URLs — ' . $sitemap->name)

@section('content')
<div x-data="{ tab: 'broken' }">
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Orphaned URLs</h1>
            <p class="page-subtitle">URLs in sitemap that have issues and should be reviewed</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    {{-- Tabs --}}
    <div class="tab-nav mb-4">
        <button @click="tab = 'broken'" :class="tab === 'broken' ? 'active' : ''" class="tab-link">
            Broken ({{ $brokenUrls->count() }})
        </button>
        <button @click="tab = 'redirected'" :class="tab === 'redirected' ? 'active' : ''" class="tab-link">
            Redirected ({{ $redirectedUrls->count() }})
        </button>
        <button @click="tab = 'noindex'" :class="tab === 'noindex' ? 'active' : ''" class="tab-link">
            Noindex ({{ $noindexUrls->count() }})
        </button>
        <button @click="tab = 'blocked'" :class="tab === 'blocked' ? 'active' : ''" class="tab-link">
            Robots Blocked ({{ $blockedUrls->count() }})
        </button>
    </div>

    {{-- Broken --}}
    <div x-show="tab === 'broken'" x-transition>
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">URL</th>
                        <th class="th text-center">Status</th>
                        <th class="th text-center">Response Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($brokenUrls as $url)
                        <tr class="table-row">
                            <td class="td"><a href="{{ $url->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block max-w-lg">{{ Str::limit($url->url, 80) }}</a></td>
                            <td class="td text-center"><span class="badge badge-danger">{{ $url->http_status ?? 'Timeout' }}</span></td>
                            <td class="td text-center text-sm text-gray-500">{{ $url->response_time_ms ? $url->response_time_ms . 'ms' : '&mdash;' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="td py-8 text-center text-sm text-gray-500">No broken URLs in sitemap.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Redirected --}}
    <div x-show="tab === 'redirected'" x-transition>
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">URL</th>
                        <th class="th text-center">Status</th>
                        <th class="th">Redirects To</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($redirectedUrls as $url)
                        <tr class="table-row">
                            <td class="td"><p class="text-sm text-gray-900 truncate max-w-sm">{{ Str::limit($url->url, 60) }}</p></td>
                            <td class="td text-center"><span class="badge badge-warning">{{ $url->http_status }}</span></td>
                            <td class="td"><p class="text-sm text-indigo-600 truncate max-w-sm">{{ Str::limit($url->redirect_target ?? '&mdash;', 60) }}</p></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="td py-8 text-center text-sm text-gray-500">No redirected URLs in sitemap.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Noindex --}}
    <div x-show="tab === 'noindex'" x-transition>
        <div class="mb-3 p-3 bg-orange-50 rounded-lg border border-orange-100">
            <p class="text-xs text-orange-700">These pages have a noindex directive but are in the sitemap — a contradictory signal to Google.</p>
        </div>
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">URL</th>
                        <th class="th text-center">Robots Meta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($noindexUrls as $url)
                        <tr class="table-row">
                            <td class="td"><a href="{{ $url->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block max-w-lg">{{ Str::limit($url->url, 80) }}</a></td>
                            <td class="td text-center text-xs text-gray-500">{{ $url->robots_meta ?? 'noindex' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="td py-8 text-center text-sm text-gray-500">No noindex URLs in sitemap.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Blocked --}}
    <div x-show="tab === 'blocked'" x-transition>
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">URL</th>
                        <th class="th text-center">HTTP Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($blockedUrls as $url)
                        <tr class="table-row">
                            <td class="td"><a href="{{ $url->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 truncate block max-w-lg">{{ Str::limit($url->url, 80) }}</a></td>
                            <td class="td text-center"><span class="badge badge-neutral">{{ $url->http_status ?? '&mdash;' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="td py-8 text-center text-sm text-gray-500">No robots-blocked URLs in sitemap.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
