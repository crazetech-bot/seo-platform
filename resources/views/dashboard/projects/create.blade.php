<x-app-layout>
    <x-slot:title>Create Project - SEO Platform</x-slot:title>

    <div class="max-w-2xl mx-auto">
        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm -ml-2 mb-3">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Back to Dashboard
            </a>
            <h1 class="page-title">Create New Project</h1>
            <p class="page-subtitle mt-1">Set up a new website to track SEO performance</p>
        </div>

        <form method="POST" action="{{ route('projects.store') }}" class="card p-6 space-y-5">
            @csrf

            {{-- Project Name --}}
            <div>
                <label for="name" class="form-label text-sm">Project Name</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                       class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white transition-all"
                       placeholder="e.g., My Client Website">
                @error('name') <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1"><svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror
            </div>

            {{-- Domain --}}
            <div>
                <label for="domain" class="form-label text-sm">Domain</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                    </div>
                    <input type="text" name="domain" id="domain" value="{{ old('domain') }}" required
                           class="w-full rounded-lg border border-gray-200 bg-gray-50/50 pl-10 pr-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white transition-all"
                           placeholder="e.g., example.com">
                </div>
                @error('domain') <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1"><svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror
            </div>

            {{-- GSC Property --}}
            <div>
                <label for="gsc_property" class="form-label text-sm">
                    Google Search Console Property
                </label>
                @if(!empty($properties))
                    <select name="gsc_property" id="gsc_property"
                            class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white transition-all">
                        <option value="">-- Select a property --</option>
                        @foreach($properties as $prop)
                            <option value="{{ $prop['site_url'] }}" {{ old('gsc_property') == $prop['site_url'] ? 'selected' : '' }}>
                                {{ $prop['site_url'] }} ({{ $prop['permission_level'] }})
                            </option>
                        @endforeach
                    </select>
                @else
                    <input type="text" name="gsc_property" id="gsc_property" value="{{ old('gsc_property') }}"
                           class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white transition-all"
                           placeholder="e.g., sc-domain:example.com or https://example.com/">
                    <p class="mt-1.5 text-xs text-gray-400 flex items-center gap-1">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Connect your Google account to see available properties
                    </p>
                @endif
                @error('gsc_property') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- GA Property ID --}}
            <div>
                <label for="ga_property_id" class="form-label text-sm">
                    Google Analytics Property ID <span class="text-gray-400 font-normal">(optional)</span>
                </label>
                <input type="text" name="ga_property_id" id="ga_property_id" value="{{ old('ga_property_id') }}"
                       class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white transition-all"
                       placeholder="e.g., 123456789">
                @error('ga_property_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Description --}}
            <div>
                <label for="description" class="form-label text-sm">
                    Description <span class="text-gray-400 font-normal">(optional)</span>
                </label>
                <textarea name="description" id="description" rows="3"
                          class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white transition-all resize-none"
                          placeholder="Brief project description...">{{ old('description') }}</textarea>
                @error('description') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 pt-5 border-t border-gray-100">
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary px-6">
                    Create Project
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
