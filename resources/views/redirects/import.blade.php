@extends('layouts.app')
@section('title', 'Import — ' . $redirect->name)

@section('content')
    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('redirects.index') }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                All Projects
            </a>
            <h1 class="page-title">{{ $redirect->name }}</h1>
            <p class="page-subtitle">{{ $redirect->domain }}</p>
        </div>
    </div>

    {{-- Sub-navigation --}}
    <div class="tab-nav mb-6 border-b border-gray-200 pb-px">
        <a href="{{ route('redirects.show', $redirect) }}" class="tab-link">Overview</a>
        <a href="{{ route('redirects.rules', $redirect) }}" class="tab-link">Rules</a>
        <a href="{{ route('redirects.chains', $redirect) }}" class="tab-link">Chains</a>
        <a href="{{ route('redirects.import', $redirect) }}" class="tab-link active">Import</a>
        <a href="{{ route('redirects.monitors', $redirect) }}" class="tab-link">Monitors</a>
    </div>

    <div class="max-w-2xl">
        {{-- Upload Form --}}
        <div class="card p-6 mb-6">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Import Redirect Rules from CSV</h3>
            <form method="POST" action="{{ route('redirects.import.run', $redirect) }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group mb-4">
                    <label for="csv_file" class="form-label">CSV File</label>
                    <input type="file" name="csv_file" id="csv_file" accept=".csv,.txt" required
                           class="form-input file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @error('csv_file') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    <p class="text-xs text-gray-400 mt-1">Maximum file size: 10MB. Supported formats: .csv, .txt</p>
                </div>
                <button type="submit" class="btn btn-primary">
                    Import CSV
                </button>
            </form>
        </div>

        {{-- Format Instructions --}}
        <div class="card p-5 mb-6 bg-blue-50/50 border-blue-100">
            <div class="flex gap-3">
                <svg class="h-5 w-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-xs text-blue-700 space-y-2">
                    <p class="font-medium">CSV Format Requirements:</p>
                    <p>Your CSV file must include the following columns in the header row:</p>
                    <ul class="list-disc list-inside space-y-1 ml-2">
                        <li><strong>source_url</strong> (required) - The URL that redirects</li>
                        <li><strong>target_url</strong> (required) - The destination URL</li>
                        <li><strong>status_code</strong> (optional) - 301, 302, 307, or 308. Defaults to 301</li>
                    </ul>
                    <p class="mt-2">If a source URL already exists, the target and status code will be updated.</p>
                </div>
            </div>
        </div>

        {{-- Download Template --}}
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-900 mb-3">Download Template</h3>
            <p class="text-xs text-gray-500 mb-3">Use this template to prepare your redirect rules for import.</p>
            <a href="data:text/csv;charset=utf-8,source_url,target_url,status_code%0Ahttps://example.com/old-page,https://example.com/new-page,301%0Ahttps://example.com/another-old,https://example.com/another-new,302"
               download="redirect-template.csv"
               class="btn btn-secondary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12M12 16.5V3"/></svg>
                Download CSV Template
            </a>
        </div>
    </div>
@endsection
