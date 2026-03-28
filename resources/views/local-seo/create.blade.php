@extends('layouts.app')
@section('content')
<div class="max-w-2xl mx-auto">
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Local SEO Projects</a>
            <h1 class="page-title">New Local SEO Project</h1>
            <p class="page-subtitle">Set up your business information for local SEO tracking</p>
        </div>
    </div>

    <form method="POST" action="{{ route('local-seo.store') }}" class="card p-6 space-y-5">
        @csrf

        <div>
            <label class="form-label">Project Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required
                   class="form-input"
                   placeholder="My Business Local SEO">
            @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Business Name <span class="text-red-500">*</span></label>
            <input type="text" name="business_name" value="{{ old('business_name') }}" required
                   class="form-input"
                   placeholder="Acme Plumbing Services">
            <p class="text-xs text-gray-400 mt-1">This is your canonical business name (source of truth for NAP checks)</p>
            @error('business_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Primary Category</label>
            <input type="text" name="primary_category" value="{{ old('primary_category') }}"
                   class="form-input"
                   placeholder="Plumber, Dentist, Restaurant...">
            @error('primary_category') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Website URL</label>
            <input type="url" name="website_url" value="{{ old('website_url') }}"
                   class="form-input"
                   placeholder="https://www.example.com">
            @error('website_url') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="form-label">Phone</label>
                <input type="text" name="primary_phone" value="{{ old('primary_phone') }}"
                       class="form-input"
                       placeholder="+1-555-123-4567">
                @error('primary_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Country</label>
                <select name="primary_country" class="form-select">
                    <option value="US" {{ old('primary_country', 'US') === 'US' ? 'selected' : '' }}>United States</option>
                    <option value="GB" {{ old('primary_country') === 'GB' ? 'selected' : '' }}>United Kingdom</option>
                    <option value="CA" {{ old('primary_country') === 'CA' ? 'selected' : '' }}>Canada</option>
                    <option value="AU" {{ old('primary_country') === 'AU' ? 'selected' : '' }}>Australia</option>
                    <option value="MY" {{ old('primary_country') === 'MY' ? 'selected' : '' }}>Malaysia</option>
                    <option value="SG" {{ old('primary_country') === 'SG' ? 'selected' : '' }}>Singapore</option>
                    <option value="IN" {{ old('primary_country') === 'IN' ? 'selected' : '' }}>India</option>
                </select>
            </div>
        </div>

        <div>
            <label class="form-label">Street Address</label>
            <input type="text" name="primary_address" value="{{ old('primary_address') }}"
                   class="form-input"
                   placeholder="123 Main Street, Suite 100">
            @error('primary_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-3 gap-4">
            <div>
                <label class="form-label">City</label>
                <input type="text" name="primary_city" value="{{ old('primary_city') }}"
                       class="form-input">
                @error('primary_city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">State / Province</label>
                <input type="text" name="primary_state" value="{{ old('primary_state') }}"
                       class="form-input">
                @error('primary_state') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">ZIP / Postal</label>
                <input type="text" name="primary_zip" value="{{ old('primary_zip') }}"
                       class="form-input">
                @error('primary_zip') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <p class="text-sm text-blue-800 font-medium">Canonical NAP (Source of Truth)</p>
            <p class="text-xs text-blue-600 mt-1">The business name, address, and phone entered above will be used as the canonical NAP. All directory citations will be compared against these values.</p>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('local-seo.index') }}" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary">
                Create Project
            </button>
        </div>
    </form>
</div>
@endsection
