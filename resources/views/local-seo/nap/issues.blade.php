@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.nap', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; NAP Dashboard</a>
            <h1 class="page-title">NAP Issues</h1>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($issues as $issue)
            @php $sevColors = ['critical' => 'border-red-400 bg-red-50', 'warning' => 'border-amber-400 bg-amber-50', 'info' => 'border-blue-400 bg-blue-50']; @endphp
            <div class="card p-4 border-l-4 {{ $sevColors[$issue->severity] ?? '' }}">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="badge {{ $issue->severity === 'critical' ? 'badge-danger' : ($issue->severity === 'warning' ? 'badge-warning' : 'badge-info') }}">{{ ucfirst($issue->severity) }}</span>
                            <span class="text-sm font-medium text-gray-900">{{ $issue->directory_name }}</span>
                            <span class="badge badge-neutral">{{ ucfirst($issue->field_type) }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-4 mt-2 text-sm">
                            <div>
                                <p class="text-xs text-gray-500">Our Value (Canonical)</p>
                                <p class="font-medium text-emerald-700 bg-emerald-50 px-2 py-1 rounded mt-0.5">{{ $issue->our_value ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Found Value</p>
                                <p class="font-medium text-red-700 bg-red-50 px-2 py-1 rounded mt-0.5">{{ $issue->found_value ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('local-seo.nap.fix', [$project, $issue]) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-xs badge-success">Mark Fixed</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card p-8 text-center text-gray-400">No NAP issues found.</div>
        @endforelse
    </div>
</div>
@endsection