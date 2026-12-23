<?php

namespace App\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Authorization\Permission;
use App\Core\Authorization\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Manajemen role & permission (FR-03). Semua perubahan tercatat di audit log.
 */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::query()
            ->with(['permissions:id,slug,name', 'users:id'])
            ->withCount('users')
            ->orderBy('module_slug')->orderBy('name')
            ->get();

        $permissions = Permission::orderBy('module_slug')->orderBy('slug')
            ->get(['id', 'slug', 'name', 'module_slug'])
            ->groupBy('module_slug');

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:96'],
            'module_slug' => ['required', 'string', 'max:64'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($validated['name'], '.');

        if (Role::where('slug', $slug)->exists()) {
            return back()->withInput()->withErrors([
                'name' => "Role dengan slug '{$slug}' sudah terdaftar.",
            ]);
        }

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'module_slug' => $validated['module_slug'],
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        Audit::log('role.create', subject: $role, properties: [
            'permissions' => $validated['permissions'] ?? [],
        ]);

        return back()->with('ok', 'Role berhasil dibuat.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->is_superadmin, 403, 'Role superadmin tidak dapat diubah.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:96'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $before = $role->permissions->pluck('id')->all();

        $role->update(['name' => $validated['name']]);
        $role->permissions()->sync($validated['permissions'] ?? []);

        Audit::log('role.update', subject: $role, properties: [
            'before' => ['permissions' => $before],
            'after' => ['permissions' => $validated['permissions'] ?? []],
        ]);

        return back()->with('ok', 'Role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if($role->is_superadmin, 403, 'Role superadmin tidak dapat dihapus.');
        abort_if($role->users()->count() > 0, 403, 'Role masih dipakai pengguna. Lepaskan dulu dari pengguna.');

        Audit::log('role.delete', subject: $role, properties: ['name' => $role->name, 'slug' => $role->slug]);

        $role->permissions()->detach();
        $role->delete();

        return back()->with('ok', 'Role berhasil dihapus.');
    }
}
