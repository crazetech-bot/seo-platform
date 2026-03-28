@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">Anchor Text Analysis</h1>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($totalUnique) }}</p>
            <p class="text-xs text-gray-500 mt-1">Unique Anchors</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $genericCount > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $genericCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Generic Anchors</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $avgLength }}</p>
            <p class="text-xs text-gray-500 mt-1">Avg Words</p>
        </div>
        <div class="stat-card text-center">
            @if($mostUsed)
                <p class="text-sm font-bold text-gray-900 truncate" title="{{ $mostUsed['anchor_text'] }}">{{ Str::limit($mostUsed['anchor_text'], 20) }}</p>
                <p class="text-xs text-gray-500 mt-1">Most Used ({{ $mostUsed['count'] }}x)</p>
            @else
                <p class="text-lg font-bold text-gray-400">-</p>
                <p class="text-xs text-gray-500 mt-1">Most Used</p>
            @endif
        </div>
    </div>

    {{-- Anchor table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Anchor Text</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Count</th>
                        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Target URLs</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Type</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Assessment</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($anchors as $anchor)
                        <tr class="table-row">
                            <td class="px-4 py-3">
                                <span class="text-sm text-gray-900 font-medium">{{ $anchor['anchor_text'] }}</span>
                            </td>
                            <td class="text-center px-3 py-3 font-medium">{{ $anchor['count'] }}</td>
                            <td class="px-3 py-3">
                                @foreach($anchor['targets'] as $target)
                                    <span class="text-xs text-indigo-600 block truncate max-w-[200px]" title="{{ $target }}">{{ parse_url($target, PHP_URL_PATH) ?: '/' }}</span>
                                @endforeach
                                @if(count($anchor['targets']) < $anchor['count'])
                                    <span class="text-xs text-gray-400">+{{ $anchor['count'] - count($anchor['targets']) }} more</span>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3">
                                <span class="badge badge-neutral">{{ $anchor['type'] }}</span>
                            </td>
                            <td class="text-center px-3 py-3">
                                @php
                                    $assessColors = [
                                        'good' => 'badge-success',
                                        'generic' => 'badge-danger',
                                        'too_long' => 'badge-warning',
                                        'overused' => 'badge-warning',
                                    ];
                                @endphp
                                <span class="badge {{ $assessColors[$anchor['assessment']] ?? 'badge-neutral' }}">
                                    {{ str_replace('_', ' ', ucfirst($anchor['assessment'])) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
