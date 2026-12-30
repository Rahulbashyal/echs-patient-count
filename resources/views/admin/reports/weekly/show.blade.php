@extends('layouts.app', ['title' => 'Weekly report'])

@section('content')
    @php
        $maxTotal = max((int) $report->items->max('total'), 1);
        $daysTotal = (int) $report->items->sum('days_counted');
    @endphp

    <div class="no-print">
        <p class="micro text-pine-700">Admin · Weekly report</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $report->week_start->format('D, d M Y') }} &ndash; {{ $report->week_end->format('D, d M Y') }}</h1>
        <p class="mt-0.5 text-sm text-ink-soft">Thursday &rarr; Wednesday · generated {{ $report->generated_at->format('D, d M Y g:i A') }}</p>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.reports.weekly.index') }}" class="btn btn-ghost btn-sm h-10">
                <x-icon name="chevron-left" class="h-4 w-4" /> Weekly reports
            </a>
            <div class="ml-auto flex items-center gap-2">
                <a href="{{ route('admin.reports.weekly.csv', $report) }}" class="btn btn-ghost btn-sm h-10">
                    <x-icon name="download" class="h-4 w-4" /> CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm h-10">
                    <x-icon name="printer" class="h-4 w-4" /> Print
                </button>
            </div>
        </div>
    </div>

    <div class="mt-5 mb-4 hidden print:block">
        <h1 class="text-xl font-semibold text-slate-900">ECHS Polyclinic — Weekly Patient Count Report</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $report->week_start->format('D, d M Y') }} to {{ $report->week_end->format('D, d M Y') }}</p>
    </div>

    <div class="mt-5 grid gap-3 lg:grid-cols-3">
        <section class="card-dark print-plain p-5 sm:p-6">
            <div class="pointer-events-none absolute -top-16 -right-14 h-48 w-48 rounded-full border border-white/10"></div>
            <div class="relative">
                <p class="text-sm font-medium text-pine-100">Total patients treated</p>
                <p class="num count-pop mt-2 text-6xl leading-none font-semibold text-white">{{ $report->total }}</p>
                <p class="mt-2 text-xs text-pine-200/80">{{ $report->items->count() }} staff · {{ $daysTotal }} staff-days counted</p>
            </div>
        </section>

        <section class="card p-5 sm:p-6 lg:col-span-2">
            <p class="micro">Department subtotals</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse ($departmentTotals as $department => $total)
                    <span class="inline-flex items-center gap-2 rounded-full bg-paper px-3.5 py-1.5 text-sm text-ink-soft">
                        {{ $department ?: 'General' }}
                        <span class="num font-semibold text-ink">{{ $total }}</span>
                    </span>
                @empty
                    <span class="text-sm text-ink-soft">No counts in this week.</span>
                @endforelse
            </div>
        </section>
    </div>

    <section class="card print-plain mt-4 p-4 sm:p-5">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-base font-semibold tracking-tight">Individual counts</h2>
            <span class="micro">Ranked</span>
        </div>

        @if ($report->items->isEmpty())
            <p class="px-1 py-8 text-center text-sm text-ink-soft">No counts recorded for this week.</p>
        @else
            <ol class="mt-1 divide-y divide-ink/5">
                @foreach ($report->items as $index => $item)
                    <li class="py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="w-5 shrink-0 text-center text-xs font-semibold text-ink-mute tabular-nums">{{ $index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $item->user_name }}</p>
                                <p class="truncate text-[11px] text-ink-soft/80">{{ $item->department ?: 'General' }} · {{ $item->days_counted }} {{ \Illuminate\Support\Str::plural('day', $item->days_counted) }} counted</p>
                            </div>
                            <p class="num shrink-0 text-2xl leading-none font-semibold">{{ $item->total }}</p>
                        </div>
                        <div class="mt-2.5 ml-8 h-1.5 overflow-hidden rounded-full bg-paper">
                            <div class="h-full rounded-full bg-pine-500" style="width: {{ $item->total > 0 ? max(4, (int) round($item->total / $maxTotal * 100)) : 0 }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-2 flex items-center justify-between gap-3 rounded-2xl bg-pine-50 px-4 py-3 ring-1 ring-inset ring-pine-600/10">
                <span class="text-sm font-semibold text-pine-900">Total patients treated</span>
                <span class="num text-2xl font-semibold text-pine-900">{{ $report->total }}</span>
            </div>
        @endif
    </section>

    <p class="mt-4 px-1 text-xs leading-relaxed text-ink-mute">
        Counts submitted, auto-submitted, and days kept open for more time are included. Absent, not-submitted, and holiday days are excluded.
    </p>
@endsection
