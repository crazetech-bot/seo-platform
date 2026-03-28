@extends('layouts.app')
@section('content')
<div class="max-w-2xl mx-auto">
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back to projects</a>
            <h1 class="page-title">New Internal Link Project</h1>
            <p class="page-subtitle">Crawl your site to analyze its internal linking structure</p>
        </div>
    </div>

    <form method="POST" action="{{ route('internal-links.store') }}" class="card p-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="form-label">Project Name</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                   class="form-input"
                   placeholder="My Website Link Audit">
            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="domain" class="form-label">Domain URL</label>
            <input type="text" name="domain" id="domain" value="{{ old('domain') }}" required
                   class="form-input"
                   placeholder="example.com">
            <p class="text-xs text-gray-400 mt-1">Enter domain without https:// — we'll handle it automatically</p>
            @error('domain') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="max_depth" class="form-label">Crawl Depth</label>
                <select name="max_depth" id="max_depth" class="form-select">
                    <option value="1">1 level</option>
                    <option value="2">2 levels</option>
                    <option value="3" selected>3 levels (recommended)</option>
                    <option value="4">4 levels</option>
                    <option value="5">5 levels</option>
                </select>
            </div>
            <div>
                <label for="max_pages" class="form-label">Max Pages</label>
                <select name="max_pages" id="max_pages" class="form-select">
                    <option value="100">100 pages</option>
                    <option value="500" selected>500 pages</option>
                    <option value="1000">1,000 pages</option>
                </select>
            </div>
        </div>

        <div>
            <label for="exclude_patterns" class="form-label">Exclude URL Patterns <span class="text-gray-400">(optional)</span></label>
            <textarea name="exclude_patterns" id="exclude_patterns" rows="3"
                      class="form-input"
                      placeholder="/admin&#10;/wp-json&#10;/feed">{{ old('exclude_patterns') }}</textarea>
            <p class="text-xs text-gray-400 mt-1">One pattern per line. URLs containing these strings will be skipped.</p>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('internal-links.index') }}" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary">
                Start Crawl
            </button>
        </div>
    </form>
</div>
@endsection
