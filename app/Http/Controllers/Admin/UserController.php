<?php

namespace App\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Authorization\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Manajemen user via web (permintaan Boy: semua akun dikontrol dari UI).
 * Default tolak: hanya pengguna dengan perm:users.manage (atau superadmin).
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'is_active', 'last_login_at', 'created_at'])
            ->with('roles:id,slug,name')
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%"));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $request->q,
        ]);
    }

    public function create()
    {
        return view('admin.users.form', [
            'user' => new User(),
            'roles' => Role::orderBy('module_slug')->orderBy('name')->get(['id', 'name', 'slug', 'module_slug']),
            'assignedRoleIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', Password::min(10)],
            'is_active' => ['required', 'boolean'],
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $user = User::create(Arr::only($validated, ['name', 'email', 'is_active']) + [
            'password' => Hash::make($validated['password']),
        ]);

        $user->roles()->sync($validated['roles'] ?? []);

        Audit::log('user.create', subject: $user, properties: [
            'roles' => $validated['roles'] ?? [],
        ]);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna berhasil dibuat.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::orderBy('module_slug')->orderBy('name')->get(['id', 'name', 'slug', 'module_slug']),
            'assignedRoleIds' => $user->roles->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::min(10)],
            'is_active' => ['required', 'boolean'],
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $before = ['name' => $user->name, 'email' => $user->email, 'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('id')->all()];

        $user->fill(Arr::only($validated, ['name', 'email', 'is_active']));

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();
        $user->roles()->sync($validated['roles'] ?? []);
        $user->refresh();

        Audit::log('user.update', subject: $user, properties: [
            'before' => $before,
            'after' => ['name' => $user->name, 'email' => $user->email, 'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('id')->all()],
        ]);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless((int) $user->id !== (int) $request->user()->id, 403, 'Anda tidak dapat menonaktifkan akun sendiri.');

        // PRD §10.14: hindari penghapusan permanen — nonaktifkan saja.
        $user->update(['is_active' => false]);

        Audit::log('user.deactivate', subject: $user);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna dinonaktifkan.');
    }
}
