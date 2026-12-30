@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    <h2 class="text-xl font-semibold tracking-tight text-ink">Sign in</h2>
    <p class="mt-1 text-sm text-ink-soft">Use the username and password given by the clinic admin.</p>

    @if ($errors->any())
        <div class="mt-4 flex items-start gap-2.5 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-inset ring-rose-600/15" role="alert">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="username" class="label">Username</label>
            <div class="relative mt-1.5">
                <x-icon name="user" class="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-ink-mute" />
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                       autocapitalize="none" spellcheck="false" placeholder="your.username"
                       class="field pl-11">
            </div>
        </div>

        <div>
            <label for="password" class="label">Password</label>
            <div class="relative mt-1.5">
                <x-icon name="key" class="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-ink-mute" />
                <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••"
                       class="field pl-11">
            </div>
        </div>

        <label class="flex items-center gap-2.5 py-1 text-sm text-ink-soft">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded accent-pine-700">
            Keep me signed in on this device
        </label>

        <button type="submit" class="btn btn-primary btn-lg btn-block">
            Sign in
        </button>
    </form>
@endsection
