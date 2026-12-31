@extends('layouts.app', ['title' => 'Daily report'])

@section('content')
    @php
        $dateParam = $date->toDateString();
        $todayString = $today->toDateString();
        $prev = $date->subDay()->toDateString();
        $next = $date->addDay()->toDateString();
        $counts = $overview['counts'];
    @endphp

    <div class="no-print">
        <p class="micro text-pine-700">Admin · Daily report</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $date->format('l, j F Y') }}</h1>
        <p class="mt-0.5 text-sm text-ink-soft">
            @if ($overview['isHoliday'])
                Holiday — no counts are expected.
            @elseif ($overview['isWeekend'])
                Weekend — the clinic is closed.
            @else
                Workday · 08:30–17:30 (Asia/Kathmandu)
            @endif
        </p>

        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
            <div class="flex min-w-0 items-center gap-1.5 sm:flex-none">
                <a href="{{ route('admin.reports.daily', ['date' => $prev]) }}" aria-label="Previous day" class="icon-btn btn-ghost">
                    <x-icon name="chevron-left" class="h-5 w-5" />
                </a>
                <form method="GET" action="{{ route('admin.reports.daily') }}" class="min-w-0 flex-1 sm:w-44 sm:flex-none">
                    <label for="date-nav" class="sr-only">Pick a date</label>
                    <input id="date-nav" type="date" name="date" value="{{ $dateParam }}" max="{{ $todayString }}" onchange="this.form.submit()"
                           class="h-10 w-full rounded-full bg-white px-4 text-center text-sm font-semibold text-ink ring-1 ring-inset ring-ink/10 focus:ring-2 focus:ring-pine-600 focus:outline-none">
                </form>
                @if ($date->lt($today))
                    <a href="{{ route('admin.reports.daily', ['date' => $next]) }}" aria-label="Next day" class="icon-btn btn-ghost">
                        <x-icon name="chevron-right" class="h-5 w-5" />
                    </a>
                @else
                    <span class="icon-btn bg-white/50 text-ink-mute/50 ring-1 ring-inset ring-ink/5" aria-hidden="true">
                        <x-icon name="chevron-right" class="h-5 w-5" />
                    </span>
                @endif
            </div>
            <div class="flex items-center justify-end gap-2 sm:ml-auto">
                <a href="{{ route('admin.reports.daily.csv', ['date' => $dateParam]) }}" class="btn btn-ghost btn-sm h-10">
                    <x-icon name="download" class="h-4 w-4" /> CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm h-10">
                    <x-icon name="printer" class="h-4 w-4" /> Print
                </button>
            </div>
        </div>
    </div>

    <div class="mt-5 mb-4 hidden print:block">
        <h1 class="text-xl font-semibold text-slate-900">ECHS Polyclinic — Daily Patient Count Report</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $date->format('l, j F Y') }}</p>
    </div>

    <section class="card-dark print-plain p-5 sm:p-6">
        <div class="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full border border-white/10"></div>
        <div class="relative">
            <p class="text-sm font-medium text-pine-100">Patients treated</p>
            <p class="num count-pop mt-2 text-6xl leading-none font-semibold text-white sm:text-7xl">{{ $overview['total'] }}</p>
            <p class="mt-1.5 text-xs text-pine-200/80">{{ $overview['staffCount'] }} staff</p>

            <dl class="mt-5 grid grid-cols-3 gap-2">
                <div class="rounded-2xl bg-white/[0.06] px-2.5 py-2.5 ring-1 ring-inset ring-white/10">
                    <dt class="text-[10px] font-semibold tracking-[0.1em] text-pine-200 uppercase">Submitted</dt>
                    <dd class="mt-1 text-xl font-semibold text-white tabular-nums">{{ $counts['submitted'] }}<span class="text-sm font-medium text-pine-200">/{{ $overview['staffCount'] }}</span></dd>
                </div>
                <div class="rounded-2xl bg-white/[0.06] px-2.5 py-2.5 ring-1 ring-inset ring-white/10">
                    <dt class="text-[10px] font-semibold tracking-[0.1em] text-pine-200 uppercase">Not submitted</dt>
                    <dd class="mt-1 text-xl font-semibold tabular-nums {{ $counts['not_submitted'] > 0 ? 'text-rose-200' : 'text-white' }}">{{ $counts['not_submitted'] }}</dd>
                </div>
                <div class="rounded-2xl bg-white/[0.06] px-2.5 py-2.5 ring-1 ring-inset ring-white/10">
                    <dt class="text-[10px] font-semibold tracking-[0.1em] text-pine-200 uppercase">Absent</dt>
                    <dd class="mt-1 text-xl font-semibold text-white tabular-nums">{{ $counts['absent'] }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @if (! empty($overview['departments']))
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach (\App\Models\User::DEPARTMENTS as $label)
                @if (array_key_exists($label, $overview['departments']))
                    <span class="inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-ink-soft ring-1 ring-inset ring-ink/5">
                        {{ $label }}
                        <span class="num font-semibold text-ink">{{ $overview['departments'][$label] }}</span>
                    </span>
                @endif
            @endforeach
        </div>
    @endif

    @if (! empty($overview['breakdown']['diseases']))
        <section class="card print-plain mt-4 p-4 sm:p-5">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-base font-semibold tracking-tight">By disease</h2>
                @if ($overview['breakdown']['referred'] > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sun-soft px-3 py-1 text-xs font-semibold text-pine-900">
                        {{ $overview['breakdown']['referred'] }} referred (counted as patients)
                    </span>
                @endif
            </div>
            <ul class="mt-2 divide-y divide-ink/5">
                @foreach ($overview['breakdown']['diseases'] as $name => $count)
                    <li class="flex items-center justify-between gap-3 px-1 py-2.5 text-sm">
                        <span class="min-w-0 truncate font-medium">{{ $name }}</span>
                        <span class="num shrink-0 text-lg font-semibold">{{ $count }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card print-plain mt-4 p-4 sm:p-5">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-base font-semibold tracking-tight">Staff ledger</h2>
            <span class="micro">{{ $overview['staffCount'] }} staff</span>
        </div>

        <ul class="mt-1 divide-y divide-ink/5">
            @forelse ($overview['cards'] as $card)
                @php
                    $staffUser = $card['user'];
                    $report = $card['report'];
                    $counted = in_array($card['status'], ['submitted', 'extended', 'open'], true);
                @endphp
                <li class="flex items-start gap-3 py-3.5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-pine-800 text-[11px] font-semibold text-white">{{ $staffUser->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $staffUser->name }}</p>
                        <p class="truncate text-[11px] text-ink-soft/80">{{ $staffUser->designation ?? '—' }} · {{ $staffUser->departmentLabel() }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <x-status-badge :status="$card['status']" />
                            @if ($report?->submitted_at)
                                <span class="text-[11px] text-ink-mute">{{ $report->submitted_at->format('g:i A') }}</span>
                            @endif
                            @if ($report?->closedBy)
                                <span class="text-[11px] text-ink-mute">· {{ $report->closedBy->name }}</span>
                            @endif
                        </div>
                        @if ($report?->note)
                            <p class="mt-1 text-[11px] text-ink-mute">{{ $report->note }}</p>
                        @endif
                    </div>
                    <p class="num shrink-0 text-2xl leading-none font-semibold {{ $counted ? '' : 'text-ink/20' }}">{{ $counted ? $card['total'] : 0 }}</p>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-ink-soft">No staff accounts yet.</li>
            @endforelse
        </ul>

        @if ($overview['staffCount'] > 0)
            <div class="mt-2 flex items-center justify-between gap-3 rounded-2xl bg-pine-50 px-4 py-3 ring-1 ring-inset ring-pine-600/10">
                <span class="text-sm font-semibold text-pine-900">Total patients treated</span>
                <span class="num text-2xl font-semibold text-pine-900">{{ $overview['total'] }}</span>
            </div>
        @endif
    </section>

    <p class="mt-4 px-1 text-xs leading-relaxed text-ink-mute">
        Totals include submitted counts, days kept open for more time, and live counts from an in-progress workday. Absent and holiday days are excluded.
    </p>
@endsection
