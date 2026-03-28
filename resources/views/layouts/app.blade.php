<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SEO Platform' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }

        /* Sidebar */
        .sidebar-link { transition: all 0.15s ease; }
        .sidebar-link:hover { background: rgba(255,255,255,0.06); }
        .sidebar-link.active { background: rgba(99,102,241,0.12); color: #a5b4fc; border-left: 3px solid #818cf8; margin-left: -3px; }

        /* Cards */
        .card { background: white; border-radius: 0.75rem; border: 1px solid #e5e7eb; transition: box-shadow 0.2s ease, border-color 0.2s ease; }
        .card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
        .card-header { padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9; }
        .card-header h2, .card-header h3 { font-size: 0.875rem; font-weight: 600; color: #374151; }
        .card-body { padding: 1.25rem; }

        /* Stat cards */
        .stat-card { background: white; border-radius: 0.75rem; border: 1px solid #e5e7eb; padding: 1.25rem; transition: box-shadow 0.2s ease; }
        .stat-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.04); }

        /* Badges */
        .badge { display: inline-flex; align-items: center; padding: 0.125rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; line-height: 1.5; }
        .badge-success { background: #ecfdf5; color: #047857; }
        .badge-warning { background: #fffbeb; color: #b45309; }
        .badge-danger { background: #fef2f2; color: #b91c1c; }
        .badge-info { background: #eff6ff; color: #1d4ed8; }
        .badge-neutral { background: #f3f4f6; color: #4b5563; }

        /* Buttons */
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.875rem; font-weight: 500; transition: all 0.15s ease; cursor: pointer; text-decoration: none; border: 1px solid transparent; line-height: 1.5; }
        .btn:focus-visible { outline: 2px solid #6366f1; outline-offset: 2px; }
        .btn-primary { background: #4f46e5; color: white; font-weight: 600; box-shadow: 0 1px 2px rgba(79,70,229,0.2); }
        .btn-primary:hover { background: #4338ca; box-shadow: 0 2px 8px rgba(79,70,229,0.3); }
        .btn-secondary { background: white; color: #374151; border-color: #d1d5db; }
        .btn-secondary:hover { background: #f9fafb; border-color: #9ca3af; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-ghost { background: transparent; color: #6b7280; }
        .btn-ghost:hover { background: #f3f4f6; color: #374151; }
        .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8125rem; }
        .btn-xs { padding: 0.25rem 0.5rem; font-size: 0.75rem; gap: 0.25rem; }
        .btn-icon { padding: 0.5rem; }

        /* Form inputs */
        .form-input { display: block; width: 100%; border-radius: 0.5rem; border: 1px solid #d1d5db; background: #f9fafb; padding: 0.5rem 0.75rem; font-size: 0.875rem; color: #111827; transition: border-color 0.15s, box-shadow 0.15s; }
        .form-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12); outline: none; background: white; }
        .form-input::placeholder { color: #9ca3af; }
        .form-select { display: block; border-radius: 0.5rem; border: 1px solid #d1d5db; background: #f9fafb; padding: 0.5rem 0.75rem; font-size: 0.875rem; color: #111827; transition: border-color 0.15s, box-shadow 0.15s; }
        .form-select:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12); outline: none; }
        .form-label { display: block; font-size: 0.6875rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem; }
        .form-group { margin-bottom: 1rem; }
        textarea.form-input { min-height: 5rem; resize: vertical; }

        /* Tables */
        .table-row { transition: background 0.1s ease; }
        .table-row:hover { background: #f8fafc; }
        .table-header { background: #f8fafc; border-bottom: 1px solid #e5e7eb; }
        .th { padding: 0.75rem 1rem; text-align: left; font-size: 0.6875rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; }
        .td { padding: 0.75rem 1rem; }

        /* Page header */
        .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
        .page-title { font-size: 1.25rem; font-weight: 700; color: #111827; line-height: 1.2; }
        .page-subtitle { font-size: 0.875rem; color: #6b7280; margin-top: 0.125rem; }

        /* Score gauge */
        .score-gauge { position: relative; display: inline-flex; align-items: center; justify-content: center; }

        /* Empty state */
        .empty-state { text-align: center; padding: 4rem 2rem; }
        .empty-state-icon { display: flex; align-items: center; justify-content: center; width: 3.5rem; height: 3.5rem; margin: 0 auto 1rem; border-radius: 1rem; background: #f3f4f6; }
        .empty-state-title { font-size: 0.9375rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem; }
        .empty-state-text { font-size: 0.875rem; color: #9ca3af; max-width: 24rem; margin: 0 auto 1.25rem; }

        /* Section divider for sidebar */
        .sidebar-section { padding: 1.25rem 0.75rem 0.375rem; font-size: 0.625rem; font-weight: 600; color: rgba(255,255,255,0.3); text-transform: uppercase; letter-spacing: 0.08em; }

        /* Animations */
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
        .animate-in { animation: fadeInUp 0.3s ease forwards; }
        .animate-fade { animation: fadeIn 0.2s ease forwards; }
        .animate-slide-down { animation: slideDown 0.2s ease forwards; }

        /* Tab navigation */
        .tab-nav { display: flex; align-items: center; gap: 0.25rem; overflow-x: auto; -ms-overflow-style: none; scrollbar-width: none; }
        .tab-nav::-webkit-scrollbar { display: none; }
        .tab-link { display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.75rem; border-radius: 0.5rem; font-size: 0.875rem; font-weight: 500; color: #6b7280; white-space: nowrap; transition: all 0.15s; text-decoration: none; }
        .tab-link:hover { color: #374151; background: #f3f4f6; }
        .tab-link.active { color: #4f46e5; background: #eef2ff; font-weight: 600; }

        /* Progress bar */
        .progress-bar { height: 0.375rem; background: #e5e7eb; border-radius: 9999px; overflow: hidden; }
        .progress-bar-fill { height: 100%; border-radius: 9999px; transition: width 0.5s ease; }

        /* Tooltip */
        [data-tooltip] { position: relative; }
        [data-tooltip]:hover::after { content: attr(data-tooltip); position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%); margin-bottom: 6px; padding: 4px 8px; background: #1f2937; color: white; font-size: 11px; border-radius: 4px; white-space: nowrap; z-index: 50; pointer-events: none; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #9ca3af; }

        /* Utilities */
        .text-tabular { font-variant-numeric: tabular-nums; }
        .truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .ring-focus:focus { outline: 2px solid #6366f1; outline-offset: 2px; }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-slate-50/50">
    <div class="min-h-full" x-data="{ sidebarOpen: false }">

        {{-- Sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-950 flex flex-col transform transition-transform duration-200 lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

            {{-- Brand --}}
            <div class="flex h-16 items-center gap-3 px-5 border-b border-white/[0.06]">
                <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 shadow-lg shadow-indigo-500/20">
                    <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
                <div>
                    <span class="text-white font-bold text-sm tracking-tight">SEO Platform</span>
                    <span class="block text-[10px] text-indigo-400/60 font-medium tracking-wider uppercase">Analytics Suite</span>
                </div>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 mt-4 px-3 space-y-0.5 overflow-y-auto pb-4 scrollbar-thin">
                <p class="sidebar-section">Overview</p>
                <a href="{{ route('dashboard') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('dashboard') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Dashboard
                </a>

                @if(isset($currentProject))
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Keyword Research</p>
                </div>
                <a href="{{ route('keywords.index', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('keywords.index') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    Keywords
                </a>
                <a href="{{ route('keywords.opportunities', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('keywords.opportunities') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Opportunities
                </a>
                <a href="{{ route('keyword-research.show', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('keyword-research.*') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
                    AI Research
                </a>

                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">On-Page SEO</p>
                </div>
                <a href="{{ route('projects.audits.crawls', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('projects.audits.crawls') || request()->routeIs('projects.audits.crawl-status') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    Site Audit
                </a>
                <a href="{{ route('projects.audits.index', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('projects.audits.index') || request()->routeIs('projects.audits.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Audit Results
                </a>
                <a href="{{ route('projects.audits.issues', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('projects.audits.issues') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Issues
                </a>
                <a href="{{ route('projects.audits.roadmap', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('projects.audits.roadmap') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    Roadmap
                </a>

                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Backlink Analysis</p>
                </div>
                <a href="{{ route('backlinks.index', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('backlinks.index') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    Overview
                </a>
                <a href="{{ route('backlinks.list', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('backlinks.list') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    All Backlinks
                </a>
                <a href="{{ route('backlinks.anchors', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('backlinks.anchors') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                    Anchor Texts
                </a>
                <a href="{{ route('backlinks.domains', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('backlinks.domains') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                    Referring Domains
                </a>

                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Search Console</p>
                </div>
                <a href="{{ route('search-console.performance', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('search-console.*') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                    Search Performance
                </a>

                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Analytics</p>
                </div>
                <a href="{{ route('analytics.snapshot', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('analytics.snapshot') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Reports Snapshot
                </a>
                <a href="{{ route('analytics.index', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('analytics.index') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    GA4 Dashboard
                </a>
                <a href="{{ route('analytics.settings', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('analytics.settings') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    GA4 Settings
                </a>

                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Rank Tracking</p>
                </div>
                <a href="{{ route('rankings.index', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('rankings.index') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('rankings.history', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('rankings.history') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Ranking History
                </a>
                <a href="{{ route('rankings.manage', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('rankings.manage') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Manage Keywords
                </a>

                {{-- Site Speed --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Site Speed</p>
                </div>
                <a href="{{ route('site-speed.index', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('site-speed.index') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('site-speed.pages', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('site-speed.pages') || request()->routeIs('site-speed.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z"/></svg>
                    Page Results
                </a>
                <a href="{{ route('site-speed.manage', $currentProject) }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('site-speed.manage') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Manage Pages
                </a>

                @endif

                {{-- Competitive Research --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Competitive Research</p>
                </div>
                <a href="{{ route('competitors.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('competitors.index') || request()->routeIs('competitors.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                    Overview
                </a>
                <a href="{{ route('competitors.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('competitors.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Project
                </a>

                {{-- Content Optimization --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Content Optimization</p>
                </div>
                <a href="{{ route('content.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('content.index') || request()->routeIs('content.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                    Overview
                </a>
                <a href="{{ route('content.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('content.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Project
                </a>

                {{-- Internal Linking --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Internal Linking</p>
                </div>
                <a href="{{ route('internal-links.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('internal-links.index') || request()->routeIs('internal-links.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    Overview
                </a>
                <a href="{{ route('internal-links.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('internal-links.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Project
                </a>

                {{-- Local SEO --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Local SEO</p>
                </div>
                <a href="{{ route('local-seo.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('local-seo.index') || request()->routeIs('local-seo.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Overview
                </a>
                <a href="{{ route('local-seo.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('local-seo.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Project
                </a>

                {{-- Schema Markup --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Schema Markup</p>
                </div>
                <a href="{{ route('schema.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('schema.index') || request()->routeIs('schema.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5"/></svg>
                    Overview
                </a>
                <a href="{{ route('schema.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('schema.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Project
                </a>

                {{-- Sitemap Analyzer --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Sitemap Analyzer</p>
                </div>
                <a href="{{ route('sitemaps.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('sitemaps.index') || request()->routeIs('sitemaps.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Overview
                </a>
                <a href="{{ route('sitemaps.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('sitemaps.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Analysis
                </a>

                {{-- Redirect Manager --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Redirect Manager</p>
                </div>
                <a href="{{ route('redirects.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('redirects.index') || request()->routeIs('redirects.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                    Overview
                </a>
                <a href="{{ route('redirects.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('redirects.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Project
                </a>

                {{-- Cannibalization Detector --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">Cannibalization</p>
                </div>
                <a href="{{ route('cannibalization.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('cannibalization.index') || request()->routeIs('cannibalization.show') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    Overview
                </a>
                <a href="{{ route('cannibalization.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('cannibalization.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Analysis
                </a>

                {{-- SEO Reports --}}
                <div class="pt-4 pb-0.5">
                    <p class="sidebar-section">SEO Reports</p>
                </div>
                <a href="{{ route('reports.index') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('reports.index') || request()->routeIs('reports.show') || request()->routeIs('reports.preview') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    All Reports
                </a>
                <a href="{{ route('reports.create') }}"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium {{ request()->routeIs('reports.create') ? 'active' : 'text-gray-400 hover:text-gray-200' }}">
                    <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Report
                </a>
            </nav>

            {{-- User info --}}
            <div class="flex-shrink-0 p-3 border-t border-white/[0.06]">
                <div class="flex items-center gap-3 px-2 py-2.5 rounded-xl hover:bg-white/[0.04] transition-colors">
                    @if(auth()->user()->avatar)
                        <img src="{{ auth()->user()->avatar }}" class="h-8 w-8 rounded-full ring-2 ring-white/10" alt="" referrerpolicy="no-referrer">
                    @else
                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-indigo-500/30 to-violet-500/30 flex items-center justify-center ring-1 ring-white/10">
                            <span class="text-xs font-semibold text-indigo-300">{{ substr(auth()->user()->name, 0, 1) }}</span>
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="text-[13px] font-medium text-gray-200 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-gray-500 truncate">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="p-1.5 rounded-lg text-gray-500 hover:text-gray-300 hover:bg-white/[0.06] transition-colors" title="Sign out">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main content --}}
        <div class="lg:pl-64">
            {{-- Top bar --}}
            <div class="sticky top-0 z-40 flex h-14 items-center gap-4 border-b border-gray-200/80 bg-white/80 backdrop-blur-xl px-4 lg:px-8">
                <button @click="sidebarOpen = !sidebarOpen" class="text-gray-400 hover:text-gray-600 lg:hidden -ml-1">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                @if(isset($currentProject))
                    <nav class="hidden lg:flex items-center gap-1.5 text-sm">
                        <a href="{{ route('dashboard') }}" class="text-gray-400 hover:text-gray-600 transition-colors">Projects</a>
                        <svg class="h-3.5 w-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <span class="text-gray-700 font-medium">{{ $currentProject->name }}</span>
                        <span class="inline-flex items-center ml-1 px-2 py-0.5 rounded-md bg-gray-100 text-[11px] text-gray-500 font-mono">{{ $currentProject->domain }}</span>
                    </nav>
                @endif
                <div class="flex-1"></div>
                <div class="flex items-center gap-3">
                    <span class="hidden lg:inline-flex items-center gap-1.5 text-xs text-gray-400 font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        Online
                    </span>
                </div>
            </div>

            <main class="py-6 px-4 sm:px-6 lg:px-8 max-w-[1400px] mx-auto">
                {{-- Flash messages --}}
                @if(session('success'))
                    <div class="mb-5 rounded-lg bg-emerald-50 p-3.5 border border-emerald-200/60 animate-in" x-data="{ show: true }" x-show="show" x-transition>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <p class="text-sm font-medium text-emerald-700">{{ session('success') }}</p>
                            </div>
                            <button @click="show = false" class="text-emerald-400 hover:text-emerald-600">&times;</button>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 rounded-lg bg-rose-50 p-3.5 border border-rose-200/60 animate-in">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            <p class="text-sm font-medium text-rose-700">{{ session('error') }}</p>
                        </div>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="mb-5 rounded-lg bg-amber-50 p-3.5 border border-amber-200/60 animate-in">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
                            <p class="text-sm font-medium text-amber-700">{{ session('warning') }}</p>
                        </div>
                    </div>
                @endif

                @hasSection('content')
                    @yield('content')
                @else
                    {{ $slot }}
                @endif
            </main>
        </div>
    </div>

    {{-- Overlay for mobile sidebar --}}
    <div x-show="sidebarOpen" @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-gray-900/60 backdrop-blur-sm lg:hidden" x-transition.opacity></div>

    @stack('scripts')
</body>
</html>
