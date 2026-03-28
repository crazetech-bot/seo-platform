@extends('layouts.app')
@section('title', 'Sitemap Files — ' . $sitemap->name)

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Sitemap Files</h1>
            <p class="page-subtitle">{{ $files->count() }} sitemap files discovered</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $files->where('type', 'index')->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Index Sitemaps</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $files->where('type', 'urlset')->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">URL Sitemaps</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ $files->where('is_valid', true)->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Valid</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $files->where('is_valid', false)->count() > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $files->where('is_valid', false)->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Invalid</p>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="table-header">
                        <th class="th">Sitemap URL</th>
                        <th class="th text-center">Type</th>
                        <th class="th text-center">HTTP</th>
                        <th class="th text-center">URLs</th>
                        <th class="th text-center">Size</th>
                        <th class="th text-center">Gzip</th>
                        <th class="th text-center">Discovery</th>
                        <th class="th text-center">Errors</th>
                        <th class="th text-center">Valid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($files as $file)
                        <tr class="table-row" x-data="{ expanded: false }">
                            <td class="td">
                                <button @click="expanded = !expanded" class="text-left">
                                    <p class="text-sm text-indigo-600 hover:text-indigo-800 font-medium truncate max-w-sm" title="{{ $file->url }}">{{ $file->url }}</p>
                                    @if($file->last_modified)
                                        <p class="text-xs text-gray-400 mt-0.5">Modified: {{ $file->last_modified->format('M d, Y') }}</p>
                                    @endif
                                </button>
                            </td>
                            <td class="td text-center">
                                <span class="badge {{ match($file->type) {
                                    'index' => 'bg-purple-100 text-purple-700',
                                    'news' => 'bg-blue-100 text-blue-700',
                                    'image' => 'bg-green-100 text-green-700',
                                    'video' => 'bg-amber-100 text-amber-700',
                                    default => 'badge-neutral',
                                } }}">{{ $file->type }}</span>
                            </td>
                            <td class="td text-center">
                                @if($file->http_status)
                                    <span class="badge {{ $file->http_status < 300 ? 'badge-success' : ($file->http_status < 400 ? 'badge-warning' : 'badge-danger') }}">
                                        {{ $file->http_status }}
                                    </span>
                                @else
                                    <span class="badge badge-neutral">N/A</span>
                                @endif
                            </td>
                            <td class="td text-center text-sm text-gray-700">
                                {{ $file->isIndex() ? $file->children_count . ' sitemaps' : number_format($file->urls_count) }}
                            </td>
                            <td class="td text-center text-sm text-gray-500">{{ $file->formattedSize() }}</td>
                            <td class="td text-center">
                                @if($file->is_compressed)
                                    <span class="text-emerald-600">Yes</span>
                                @else
                                    <span class="text-gray-400">No</span>
                                @endif
                            </td>
                            <td class="td text-center text-xs text-gray-500">{{ str_replace('_', ' ', $file->discovery_method) }}</td>
                            <td class="td text-center">
                                @if($file->issues_count > 0)
                                    <span class="badge badge-danger">{{ $file->issues_count }}</span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="td text-center">
                                @if($file->is_valid)
                                    <svg class="h-5 w-5 text-emerald-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <svg class="h-5 w-5 text-red-500 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                @endif
                            </td>
                        </tr>
                        @if(!empty($file->parse_errors))
                            <tr x-show="expanded" x-transition class="bg-red-50/50">
                                <td colspan="9" class="td">
                                    <p class="text-xs font-medium text-red-700 mb-1">Parse Errors:</p>
                                    <ul class="text-xs text-red-600 list-disc list-inside space-y-0.5">
                                        @foreach($file->parse_errors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="9" class="td py-8 text-center text-sm text-gray-500">No sitemap files found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
