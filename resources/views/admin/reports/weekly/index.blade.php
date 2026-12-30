@extends('layouts.app', ['title' => 'Weekly reports'])

@section('content')
    <div class="mb-5">
        <p class="micro text-pine-700">Admin · Weekly reports</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Weekly reports</h1>
        <p class="mt-0.5 text-sm text-ink-soft">Weeks run Thursday &rarr; Wednesday. Generated automatically Wednesday at 20:00 (Asia/Kathmandu).</p>
    </div>

    <section class="card-dark print-plain p-5 sm:p-6">
        <div class="pointer-events-none absolute -right-16 -bottom-24 h-56 w-56 rounded-full border border-white/10"></div>
        <div class="relative">
            <p class="text-[11px] font-semibold tracking-[0.14em] text-pine-200/80 uppercase">Current week</p>
            <h2 class="mt-1 text-lg font-semibold text-white">{{ $currentStart->format('D, d M Y') }} &ndash; {{ $currentEnd->format('D, d M Y') }}</h2>
            @if ($currentReport)
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="num text-5xl leading-none font-semibold text-white">{{ $currentReport->total }}</span>
                    <span class="text-sm text-pine-200">patients</span>
                </div>
                <p class="mt-1.5 text-xs text-pine-200/80">Last updated {{ $currentReport->generated_at->format('D, d M Y g:i A') }}</p>
            @else
                <p class="mt-2 max-w-md text-sm text-pine-200">Not generated yet. It will appear automatically Wednesday at 20:00, or generate a snapshot now.</p>
            @endif
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @if ($currentReport)
                    <a href="{{ route('admin.reports.weekly.show', $currentReport) }}" class="btn btn-sun btn-sm">View report</a>
                @endif
                <form method="POST" action="{{ route('admin.reports.weekly.generate') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm {{ $currentReport ? 'bg-white/10 text-white ring-1 ring-white/15 ring-inset hover:bg-white/15' : 'bg-white text-pine-900 hover:bg-pine-50' }}">
                        {{ $currentReport ? 'Refresh current week' : 'Generate current week' }}
                    </button>
                </form>
            </div>
        </div>
    </section>

    <section class="card mt-4 p-4 sm:p-5">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-base font-semibold tracking-tight">Past weeks</h2>
            <span class="micro">{{ $reports->count() }} total</span>
        </div>

        @if ($reports->isEmpty())
            <p class="px-1 py-8 text-center text-sm text-ink-soft">No weekly reports yet. The first one is generated on Wednesday night.</p>
        @else
            <ul class="mt-1 divide-y divide-ink/5">
                @foreach ($reports as $weeklyReport)
                    <li>
                        <a href="{{ route('admin.reports.weekly.show', $weeklyReport) }}" class="flex items-center gap-3 rounded-2xl px-1 py-3 transition hover:bg-paper/70">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $weeklyReport->week_start->format('D, d M Y') }} &ndash; {{ $weeklyReport->week_end->format('D, d M Y') }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-soft/80">Generated {{ $weeklyReport->generated_at->format('D, d M Y g:i A') }} · {{ $weeklyReport->items_count }} staff</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="num text-2xl leading-none font-semibold">{{ $weeklyReport->total }}</p>
                                <p class="micro mt-1 text-[9px]">patients</p>
                            </div>
                            <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-ink-mute" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
