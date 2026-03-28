@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">GBP Profile</h1>
        </div>
    </div>

    @if(!$gbp)
        <div class="card p-8 text-center">
            <p class="text-gray-500">No Google Business Profile linked. Sync your GBP data to see profile information.</p>
            <form method="POST" action="{{ route('local-seo.gbp.refresh', $project) }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-primary">Sync GBP</button>
            </form>
        </div>
    @else
        {{-- Header --}}
        <div class="card p-5 mb-4">
            <div class="flex items-center gap-3 mb-4">
                <h2 class="text-lg font-bold text-gray-900">{{ $gbp->business_name }}</h2>
                @if($gbp->is_verified)
                    <span class="badge badge-success">
                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        Verified
                    </span>
                @else
                    <span class="badge badge-danger">Unverified</span>
                @endif
                @if($gbp->is_suspended)
                    <span class="badge badge-danger">Suspended</span>
                @endif
            </div>
            <p class="text-sm text-gray-500">Last synced: {{ $gbp->last_synced_at ? $gbp->last_synced_at->diffForHumans() : 'Never' }}</p>
        </div>

        {{-- Completeness --}}
        <div class="card p-5 mb-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-3">Profile Completeness</h3>
            <div class="flex items-center gap-3 mb-3">
                <div class="flex-1 bg-gray-200 rounded-full h-3">
                    <div class="h-3 rounded-full {{ $gbp->completeness_score >= 80 ? 'bg-emerald-500' : ($gbp->completeness_score >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $gbp->completeness_score }}%"></div>
                </div>
                <span class="text-sm font-bold text-gray-700">{{ $gbp->completeness_score }}%</span>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                @php
                    $fields = [
                        'Business Name' => !empty($gbp->business_name),
                        'Address' => !empty($gbp->address),
                        'Phone' => !empty($gbp->phone),
                        'Website' => !empty($gbp->website),
                        'Hours' => !empty($gbp->hours),
                        'Description' => !empty($gbp->description),
                        'Category' => !empty($gbp->category),
                        'Photos (10+)' => $gbp->photos_count >= 10,
                        'Attributes' => !empty($gbp->attributes),
                    ];
                @endphp
                @foreach($fields as $label => $complete)
                    <div class="flex items-center gap-1.5 text-sm">
                        @if($complete)
                            <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        @else
                            <svg class="w-4 h-4 text-red-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        @endif
                        <span class="{{ $complete ? 'text-gray-700' : 'text-gray-400' }}">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Business Info --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Business Information</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Category</dt><dd class="text-gray-900 font-medium">{{ $gbp->category ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Address</dt><dd class="text-gray-900 text-right max-w-[60%]">{{ $gbp->address ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Phone</dt><dd class="text-gray-900 font-medium">{{ $gbp->phone ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Website</dt><dd class="text-indigo-600 truncate max-w-[60%]">{{ $gbp->website ?? '-' }}</dd></div>
                </dl>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Review Summary</h3>
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-3xl font-bold text-amber-500">{{ $gbp->avg_rating }}</span>
                    <div>
                        <div class="flex gap-0.5">
                            @for($i = 1; $i <= 5; $i++)
                                <svg class="w-4 h-4 {{ $i <= round($gbp->avg_rating) ? 'text-amber-400' : 'text-gray-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                            @endfor
                        </div>
                        <p class="text-xs text-gray-500">{{ $gbp->total_reviews }} reviews</p>
                    </div>
                </div>
                <a href="{{ route('local-seo.gbp.reviews', $project) }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Manage Reviews &rarr;</a>
            </div>
        </div>

        @if($gbp->description)
            <div class="card p-5 mt-4">
                <h3 class="text-sm font-semibold text-gray-900 mb-2">Description</h3>
                <p class="text-sm text-gray-600">{{ $gbp->description }}</p>
            </div>
        @endif

        @if($gbp->hours)
            <div class="card p-5 mt-4">
                <h3 class="text-sm font-semibold text-gray-900 mb-2">Business Hours</h3>
                <div class="grid grid-cols-7 gap-2 text-center text-xs">
                    @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                        <div class="p-2 bg-gray-50 rounded">
                            <p class="font-medium text-gray-700">{{ substr($day, 0, 3) }}</p>
                            <p class="text-gray-500 mt-1">{{ $gbp->hours[$day] ?? 'Closed' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>
@endsection