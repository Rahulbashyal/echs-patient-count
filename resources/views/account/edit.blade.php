@extends('layouts.app', ['title' => 'Account'])

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-5">
            <p class="micro text-pine-700">Account</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Change password</h1>
            <p class="mt-0.5 text-sm text-ink-soft">
                Signed in as <span class="font-medium text-ink">{{ $user->name }}</span>
                ({{ '@' . $user->username }} · {{ $user->isAdmin() ? 'Admin' : $user->departmentLabel() }})
            </p>
        </div>

        <div class="grid gap-4 lg:grid-cols-5 lg:items-start">
            <section class="card p-5 sm:p-6 lg:col-span-2">
                <div class="flex items-center gap-3">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-pine-800 text-base font-semibold text-white">{{ $user->initials() }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-ink-soft">{{ '@' . $user->username }}</p>
                        <p class="mt-1 text-[11px] text-ink-mute">{{ $user->isAdmin() ? 'Administrator' : ($user->designation ?? $user->departmentLabel()) }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-5 border-t border-ink/5 pt-4">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-block">
                        <x-icon name="logout" class="h-4.5 w-4.5" />
                        Sign out
                    </button>
                </form>
            </section>

            <form method="POST" action="{{ route('account.password') }}" class="card p-5 sm:p-7 lg:col-span-3">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label for="current_password" class="label">Current password</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="field mt-1.5">
                        @error('current_password') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password" class="label">New password</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="field mt-1.5">
                        <p class="mt-1.5 text-xs text-ink-mute">At least 8 characters.</p>
                        @error('password') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="label">Confirm new password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field mt-1.5">
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end border-t border-ink/5 pt-5">
                    <button type="submit" class="btn btn-primary">Update password</button>
                </div>
            </form>
        </div>
    </div>
@endsection
