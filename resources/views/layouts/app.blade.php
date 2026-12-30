<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#14382e">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-paper font-sans text-ink antialiased selection:bg-sun/40">
@auth
    @php
        $currentUser = auth()->user();
        $isAdmin = $currentUser->isAdmin();
        $unreadCount = $isAdmin
            ? \App\Models\Notification::query()->where('user_id', $currentUser->id)->whereNull('read_at')->count()
            : 0;
        $tabs = [
            ['route' => 'admin.dashboard', 'label' => 'Today', 'icon' => 'pulse', 'active' => request()->routeIs('admin.dashboard'), 'dot' => $unreadCount > 0],
            ['route' => 'admin.reports.daily', 'label' => 'Daily', 'icon' => 'ledger', 'active' => request()->routeIs('admin.reports.daily'), 'dot' => false],
            ['route' => 'admin.reports.weekly.index', 'label' => 'Weekly', 'icon' => 'bars', 'active' => request()->routeIs('admin.reports.weekly.*'), 'dot' => false],
            ['route' => 'admin.users.index', 'label' => 'Team', 'icon' => 'users', 'active' => request()->routeIs('admin.users.*'), 'dot' => false],
            ['route' => 'admin.calendar.index', 'label' => 'Holidays', 'icon' => 'calendar', 'active' => request()->routeIs('admin.calendar.*'), 'dot' => false],
        ];
    @endphp

    <header class="no-print sticky top-0 z-30 hidden border-b border-ink/5 bg-paper/85 backdrop-blur-xl lg:block">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-6 px-6">
            <a href="{{ $currentUser->homeRoute() }}" class="flex shrink-0 items-center gap-2.5">
                <x-logo class="h-9 w-9 text-pine-800" />
                <span class="leading-tight">
                    <span class="block text-sm font-semibold tracking-tight">ECHS Polyclinic</span>
                    <span class="micro block text-[10px]">Daily Patient Count</span>
                </span>
            </a>

            @if ($isAdmin)
                <nav class="flex items-center gap-0.5 rounded-full bg-white/70 p-1 ring-1 ring-ink/5" aria-label="Main">
                    @foreach ($tabs as $tab)
                        <a href="{{ route($tab['route']) }}"
                           @if ($tab['active']) aria-current="page" @endif
                           class="relative rounded-full px-3.5 py-1.5 text-sm font-medium transition {{ $tab['active'] ? 'bg-pine-800 text-white shadow-sm' : 'text-ink-soft hover:bg-white hover:text-ink' }}">
                            {{ $tab['label'] }}
                            @if ($tab['dot'])
                                <span class="absolute -top-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-sun ring-2 ring-paper"></span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            @endif

            <div class="ml-auto flex shrink-0 items-center gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-pine-800 text-[11px] font-semibold text-white">{{ $currentUser->initials() }}</span>
                    <span class="leading-tight">
                        <span class="block max-w-40 truncate text-sm font-medium">{{ $currentUser->name }}</span>
                        <span class="block text-[11px] text-ink-soft/80">{{ $isAdmin ? 'Administrator' : $currentUser->departmentLabel() }}</span>
                    </span>
                </div>
                <a href="{{ route('account.edit') }}" class="inline-grid h-9 w-9 place-items-center rounded-full bg-white text-ink-soft ring-1 ring-inset ring-ink/10 transition hover:bg-paper hover:text-ink active:scale-95" aria-label="Account" title="Account">
                    <x-icon name="user" class="h-4.5 w-4.5" />
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-grid h-9 w-9 place-items-center rounded-full bg-white text-ink-soft ring-1 ring-inset ring-ink/10 transition hover:bg-paper hover:text-ink active:scale-95" aria-label="Sign out" title="Sign out">
                        <x-icon name="logout" class="h-4.5 w-4.5" />
                    </button>
                </form>
            </div>
        </div>
    </header>

    <header class="no-print sticky top-0 z-30 border-b border-ink/5 bg-paper/85 backdrop-blur-xl lg:hidden">
        <div class="flex h-14 items-center justify-between gap-3 px-4">
            <a href="{{ $currentUser->homeRoute() }}" class="flex min-w-0 items-center gap-2.5">
                <x-logo class="h-8 w-8 shrink-0 text-pine-800" />
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-[13px] font-semibold tracking-tight">ECHS Polyclinic</span>
                    <span class="block text-[10px] font-semibold tracking-[0.16em] text-ink-mute uppercase">{{ $isAdmin ? 'Admin' : $currentUser->departmentLabel() }}</span>
                </span>
            </a>
            <a href="{{ route('account.edit') }}" class="relative inline-grid h-9 w-9 shrink-0 place-items-center rounded-full bg-pine-800 text-[11px] font-semibold text-white transition active:scale-95" aria-label="Account">
                {{ $currentUser->initials() }}
                @if ($unreadCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-sun ring-2 ring-paper"></span>
                @endif
            </a>
        </div>
    </header>
@endauth

<main class="mx-auto w-full max-w-6xl px-4 pt-5 sm:px-6 lg:pt-8 {{ auth()->check() && auth()->user()->isAdmin() ? 'pb-32 lg:pb-16' : 'pb-12 lg:pb-16' }}">
    <div class="no-print">
        @if (session('status'))
            <div class="mb-4 flex items-start gap-2.5 rounded-2xl bg-pine-50 px-4 py-3 text-sm text-pine-900 ring-1 ring-inset ring-pine-600/15" role="status">
                <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-pine-700" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 flex items-start gap-2.5 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-inset ring-rose-600/15" role="alert">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 flex items-start gap-2.5 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-inset ring-rose-600/15" role="alert">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @yield('content')
</main>

@auth
    @if ($isAdmin)
        <nav class="no-print fixed inset-x-0 bottom-0 z-40 lg:hidden" aria-label="Main">
            <div class="mx-3 mb-3 pb-[env(safe-area-inset-bottom)]">
                <div class="flex items-stretch gap-0.5 rounded-[1.75rem] bg-pine-950/95 p-1.5 shadow-tab ring-1 ring-white/10 backdrop-blur-xl">
                    @foreach ($tabs as $tab)
                        <a href="{{ route($tab['route']) }}"
                           @if ($tab['active']) aria-current="page" @endif
                           class="relative flex min-w-0 flex-1 flex-col items-center gap-1 rounded-[1.35rem] px-0.5 py-2 text-[10px] font-semibold transition active:scale-95 {{ $tab['active'] ? 'bg-white/10 text-white' : 'text-white/55 hover:text-white' }}">
                            <span class="relative">
                                <x-icon :name="$tab['icon']" class="h-[22px] w-[22px]" />
                                @if ($tab['dot'])
                                    <span class="absolute -top-0.5 -right-1 h-2 w-2 rounded-full bg-sun ring-2 ring-pine-950"></span>
                                @endif
                            </span>
                            <span class="truncate">{{ $tab['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </nav>
    @endif
@endauth
</body>
</html>
