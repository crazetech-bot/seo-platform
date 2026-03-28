@extends('layouts.app')
@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('schema.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back to projects</a>
        <h1 class="page-title mt-2">New Schema Project</h1>
        <p class="page-subtitle">Scan your site to detect and validate structured data markup</p>
    </div>

    <form method="POST" action="{{ route('schema.store') }}" class="card p-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="form-label">Project Name</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                   class="form-input"
                   placeholder="My Website Schema Audit">
            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="domain" class="form-label">Domain URL</label>
            <input type="text" name="domain" id="domain" value="{{ old('domain') }}" required
                   class="form-input"
                   placeholder="example.com">
            <p class="text-xs text-gray-400 mt-1">Enter domain without https:// &mdash; we'll handle it automatically</p>
            @error('domain') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Business Information --}}
        <div class="border-t border-gray-200 pt-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-1">Business Information <span class="font-normal text-gray-400">(optional)</span></h3>
            <p class="text-xs text-gray-400 mb-4">Used for auto-filling schema templates</p>

            <div class="space-y-4">
                <div>
                    <label for="business_name" class="form-label">Business Name</label>
                    <input type="text" name="business_name" id="business_name" value="{{ old('business_name') }}"
                           class="form-input"
                           placeholder="Acme Inc.">
                    @error('business_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="business_address" class="form-label">Business Address</label>
                    <textarea name="business_address" id="business_address" rows="2"
                              class="form-input"
                              placeholder="123 Main St, Suite 100&#10;New York, NY 10001">{{ old('business_address') }}</textarea>
                    @error('business_address') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="business_phone" class="form-label">Business Phone</label>
                    <input type="text" name="business_phone" id="business_phone" value="{{ old('business_phone') }}"
                           class="form-input"
                           placeholder="+1 (555) 123-4567">
                    @error('business_phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="logo_url" class="form-label">Logo URL</label>
                    <input type="text" name="logo_url" id="logo_url" value="{{ old('logo_url') }}"
                           class="form-input"
                           placeholder="https://example.com/logo.png">
                    @error('logo_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="site_name" class="form-label">Site Name</label>
                    <input type="text" name="site_name" id="site_name" value="{{ old('site_name') }}"
                           class="form-input"
                           placeholder="Acme Website">
                    @error('site_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('schema.index') }}" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary">
                Start Scan
            </button>
        </div>
    </form>
</div>
@endsection
