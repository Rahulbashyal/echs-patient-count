@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    @php
        $dateParam = $date->toDateString();
        $todayString = $today->toDateString();
        $prev = $date->subDay()->toDateString();
        $next = $date->addDay()->toDateString();
        $counts = $overview['counts'];
        $dailyLink = route('admin.reports.daily', ['date' => $dateParam]);
        $progress = $overview['staffCount'] > 0 ? (int) round($counts['submitted'] / $overview['staffCount'] * 100) : 0;
    @endphp

    <p class="micro mb-2 text-pine-700">Admin · Daily report</p>

    <div class="mb-5 flex items-center gap-2">
        <a href="{{ route('admin.dashboard', ['date' => $prev]) }}" aria-label="Previous day" class="icon-btn btn-ghost">
            <x-icon name="chevron-left" class="h-5 w-5" />
        </a>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="min-w-0 flex-1">
            <label for="date-nav" class="sr-only">Pick a date</label>
            <input id="date-nav" type="date" name="date" value="{{ $dateParam }}" max="{{ $todayString }}" onchange="this.form.submit()"
                   class="h-11 w-full rounded-full bg-white px-4 text-center text-sm font-semibold text-ink ring-1 ring-inset ring-ink/10 focus:ring-2 focus:ring-pine-600 focus:outline-none">
        </form>
        @if ($date->lt($today))
            <a href="{{ route('admin.dashboard', ['date' => $next]) }}" aria-label="Next day" class="icon-btn btn-ghost">
                <x-icon name="chevron-right" class="h-5 w-5" />
            </a>
        @else
            <span class="icon-btn bg-white/50 text-ink-mute/50 ring-1 ring-inset ring-ink/5" aria-hidden="true">
                <x-icon name="chevron-right" class="h-5 w-5" />
            </span>
        @endif
    </div>

    @if ($isToday)
        @php
            $counterOn = $counter['isOpen'];
            $counterOverride = $counter['override'];
            $counterBeforeOpen = $counter['isWorkday']
                && $counterOverride === null
                && \App\Services\Workday::now()->lessThan(\App\Services\Workday::opensAt($today));
        @endphp
        <section class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $counterOn ? 'bg-pine-800 text-sun' : 'bg-paper-deep text-ink-soft' }}">
                    <x-icon name="power" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-semibold tracking-tight">Counter</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $counterOn ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $counterOn ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $counterOn ? 'On' : 'Off' }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-ink-soft">
                        @if ($counter['isWeekend'])
                            Weekend — counting resumes Monday at 08:30.
                        @elseif ($counter['isHoliday'])
                            Holiday — no counting today.
                        @elseif ($counterOverride !== null && $counterOverride->is_open)
                            You turned the counter on. Staff can count until you turn it off.
                        @elseif ($counterOverride !== null)
                            You turned the counter off. Staff cannot count today.
                        @elseif ($counterBeforeOpen)
                            Closed — opens automatically at 08:30. Turn it on to start early.
                        @elseif (! $counterOn)
                            Closed for today after 17:30. Turn it on to resume counting.
                        @else
                            Open on the 08:30–17:30 schedule. Turn it off to close counting early.
                        @endif
                    </p>
                </div>
            </div>

            @if ($counter['isWorkday'])
                <form method="POST" action="{{ $counterOn ? route('admin.counter.off') : route('admin.counter.on') }}" class="shrink-0"
                      @if ($counterOn) onsubmit="return confirm('Turn the counter off? Staff can no longer count and today will be closed as it stands.')" @endif>
                    @csrf
                    <button type="submit" class="btn btn-block h-11 sm:w-auto {{ $counterOn ? 'btn-dark' : 'btn-primary' }}">
                        <x-icon name="power" class="h-4 w-4" />
                        {{ $counterOn ? 'Turn counter off' : 'Turn counter on' }}
                    </button>
                </form>
            @endif
        </section>
    @endif

    <section class="card-dark print-plain p-5 sm:p-7">
        <div class="pointer-events-none absolute -right-20 -bottom-24 h-64 w-64 rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -right-6 -bottom-10 h-40 w-40 rounded-full border border-white/10"></div>

        <div class="relative">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-pine-100">Patients today</p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="num count-pop text-6xl leading-none font-semibold text-white sm:text-7xl">{{ $overview['total'] }}</span>
                        <span class="text-sm text-pine-200">{{ $overview['staffCount'] }} staff</span>
                    </div>
                </div>
                <span class="shrink-0 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-[0.12em] text-pine-100 uppercase ring-1 ring-inset ring-white/10">{{ $date->format('D, d M') }}</span>
            </div>

            <p class="mt-2 text-xs text-pine-200/80">
                @if ($overview['isHoliday'])
                    Holiday — no counts are expected.
                @elseif ($overview['isWeekend'])
                    Weekend — the clinic is closed.
                @else
                    Workday · 08:30–17:30 (Asia/Kathmandu)
                @endif
            </p>

            <div class="mt-5 h-1.5 overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-sun transition-all" style="width: {{ $progress }}%"></div>
            </div>

            <dl class="mt-4 grid grid-cols-3 gap-2">
                <div class="rounded-2xl bg-white/[0.06] px-2.5 py-2.5 ring-1 ring-inset ring-white/10">
                    <dt class="text-[10px] font-semibold tracking-[0.1em] text-pine-200 uppercase">Submitted</dt>
                    <dd class="mt-1 text-xl font-semibold text-white tabular-nums">{{ $counts['submitted'] }}<span class="text-sm font-medium text-pine-200">/{{ $overview['staffCount'] }}</span></dd>
                </div>
                <div class="rounded-2xl bg-white/[0.06] px-2.5 py-2.5 ring-1 ring-inset {{ $counts['extended'] > 0 ? 'bg-sun/15 ring-sun/50' : 'ring-white/10' }}">
                    <dt class="text-[10px] font-semibold tracking-[0.1em] text-pine-200 uppercase">Needs more time</dt>
                    <dd class="mt-1 text-xl font-semibold tabular-nums {{ $counts['extended'] > 0 ? 'text-sun' : 'text-white' }}">{{ $counts['extended'] }}</dd>
                </div>
                <div class="rounded-2xl bg-white/[0.06] px-2.5 py-2.5 ring-1 ring-inset {{ $counts['not_submitted'] > 0 ? 'bg-rose-400/10 ring-rose-300/40' : 'ring-white/10' }}">
                    <dt class="text-[10px] font-semibold tracking-[0.1em] text-pine-200 uppercase">Not submitted</dt>
                    <dd class="mt-1 text-xl font-semibold tabular-nums {{ $counts['not_submitted'] > 0 ? 'text-rose-200' : 'text-white' }}">{{ $counts['not_submitted'] }}</dd>
                    <dd class="text-[10px] text-pine-200/70">{{ $counts['absent'] }} absent</dd>
                </div>
            </dl>
        </div>
    </section>

    @if ($counts['extended'] > 0)
        <div class="mt-4 flex items-start gap-2.5 rounded-2xl bg-sun-soft px-4 py-3 text-sm text-ink ring-1 ring-inset ring-sun/40">
            <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
            <span><span class="font-semibold">{{ $counts['extended'] }} {{ \Illuminate\Support\Str::plural('staff member', $counts['extended']) }}</span> asked for more time. Close their day when they finish.</span>
        </div>
    @endif

    <section class="mt-6">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold tracking-tight">Staff cards</h2>
            <a href="{{ $dailyLink }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-pine-700 hover:text-pine-900">
                Full report <x-icon name="chevron-right" class="h-3.5 w-3.5" />
            </a>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($overview['cards'] as $card)
                @php
                    $staffUser = $card['user'];
                    $report = $card['report'];
                    $status = $card['status'];
                    $counted = in_array($status, ['submitted', 'extended', 'open'], true);
                    $attention = in_array($status, ['extended', 'not_submitted'], true);
                @endphp
                <article class="card flex flex-col p-4 {{ $attention ? 'ring-sun/50' : '' }}">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-pine-800 text-[11px] font-semibold text-white">{{ $staffUser->initials() }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $staffUser->name }}</p>
                            <p class="truncate text-[11px] text-ink-soft/80">{{ $staffUser->designation ?? $staffUser->departmentLabel() }} · {{ $staffUser->departmentLabel() }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex items-end justify-between gap-3">
                        <div>
                            <p class="num text-5xl leading-none font-semibold {{ $counted ? '' : 'text-ink/20' }}">{{ $counted ? $card['total'] : 0 }}</p>
                            <p class="micro mt-1 text-[10px]">patients</p>
                        </div>
                        <div class="flex min-w-0 flex-col items-end gap-1.5 text-right">
                            <x-status-badge :status="$status" />
                            <p class="max-w-[11rem] text-[11px] leading-snug text-ink-soft/80">
                                @if ($report?->submitted_at)
                                    Submitted {{ $report->submitted_at->format('g:i A') }}@if ($report->closed_by) · closed by {{ $report->closedBy?->name ?? 'admin' }}@endif
                                @elseif ($status === 'extended')
                                    Waiting for you to close
                                @elseif ($status === 'open')
                                    Counting in progress
                                @elseif ($status === 'absent')
                                    Marked absent
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($card['can_close'] || $card['can_mark_absent'])
                        <div class="mt-3 flex flex-wrap gap-2 border-t border-ink/5 pt-3">
                            @if ($card['can_close'])
                                <form method="POST" action="{{ route('admin.reports.close') }}"
                                      onsubmit="return confirm('Close day for {{ $staffUser->name }} at {{ $card['total'] }} patients?')">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $staffUser->id }}">
                                    <input type="hidden" name="date" value="{{ $dateParam }}">
                                    <input type="hidden" name="action" value="submit">
                                    <button type="submit" class="btn btn-primary btn-sm">Close day</button>
                                </form>
                            @endif

                            @if ($card['can_mark_absent'])
                                <form method="POST" action="{{ route('admin.reports.close') }}"
                                      onsubmit="return confirm('Mark {{ $staffUser->name }} absent for {{ $dateParam }}?')">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $staffUser->id }}">
                                    <input type="hidden" name="date" value="{{ $dateParam }}">
                                    <input type="hidden" name="action" value="absent">
                                    <button type="submit" class="btn btn-ghost btn-sm">Mark absent</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <p class="text-sm text-ink-soft">No staff accounts yet. Add staff from the Users page.</p>
            @endforelse
        </div>
    </section>

    <div class="mt-6 grid gap-4 lg:grid-cols-3 lg:items-start">
        <section class="card p-4 sm:p-5 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-base font-semibold tracking-tight">
                    <x-icon name="bell" class="h-4.5 w-4.5 text-pine-700" />
                    Notifications
                </h2>
                <span class="micro">Latest 30</span>
            </div>

            <div class="mt-3 max-h-[26rem] space-y-2 overflow-y-auto pr-1">
                @forelse ($inbox as $notification)
                    @php($isUnread = $unreadIds->contains($notification->id))
                    <article class="rounded-2xl px-3.5 py-3 ring-1 ring-inset {{ $isUnread ? 'bg-pine-50/70 ring-pine-600/15' : 'bg-paper/60 ring-ink/5' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $notification->typeClasses() }}">
                                {{ $notification->typeLabel() }}
                            </span>
                            <span class="text-[11px] text-ink-mute" title="{{ $notification->created_at->format('D, d M Y g:i A') }}">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-sm font-medium text-ink">{{ $notification->title }}</p>
                        @if ($notification->body)
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-soft">{{ $notification->body }}</p>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-ink-soft">No notifications yet. Each submitted count and weekly report will appear here.</p>
                @endforelse
            </div>
        </section>

        <section class="card p-4 sm:p-5">
            <h2 class="text-base font-semibold tracking-tight">Departments</h2>
            @if (empty($overview['departments']))
                <p class="mt-2 text-sm text-ink-soft">No counts yet for this date.</p>
            @else
                @php($deptMax = max(1, (int) max($overview['departments'])))
                <div class="mt-4 space-y-3">
                    @foreach (\App\Models\User::DEPARTMENTS as $label)
                        @if (array_key_exists($label, $overview['departments']))
                            @php($deptTotal = $overview['departments'][$label])
                            <div class="flex items-center gap-3 text-sm">
                                <span class="w-24 shrink-0 truncate text-xs font-medium text-ink-soft">{{ $label }}</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-paper">
                                    <div class="h-full rounded-full bg-pine-500" style="width: {{ max(6, (int) round($deptTotal / $deptMax * 100)) }}%"></div>
                                </div>
                                <span class="num w-8 shrink-0 text-right font-semibold">{{ $deptTotal }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
