@extends('layouts.app', ['title' => $user->exists ? 'Edit user' : 'Add user'])

@section('content')
    @php($editing = $user->exists)
    @php($selectedRole = old('role', $user->role ?? \App\Models\User::ROLE_STAFF))
    @php($selectedDepartment = old('department', $user->department ?? 'medical'))

    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <p class="micro text-pine-700">Admin · Users</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $editing ? 'Edit ' . $user->name : 'Add user' }}</h1>
            <p class="mt-0.5 text-sm text-ink-soft">
                {{ $editing ? 'Update account details, role, or set a new password.' : 'Create a staff panel account or another admin.' }}
            </p>
        </div>

        <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card p-5 sm:p-7">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="off"
                           class="field mt-1.5">
                    @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="username" class="label">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required autocomplete="off" autocapitalize="none" spellcheck="false"
                           class="field mt-1.5">
                    <p class="mt-1.5 text-xs text-ink-mute">Letters, numbers, dashes and underscores. Used to sign in.</p>
                    @error('username') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="role" class="label">Role</label>
                    <select id="role" name="role" required class="field mt-1.5">
                        <option value="staff" @selected($selectedRole === 'staff')>Staff — counts patients daily</option>
                        <option value="admin" @selected($selectedRole === 'admin')>Admin — sees reports and manages users</option>
                    </select>
                    @error('role') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="department" class="label">Department</label>
                    <select id="department" name="department" class="field mt-1.5">
                        @foreach (\App\Models\User::DEPARTMENTS as $key => $label)
                            <option value="{{ $key }}" @selected($selectedDepartment === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-ink-mute">Required for staff; ignored for admin accounts.</p>
                    @error('department') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="designation" class="label">Designation <span class="font-normal normal-case tracking-normal text-ink-mute">(optional)</span></label>
                    <input id="designation" name="designation" type="text" value="{{ old('designation', $user->designation) }}" placeholder="e.g. Staff Nurse"
                           class="field mt-1.5">
                    @error('designation') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sort_order" class="label">Display order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" max="10000" value="{{ old('sort_order', $user->sort_order ?? 0) }}"
                           class="field mt-1.5">
                    <p class="mt-1.5 text-xs text-ink-mute">Lower numbers appear first on reports.</p>
                    @error('sort_order') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="password" class="label">
                        {{ $editing ? 'New password' : 'Password' }}
                        @if ($editing) <span class="font-normal normal-case tracking-normal text-ink-mute">(leave blank to keep current)</span> @endif
                    </label>
                    <input id="password" name="password" type="password" {{ $editing ? '' : 'required' }} minlength="8" autocomplete="new-password"
                           class="field mt-1.5">
                    <p class="mt-1.5 text-xs text-ink-mute">At least 8 characters. Share it with the user; they can change it from Account.</p>
                    @error('password') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <input type="hidden" name="active" value="0">
                    <label class="flex cursor-pointer items-start gap-3 rounded-2xl bg-paper/70 p-4 ring-1 ring-inset ring-ink/5">
                        <input type="checkbox" name="active" value="1" @checked(old('active', $user->active ?? true))
                               class="mt-0.5 h-4 w-4 shrink-0 rounded accent-pine-700">
                        <span class="text-sm text-ink-soft">
                            <span class="block font-semibold text-ink">Active account</span>
                            <span class="mt-0.5 block text-xs text-ink-mute">Inactive users cannot sign in, but their past counts stay in reports.</span>
                        </span>
                    </label>
                    @error('active') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-2.5 border-t border-ink/5 pt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    {{ $editing ? 'Save changes' : 'Create user' }}
                </button>
            </div>
        </form>
    </div>
@endsection
