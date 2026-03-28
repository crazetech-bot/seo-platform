@extends('layouts.app')

@section('title', 'GA4 Settings — ' . $project->name)

@section('content')
<div class="mb-6">
    <h1 class="page-title">GA4 Settings</h1>
    <p class="page-subtitle">{{ $project->domain }} — connect your Google Analytics 4 property</p>
</div>

<div class="max-w-2xl">
    <div class="card p-6">
        @if($error)
            <div class="mb-5 rounded-lg bg-rose-50 p-3.5 border border-rose-200/60">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <p class="text-sm font-medium text-rose-700">{{ $error }}</p>
                </div>
            </div>
        @endif

        @if($project->ga_property_id)
            <div class="mb-5 rounded-lg bg-emerald-50 p-3.5 border border-emerald-200/60">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <p class="text-sm font-medium text-emerald-700">Currently connected to property: <strong>{{ $project->ga_property_id }}</strong></p>
                </div>
            </div>
        @endif

        <h3 class="text-sm font-semibold text-gray-700 mb-1">Select GA4 Property</h3>
        <p class="text-xs text-gray-400 mb-4">Choose the GA4 property that corresponds to <strong>{{ $project->domain }}</strong>.</p>

        @if(count($properties) > 0)
            <form method="POST" action="{{ route('analytics.saveSettings', $project) }}">
                @csrf
                <div class="space-y-2 mb-5">
                    @foreach($properties as $prop)
                        <label class="flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition-all
                            {{ $project->ga_property_id === $prop['property_id'] ? 'border-indigo-300 bg-indigo-50/50' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50' }}">
                            <input type="radio" name="ga_property_id" value="{{ $prop['property_id'] }}"
                                   class="text-indigo-600 focus:ring-indigo-500"
                                   {{ $project->ga_property_id === $prop['property_id'] ? 'checked' : '' }}>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $prop['display_name'] }}</p>
                                <p class="text-xs text-gray-400">{{ $prop['account_name'] }} &middot; Property ID: {{ $prop['property_id'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="btn btn-primary">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Save & Connect
                    </button>
                    <a href="{{ route('analytics.index', $project) }}" class="btn btn-ghost">Cancel</a>
                </div>
            </form>
        @else
            <div class="empty-state">
                <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <h3 class="empty-state-title">No GA4 properties found</h3>
                <p class="empty-state-text">Make sure your Google account has access to a GA4 property, or enter the property ID manually below.</p>

                <form method="POST" action="{{ route('analytics.saveSettings', $project) }}" class="max-w-xs mx-auto">
                    @csrf
                    <div class="flex gap-2">
                        <input type="text" name="ga_property_id" placeholder="e.g. 123456789"
                               value="{{ old('ga_property_id', $project->ga_property_id) }}"
                               class="form-input flex-1">
                        <button type="submit" class="btn btn-primary">
                            Save
                        </button>
                    </div>
                    @error('ga_property_id')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </form>
            </div>
        @endif
    </div>

    {{-- Help Section --}}
    <div class="mt-4 card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">How to find your GA4 Property ID</h3>
        <ol class="space-y-2 text-sm text-gray-600">
            <li class="flex gap-2">
                <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-[10px] font-bold text-indigo-600">1</span>
                Go to <a href="https://analytics.google.com" target="_blank" class="text-indigo-600 hover:underline">Google Analytics</a>
            </li>
            <li class="flex gap-2">
                <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-[10px] font-bold text-indigo-600">2</span>
                Click <strong>Admin</strong> (gear icon) in the bottom-left
            </li>
            <li class="flex gap-2">
                <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-[10px] font-bold text-indigo-600">3</span>
                Under <strong>Property</strong>, click <strong>Property details</strong>
            </li>
            <li class="flex gap-2">
                <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-[10px] font-bold text-indigo-600">4</span>
                Copy the <strong>Property ID</strong> (numeric, e.g. 123456789)
            </li>
        </ol>
    </div>
</div>
@endsection
