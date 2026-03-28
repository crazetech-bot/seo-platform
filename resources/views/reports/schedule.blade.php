@extends('layouts.app')

@section('title', 'Schedule — ' . $report->title)

@section('content')
<style>
    .rpt-freq-card { border: 1.5px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem 1.25rem; cursor: pointer; transition: all 0.2s ease; background: white; text-align: center; }
    .rpt-freq-card:hover { border-color: #c7d2fe; }
    .rpt-freq-card.selected { border-color: #818cf8; background: linear-gradient(135deg, #eef2ff, #f5f3ff); box-shadow: 0 0 0 3px rgba(129,140,248,0.12); }
    .rpt-freq-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; transition: all 0.2s ease; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Schedule Report</h1>
        <p class="page-subtitle">{{ $report->title }} — configure automated delivery</p>
    </div>
    <a href="{{ route('reports.show', $report) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Report
    </a>
</div>

<div class="max-w-2xl">
    <form method="POST" action="{{ route('reports.schedule.store', $report) }}"
          x-data="{ frequency: '{{ old('frequency', $schedule->frequency ?? 'weekly') }}' }">
        @csrf

        {{-- Frequency Selection --}}
        <div class="card p-6 mb-5">
            <div class="flex items-center gap-2.5 mb-5">
                <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50">
                    <svg class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-sm font-semibold text-gray-800">Delivery Frequency</h3>
            </div>

            <input type="hidden" name="frequency" x-model="frequency">

            <div class="grid grid-cols-3 gap-3">
                <div class="rpt-freq-card" :class="frequency === 'weekly' ? 'selected' : ''" @click="frequency = 'weekly'">
                    <div class="rpt-freq-icon" :class="frequency === 'weekly' ? 'bg-indigo-100' : 'bg-gray-50'">
                        <svg class="h-5 w-5" :class="frequency === 'weekly' ? 'text-indigo-600' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <p class="text-sm font-semibold" :class="frequency === 'weekly' ? 'text-indigo-700' : 'text-gray-700'">Weekly</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Every 7 days</p>
                </div>
                <div class="rpt-freq-card" :class="frequency === 'biweekly' ? 'selected' : ''" @click="frequency = 'biweekly'">
                    <div class="rpt-freq-icon" :class="frequency === 'biweekly' ? 'bg-indigo-100' : 'bg-gray-50'">
                        <svg class="h-5 w-5" :class="frequency === 'biweekly' ? 'text-indigo-600' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <p class="text-sm font-semibold" :class="frequency === 'biweekly' ? 'text-indigo-700' : 'text-gray-700'">Biweekly</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Every 14 days</p>
                </div>
                <div class="rpt-freq-card" :class="frequency === 'monthly' ? 'selected' : ''" @click="frequency = 'monthly'">
                    <div class="rpt-freq-icon" :class="frequency === 'monthly' ? 'bg-indigo-100' : 'bg-gray-50'">
                        <svg class="h-5 w-5" :class="frequency === 'monthly' ? 'text-indigo-600' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <p class="text-sm font-semibold" :class="frequency === 'monthly' ? 'text-indigo-700' : 'text-gray-700'">Monthly</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Once per month</p>
                </div>
            </div>
            @error('frequency') <p class="text-xs text-rose-600 mt-2">{{ $message }}</p> @enderror
        </div>

        {{-- Delivery Settings --}}
        <div class="card p-6 mb-5">
            <div class="flex items-center gap-2.5 mb-5">
                <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-50">
                    <svg class="h-4 w-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <h3 class="text-sm font-semibold text-gray-800">Delivery Settings</h3>
            </div>

            <div class="space-y-4">
                {{-- Day of Week --}}
                <div x-show="frequency === 'weekly' || frequency === 'biweekly'" x-transition>
                    <div class="form-group">
                        <label for="day_of_week" class="form-label">Day of Week</label>
                        <select name="day_of_week" id="day_of_week" class="form-select">
                            @foreach(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $i => $day)
                                <option value="{{ $i }}" {{ old('day_of_week', $schedule->day_of_week ?? 1) == $i ? 'selected' : '' }}>{{ $day }}</option>
                            @endforeach
                        </select>
                        @error('day_of_week') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Day of Month --}}
                <div x-show="frequency === 'monthly'" x-transition>
                    <div class="form-group">
                        <label for="day_of_month" class="form-label">Day of Month</label>
                        <select name="day_of_month" id="day_of_month" class="form-select">
                            @for($i = 1; $i <= 28; $i++)
                                <option value="{{ $i }}" {{ old('day_of_month', $schedule->day_of_month ?? 1) == $i ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                        @error('day_of_month') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Email Recipients --}}
                <div class="form-group">
                    <label for="email_recipients" class="form-label">Email Recipients <span class="text-rose-500">*</span></label>
                    <input type="text" name="email_recipients" id="email_recipients"
                           value="{{ old('email_recipients', $schedule ? implode(', ', $schedule->email_recipients ?? []) : auth()->user()->email) }}"
                           class="form-input" placeholder="email1@example.com, email2@example.com">
                    <p class="text-[11px] text-gray-400 mt-1.5">Separate multiple emails with commas</p>
                    @error('email_recipients') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Active Toggle --}}
                <div class="flex items-center justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <div>
                        <p class="text-sm font-medium text-gray-700">Enable schedule</p>
                        <p class="text-[11px] text-gray-400">Automatically generate and send reports</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="is_active" value="1" class="sr-only peer"
                               {{ old('is_active', $schedule->is_active ?? true) ? 'checked' : '' }}>
                        <div class="w-9 h-5 bg-gray-200 peer-focus:ring-2 peer-focus:ring-indigo-500/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                    </label>
                </div>
            </div>
        </div>

        {{-- Previous schedule info --}}
        @if($schedule && $schedule->last_sent_at)
        <div class="card p-4 mb-5 bg-gray-50/50">
            <div class="flex items-center gap-3">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-xs text-gray-500 space-y-0.5">
                    <p>Last sent: <strong class="text-gray-700">{{ $schedule->last_sent_at->format('M d, Y H:i') }}</strong></p>
                    @if($schedule->next_send_at)
                        <p>Next send: <strong class="text-gray-700">{{ $schedule->next_send_at->format('M d, Y H:i') }}</strong></p>
                    @endif
                </div>
            </div>
        </div>
        @endif

        {{-- Actions --}}
        <div class="flex items-center gap-3">
            <button type="submit" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                {{ $schedule ? 'Update Schedule' : 'Create Schedule' }}
            </button>
            <a href="{{ route('reports.show', $report) }}" class="btn btn-ghost">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
