@extends('layouts.app', ['title' => 'My panel'])

@php
    $status = $report?->status ?? match ($phase) {
        'weekend' => 'weekend',
        'holiday' => 'holiday',
        'switched_off' => 'not_submitted',
        default => 'upcoming',
    };
    $total = $report?->total ?? 0;
    $locked = ! $canEdit;
    $closed = in_array($phase, ['weekend', 'holiday'], true)
        || ($report === null && in_array($phase, ['before_open', 'switched_off'], true));
    $manualOpen = $manualOpen ?? false;
@endphp

@section('content')
    <div class="mx-auto max-w-xl lg:max-w-none">
        <div class="mb-5 flex items-end justify-between gap-3">
            <div class="min-w-0">
                <p class="micro text-pine-700">{{ $today->format('l, j F Y') }}</p>
                <h1 class="mt-1 truncate text-2xl font-semibold tracking-tight">{{ $user->name }}</h1>
                <p class="mt-0.5 text-sm text-ink-soft">{{ $user->designation ?? $user->departmentLabel() }} · {{ $user->departmentLabel() }}</p>
            </div>
            <x-status-badge :status="$status" class="shrink-0" />
        </div>

        <div class="grid gap-4 lg:grid-cols-12 lg:items-start">
            <div class="lg:col-span-7">
                <section class="card-dark p-5 sm:p-7">
                    <div class="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full border border-white/10"></div>
                    <div class="pointer-events-none absolute -top-8 -right-4 h-32 w-32 rounded-full border border-white/10"></div>

                    <div class="relative">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-pine-100">Patients treated today</p>
                            <span class="text-[11px] font-semibold tracking-[0.14em] text-pine-200/70 uppercase">{{ $today->format('d M') }}</span>
                        </div>

                        @if ($closed)
                            <div class="flex flex-col items-center py-7 text-center">
                                <span class="grid h-20 w-20 place-items-center rounded-full bg-white/10 text-sun ring-1 ring-white/10">
                                    <x-icon :name="match ($phase) { 'weekend' => 'moon', 'holiday' => 'sparkle', 'switched_off' => 'power', default => 'clock' }" class="h-9 w-9" />
                                </span>
                                <p class="mt-4 text-lg font-semibold text-white">{{ match ($phase) { 'weekend' => 'Weekend', 'holiday' => 'Holiday', 'switched_off' => 'Counter is off', default => 'Not open yet' } }}</p>
                                <p class="mt-1 max-w-xs text-sm text-pine-200">
                                    {{ match ($phase) {
                                        'weekend' => 'Counting resumes Monday at 08:30.',
                                        'holiday' => 'No counting today.',
                                        'switched_off' => 'The admin switched the counter off for now.',
                                        default => 'Counting starts at 08:30.',
                                    } }}
                                </p>
                            </div>
                        @else
                            <div class="flex justify-center py-4 sm:py-6">
                                <span class="num count-pop text-[6.5rem] leading-none font-semibold text-white sm:text-[7.5rem]">{{ $total }}</span>
                            </div>

                            @if ($canEdit)
                                <form method="POST" action="{{ route('panel.entry') }}">
                                    @csrf
                                    <div class="space-y-3 text-left">
                                        <div>
                                            <label for="disease" class="block text-[11px] font-semibold tracking-[0.12em] text-pine-200/80 uppercase">Disease type</label>
                                            <select id="disease" name="disease" required
                                                    class="mt-1.5 block w-full rounded-2xl border-0 bg-white/95 px-4 py-3 text-base font-medium text-ink ring-1 ring-inset ring-white/15 transition focus:bg-white focus:ring-2 focus:ring-sun focus:outline-none">
                                                <option value="" disabled @selected(old('disease') === null)>Select disease type</option>
                                                @foreach (\App\Support\DiseaseType::OPTIONS as $option)
                                                    <option value="{{ $option }}" @selected(old('disease') === $option)>{{ $option }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-white/[0.06] px-4 py-3 text-sm font-medium text-pine-100 ring-1 ring-inset ring-white/10">
                                            <input type="checkbox" name="referred" value="1" class="h-4 w-4 shrink-0 rounded accent-sun" @checked(old('referred'))>
                                            <span>Referred patient <span class="text-pine-200/70">(counts as a patient too)</span></span>
                                        </label>
                                    </div>
                                    <div class="mt-3 grid grid-cols-[1fr_2fr] gap-2.5">
                                        <button type="submit" name="action" value="decrement" data-haptic aria-label="Decrease by one" @disabled($total === 0)
                                                class="flex h-16 w-full items-center justify-center rounded-2xl bg-white/10 text-white ring-1 ring-white/15 ring-inset transition hover:bg-white/15 active:scale-95 disabled:opacity-30">
                                            <x-icon name="minus" class="h-6 w-6" />
                                        </button>
                                        <button type="submit" name="action" value="increment" data-haptic aria-label="Increase by one"
                                                class="flex h-16 w-full items-center justify-center gap-2 rounded-2xl bg-sun text-base font-semibold text-pine-950 shadow-lg shadow-black/20 transition hover:brightness-105 active:scale-95">
                                            <x-icon name="plus" class="h-6 w-6" />
                                            Add patient
                                        </button>
                                    </div>
                                </form>
                            @else
                                <p class="text-center text-xs text-pine-200/70">{{ $total === 1 ? '1 patient counted' : $total.' patients counted' }}</p>
                            @endif
                        @endif
                    </div>
                </section>

                @if ($canEdit)
                    <div class="mt-3 space-y-2.5">
                        <form method="POST" action="{{ route('panel.submit') }}"
                              onsubmit="return confirm('Submit {{ $total }} patients for today? You cannot change it afterwards.')">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg btn-block">
                                <x-icon name="check" class="h-5 w-5" />
                                Submit today's count
                            </button>
                        </form>

                        @if ($report?->status === 'open')
                            <form method="POST" action="{{ route('panel.extend') }}">
                                @csrf
                                <button type="submit" class="btn btn-soft btn-block">
                                    <x-icon name="clock" class="h-4.5 w-4.5" />
                                    Need more time
                                </button>
                            </form>
                        @endif

                        <details class="card-flat group overflow-hidden">
                            <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-ink-soft">
                                <span>Counted wrong? Set an exact total</span>
                                <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition group-open:rotate-180" />
                            </summary>
                            <form method="POST" action="{{ route('panel.entry') }}" class="flex items-end gap-2.5 border-t border-ink/5 px-4 py-3">
                                @csrf
                                <input type="hidden" name="action" value="set">
                                <div class="min-w-0 flex-1">
                                    <label for="value" class="label">Correct total</label>
                                    <input id="value" name="value" type="number" inputmode="numeric" min="0" max="100000" value="{{ $total }}" required class="field mt-1.5">
                                </div>
                                <button type="submit" class="btn btn-dark">Set total</button>
                            </form>
                        </details>
                    </div>
                @endif

                <section class="card mt-3 flex items-start gap-3 p-4">
                    @php
                        if ($phase === 'weekend') {
                            $notice = ['moon', 'Weekend — the clinic is closed. Counting resumes Monday at 08:30.', 'bg-pine-50 text-pine-700'];
                        } elseif ($phase === 'holiday') {
                            $notice = ['sparkle', 'Holiday — no counting today.', 'bg-violet-50 text-violet-700'];
                        } elseif ($phase === 'switched_off' && $report?->status === 'submitted') {
                            $notice = ['check', 'Submitted'.($report->submitted_at ? ' at '.$report->submitted_at->format('g:i A') : '').'. Your count for today is locked.', 'bg-emerald-50 text-emerald-700'];
                        } elseif ($phase === 'switched_off') {
                            $notice = ['power', 'The admin switched the counter off. Your day is closed.', 'bg-paper-deep/60 text-ink-soft'];
                        } elseif ($phase === 'before_open') {
                            $notice = ['clock', 'The panel opens at 08:30. You can start counting then.', 'bg-pine-50 text-pine-700'];
                        } elseif ($report && $report->status === 'submitted') {
                            $notice = ['check', 'Submitted'.($report->submitted_at ? ' at '.$report->submitted_at->format('g:i A') : '').'. Your count for today is locked.', 'bg-emerald-50 text-emerald-700'];
                        } elseif ($report && $report->status === 'extended') {
                            $notice = ['clock', "You asked for more time. Keep counting — the admin will close your day when you're finished.", 'bg-amber-50 text-amber-800'];
                        } elseif ($report && $report->status === 'not_submitted') {
                            $notice = ['alert', 'Not submitted. The admin can mark you absent for today.', 'bg-rose-50 text-rose-700'];
                        } elseif ($report && $report->status === 'absent') {
                            $notice = ['user', 'Marked absent by the admin for today.', 'bg-paper-deep/60 text-ink-soft'];
                        } elseif ($canEdit) {
                            $notice = $manualOpen
                                ? ['pulse', 'The admin has the counter open. Count each patient as you treat them, then submit today\'s count.', 'bg-pine-50 text-pine-700']
                                : ['pulse', 'Count each patient as you treat them. Submit before 17:30 — or press Need more time if you will run late.', 'bg-pine-50 text-pine-700'];
                        } else {
                            $notice = ['clock', 'The working day has ended.', 'bg-paper-deep/60 text-ink-soft'];
                        }
                    @endphp
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $notice[2] }}">
                        <x-icon :name="$notice[0]" class="h-4.5 w-4.5" />
                    </span>
                    <p class="pt-1.5 text-sm leading-relaxed text-ink-soft">{{ $notice[1] }}</p>
                </section>

                @if (! empty($breakdown['diseases']))
                    <section class="card mt-3 p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-3 px-1">
                            <h2 class="text-base font-semibold tracking-tight">Today by disease</h2>
                            @if ($breakdown['referred'] > 0)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-sun-soft px-3 py-1 text-xs font-semibold text-pine-900">
                                    {{ $breakdown['referred'] }} referred
                                </span>
                            @endif
                        </div>
                        <ul class="mt-2 divide-y divide-ink/5">
                            @foreach ($breakdown['diseases'] as $name => $count)
                                <li class="flex items-center justify-between gap-3 px-1 py-2.5 text-sm">
                                    <span class="min-w-0 truncate font-medium">{{ $name }}</span>
                                    <span class="num shrink-0 text-lg font-semibold">{{ $count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <section class="card p-4 sm:p-5 lg:col-span-5">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-base font-semibold tracking-tight">Last 14 days</h2>
                    <span class="micro">{{ $user->departmentLabel() }}</span>
                </div>

                @if ($history->isEmpty())
                    <p class="mt-3 px-1 text-sm text-ink-soft">No days recorded yet. Your counts will appear here.</p>
                @else
                    <ol class="mt-2 divide-y divide-ink/5">
                        @foreach ($history as $entry)
                            <li class="flex items-center gap-3 px-1 py-2.5">
                                <div class="w-11 shrink-0 rounded-2xl bg-paper py-1.5 text-center leading-none">
                                    <span class="block text-[10px] font-semibold tracking-wider text-ink-mute uppercase">{{ $entry->work_date->format('D') }}</span>
                                    <span class="mt-0.5 block text-sm font-semibold tabular-nums">{{ $entry->work_date->format('d') }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">{{ $entry->work_date->format('d M Y') }}</p>
                                    <div class="mt-1"><x-status-badge :status="$entry->status" /></div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="num text-2xl leading-none font-semibold">{{ $entry->total }}</p>
                                    <p class="mt-1 text-[10px] font-medium tracking-wider text-ink-mute uppercase">{{ $entry->submitted_at?->format('g:i A') ?? '—' }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>
@endsection
