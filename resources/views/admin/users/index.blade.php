@extends('layouts.app', ['title' => 'Users'])

@section('content')
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="micro text-pine-700">Admin · Users</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Users</h1>
            <p class="mt-0.5 max-w-xl text-sm text-ink-soft">Add or remove staff at any time. Deactivating a user keeps their count history but blocks sign-in.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary shrink-0">
            <x-icon name="plus" class="h-4.5 w-4.5" />
            Add user
        </a>
    </div>

    @if ($users->isEmpty())
        <div class="card px-6 py-10 text-center text-sm text-ink-soft">No users yet.</div>
    @else
        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($users as $staffUser)
                @php($isSelf = $staffUser->is(auth()->user()))
                <article class="card p-4 sm:p-5">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-pine-800 text-xs font-semibold text-white">{{ $staffUser->initials() }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">
                                {{ $staffUser->name }}
                                @if ($isSelf)
                                    <span class="ml-1 rounded-full bg-paper px-2 py-0.5 text-[10px] font-semibold text-ink-soft ring-1 ring-inset ring-ink/5">You</span>
                                @endif
                            </p>
                            <p class="truncate text-[11px] text-ink-soft/80">{{ '@' . $staffUser->username }}@if ($staffUser->designation) · {{ $staffUser->designation }}@endif</p>
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                @if ($staffUser->isAdmin())
                                    <span class="inline-flex items-center rounded-full bg-pine-50 px-2.5 py-1 text-[11px] leading-none font-semibold text-pine-700 ring-1 ring-inset ring-pine-600/20">Admin</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-paper px-2.5 py-1 text-[11px] leading-none font-semibold text-ink-soft ring-1 ring-inset ring-ink/5">Staff</span>
                                @endif

                                @if ($staffUser->isStaff())
                                    <span class="inline-flex items-center rounded-full bg-paper px-2.5 py-1 text-[11px] leading-none font-medium text-ink-soft ring-1 ring-inset ring-ink/5">{{ $staffUser->departmentLabel() }}</span>
                                @endif

                                @if ($staffUser->active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] leading-none font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[11px] leading-none font-semibold text-slate-500 ring-1 ring-inset ring-slate-500/10">Inactive</span>
                                @endif

                                <span class="text-[11px] text-ink-mute">{{ $staffUser->daily_reports_count }} {{ \Illuminate\Support\Str::plural('day', $staffUser->daily_reports_count) }}</span>
                            </div>
                        </div>
                    </div>

                    <details class="group mt-3 border-t border-ink/5 pt-3">
                        <summary class="flex cursor-pointer items-center justify-between gap-3 px-0.5 py-1 text-xs font-semibold text-ink-soft">
                            <span>Manage account</span>
                            <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition group-open:rotate-180" />
                        </summary>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.users.edit', $staffUser) }}" class="btn btn-ghost btn-sm">
                                <x-icon name="pencil" class="h-3.5 w-3.5" /> Edit
                            </a>

                            @unless ($isSelf)
                                <form method="POST" action="{{ route('admin.users.toggle', $staffUser) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-sm">
                                        <x-icon name="power" class="h-3.5 w-3.5" />
                                        {{ $staffUser->active ? 'Deactivate' : 'Reactivate' }}
                                    </button>
                                </form>
                            @endunless

                            <form method="POST" action="{{ route('admin.users.reset-password', $staffUser) }}"
                                  onsubmit="return confirm('Reset {{ $staffUser->username }}\'s password to a new temporary one?')">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm">
                                    <x-icon name="key" class="h-3.5 w-3.5" /> Reset password
                                </button>
                            </form>

                            @if ($staffUser->daily_reports_count === 0 && ! $isSelf)
                                <form method="POST" action="{{ route('admin.users.destroy', $staffUser) }}"
                                      onsubmit="return confirm('Delete {{ $staffUser->username }} permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <x-icon name="trash" class="h-3.5 w-3.5" /> Delete
                                    </button>
                                </form>
                            @elseif (! $isSelf)
                                <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl bg-paper/60 px-3 py-1.5 text-xs font-semibold text-ink-mute/60 ring-1 ring-inset ring-ink/5" title="Users with count history cannot be deleted — deactivate them instead">
                                    <x-icon name="trash" class="h-3.5 w-3.5" /> Delete
                                </span>
                            @endif
                        </div>
                    </details>
                </article>
            @endforeach
        </div>
    @endif
@endsection
