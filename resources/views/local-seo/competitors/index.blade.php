@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">Local Competitors</h1>
            <p class="page-subtitle">{{ $competitors->count() }} competitors tracked</p>
        </div>
    </div>

    {{-- Add Competitor --}}
    <div class="card p-5 mb-6">
        <h2 class="text-sm font-semibold text-gray-900 mb-3">Add Competitor</h2>
        <form method="POST" action="{{ route('local-seo.competitors.store', $project) }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label class="form-label">Business Name *</label>
                <input type="text" name="business_name" required class="form-input w-56" placeholder="Competitor name">
            </div>
            <div>
                <label class="form-label">Website</label>
                <input type="url" name="website_url" class="form-input w-56" placeholder="https://...">
            </div>
            <div>
                <label class="form-label">Category</label>
                <input type="text" name="category" class="form-input w-44" placeholder="e.g. Plumber">
            </div>
            <button type="submit" class="btn btn-primary">Add Competitor</button>
        </form>
    </div>

    {{-- Competitors List --}}
    @if($competitors->count() > 0)
        <div class="card overflow-hidden mb-6">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Business</th>
                        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Category</th>
                        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Website</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Added</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($competitors as $comp)
                        <tr class="table-row">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $comp->business_name }}</td>
                            <td class="px-3 py-3 text-gray-500">{{ $comp->category ?: '-' }}</td>
                            <td class="px-3 py-3">
                                @if($comp->website_url)
                                    <a href="{{ $comp->website_url }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 text-xs truncate block max-w-xs">{{ $comp->website_url }}</a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3 text-xs text-gray-500">
                                {{ $comp->added_at ? \Carbon\Carbon::parse($comp->added_at)->diffForHumans() : '-' }}
                            </td>
                            <td class="text-center px-3 py-3">
                                <form method="POST" action="{{ route('local-seo.competitors.destroy', [$project, $comp]) }}" onsubmit="return confirm('Remove this competitor?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:text-red-800 font-medium">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- AI Gap Analysis --}}
    @if($gaps)
        <h2 class="text-lg font-semibold text-gray-900 mb-3">AI Gap Analysis</h2>
        <div class="card p-5">
            <div class="prose prose-sm max-w-none text-gray-700">
                {!! nl2br(e($gaps)) !!}
            </div>
        </div>
    @elseif($competitors->count() > 0)
        <div class="card p-8 text-center text-gray-400">
            <p>Gap analysis will be generated during the next audit run.</p>
        </div>
    @endif
</div>
@endsection
