@extends('layouts.app', ['title' => 'Calendar & holidays'])

@section('content')
    <div class="mb-5">
        <p class="micro text-pine-700">Admin · Calendar</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Calendar &amp; holidays</h1>
        <p class="mt-0.5 max-w-2xl text-sm text-ink-soft">Workdays are Monday&ndash;Friday, 08:30&ndash;17:30 (Asia/Kathmandu). Mark clinic holidays so counts are not expected that day.</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-5 lg:items-start">
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h2 class="text-base font-semibold tracking-tight">Add holiday</h2>
            <form method="POST" action="{{ route('admin.calendar.store') }}" class="mt-4 space-y-4"
                  onsubmit="return confirm('Mark this date as a holiday? Any counts recorded on that date will be removed.')">
                @csrf
                <div>
                    <label for="date" class="label">Date</label>
                    <input id="date" name="date" type="date" value="{{ old('date') }}" required class="field mt-1.5">
                    @error('date') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="label" class="label">Label <span class="font-normal normal-case tracking-normal text-ink-mute">(optional)</span></label>
                    <input id="label" name="label" type="text" value="{{ old('label') }}" placeholder="e.g. Dashain holiday" class="field mt-1.5">
                    @error('label') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary btn-block">Mark as holiday</button>
            </form>
            <p class="mt-3 text-xs leading-relaxed text-ink-mute">Weekends are already treated as closed days and do not need to be added.</p>
        </section>

        <section class="card p-4 sm:p-5 lg:col-span-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-base font-semibold tracking-tight">Holidays</h2>
                <span class="micro">{{ $holidays->count() }} {{ \Illuminate\Support\Str::plural('day', $holidays->count()) }}</span>
            </div>

            @if ($holidays->isEmpty())
                <p class="px-1 py-10 text-center text-sm text-ink-soft">No holidays marked yet.</p>
            @else
                <ul class="mt-1 divide-y divide-ink/5">
                    @foreach ($holidays as $holiday)
                        @php($upcoming = $holiday->date->gte($today))
                        <li class="flex items-center gap-3 px-1 py-3">
                            <div class="w-11 shrink-0 rounded-2xl bg-paper py-1.5 text-center leading-none">
                                <span class="block text-[10px] font-semibold tracking-wider text-ink-mute uppercase">{{ $holiday->date->format('D') }}</span>
                                <span class="mt-0.5 block text-sm font-semibold tabular-nums">{{ $holiday->date->format('d') }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $holiday->date->format('D, d M Y') }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-soft/80">{{ $holiday->label ?: 'Holiday' }}</p>
                                @if ($upcoming)
                                    <span class="mt-1 inline-flex items-center rounded-full bg-pine-50 px-2 py-0.5 text-[10px] font-semibold text-pine-700 ring-1 ring-inset ring-pine-600/20">Upcoming</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('admin.calendar.destroy', $holiday) }}"
                                  onsubmit="return confirm('Remove the holiday for {{ $holiday->date->format('D, d M Y') }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
