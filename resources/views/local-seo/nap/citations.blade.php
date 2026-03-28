@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.nap', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; NAP Dashboard</a>
            <h1 class="page-title">Citations</h1>
        </div>
    </div>

    <div class="card p-3 mb-4">
        <form method="GET" class="flex gap-3">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="consistent" {{ request('status') === 'consistent' ? 'selected' : '' }}>Consistent</option>
                <option value="inconsistent" {{ request('status') === 'inconsistent' ? 'selected' : '' }}>Inconsistent</option>
                <option value="missing" {{ request('status') === 'missing' ? 'selected' : '' }}>Missing</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80">
                <tr>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Directory</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Name</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Address</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Phone</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Checked</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($citations as $citation)
                    @php
                        $statusColors = ['consistent' => 'badge-success', 'inconsistent' => 'badge-danger', 'missing' => 'badge-warning', 'unclaimed' => 'badge-info'];
                    @endphp
                    <tr class="table-row">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $citation->directory_name }}</p>
                            @if($citation->listing_url)
                                <a href="{{ $citation->listing_url }}" target="_blank" class="text-xs text-indigo-500 hover:text-indigo-700">View Listing</a>
                            @endif
                        </td>
                        <td class="text-center px-3 py-3">
                            <span class="badge {{ $statusColors[$citation->nap_status] ?? 'badge-neutral' }}">{{ ucfirst($citation->nap_status) }}</span>
                        </td>
                        <td class="text-center px-3 py-3">
                            @if($citation->nap_status === 'missing')
                                <span class="text-gray-300">-</span>
                            @elseif($citation->business_name && $citation->business_name === $project->business_name)
                                <svg class="w-5 h-5 text-emerald-500 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            @else
                                <svg class="w-5 h-5 text-red-400 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            @endif
                        </td>
                        <td class="text-center px-3 py-3">
                            @if($citation->nap_status === 'missing')
                                <span class="text-gray-300">-</span>
                            @elseif(!$citation->issues || !collect($citation->issues)->where('field', 'address')->count())
                                <svg class="w-5 h-5 text-emerald-500 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            @else
                                <svg class="w-5 h-5 text-red-400 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            @endif
                        </td>
                        <td class="text-center px-3 py-3">
                            @if($citation->nap_status === 'missing')
                                <span class="text-gray-300">-</span>
                            @elseif(!$citation->issues || !collect($citation->issues)->where('field', 'phone')->count())
                                <svg class="w-5 h-5 text-emerald-500 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            @else
                                <svg class="w-5 h-5 text-red-400 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            @endif
                        </td>
                        <td class="text-center px-3 py-3 text-xs text-gray-400">{{ $citation->last_checked_at?->diffForHumans() ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection