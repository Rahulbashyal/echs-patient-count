<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->withCount('dailyReports')
            ->orderBy('role')
            ->ordered()
            ->get();

        return view('admin.users.index', ['users' => $users]);
    }

    public function create(): View
    {
        $user = new User([
            'role' => User::ROLE_STAFF,
            'department' => 'medical',
            'active' => true,
            'sort_order' => (int) User::query()->staff()->max('sort_order') + 1,
        ]);

        return view('admin.users.form', ['user' => $user]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request);

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'department' => $validated['role'] === User::ROLE_STAFF ? $validated['department'] : null,
            'designation' => $validated['designation'] ?? null,
            'active' => $request->boolean('active'),
            'sort_order' => $validated['sort_order'] ?? 0,
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$validated['username']} created.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateUser($request, $user);

        if ($user->is($request->user())) {
            if ($validated['role'] !== User::ROLE_ADMIN) {
                return back()->withInput()->with('error', 'You cannot remove your own admin role.');
            }

            if (! $request->boolean('active')) {
                return back()->withInput()->with('error', 'You cannot deactivate your own account.');
            }
        }

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'department' => $validated['role'] === User::ROLE_STAFF ? $validated['department'] : null,
            'designation' => $validated['designation'] ?? null,
            'active' => $request->boolean('active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->username} updated.");
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['active' => ! $user->active]);

        return back()->with('status', $user->active
            ? "{$user->name} reactivated."
            : "{$user->name} deactivated. Their history is kept.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $temporary = Str::password(10, symbols: false, spaces: false);

        $user->update(['password' => $temporary]);

        return back()->with('status', "Temporary password for {$user->username}: {$temporary} — share it now, it will not be shown again.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->dailyReports()->exists()) {
            return back()->with('error', 'This user has count history and cannot be deleted. Deactivate them instead.');
        }

        $username = $user->username;
        $user->delete();

        return back()->with('status', "User {$username} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'department' => ['nullable', 'required_if:role,staff', Rule::in(array_keys(User::DEPARTMENTS))],
            'designation' => ['nullable', 'string', 'max:100'],
            'active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'password' => [$user === null ? 'required' : 'nullable', 'string', 'min:8', 'max:100'],
        ]);
    }
}
