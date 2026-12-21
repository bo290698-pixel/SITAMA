<?php

namespace App\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Authorization\Role;
use App\Core\Support\Modules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manajemen multi-role per modul via web.
 * Admin melihat, di satu modul, siapa saja yang punya role di modul itu
 * dan menambah/mencabutnya. Role yang bisa diatur di sini hanya role
 * milik modul tsb (role core seperti superadmin diatur di halaman Role).
 */
class ModuleAccessController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $module = Modules::find($slug);
        abort_unless($module && ($module['enabled'] ?? false) && Modules::guard($slug) === 'internal', 404);

        $moduleRoles = Role::query()->module($slug)->orderBy('name')->get();

        $assignments = User::query()
            ->select(['users.id', 'users.name', 'users.email', 'users.is_active'])
            ->join('role_user', 'role_user.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.module_slug', $slug)
            ->with(['roles' => fn ($q) => $q->where('module_slug', $slug)])
            ->distinct()
            ->orderBy('users.name')
            ->paginate(15);

        return view('admin.modules.access', [
            'slug' => $slug,
            'module' => $module,
            'moduleRoles' => $moduleRoles,
            'assignments' => $assignments,
        ]);
    }

    public function assign(Request $request, string $slug): RedirectResponse
    {
        $module = Modules::find($slug);
        abort_unless($module && ($module['enabled'] ?? false), 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer'],
        ]);

        $role = Role::query()->module($slug)->findOrFail($validated['role_id']);
        $user = User::findOrFail($validated['user_id']);

        $user->roles()->syncWithoutDetaching([$role->id]);

        Audit::log('module.role.assign', subject: $user, properties: [
            'module' => $slug, 'role' => $role->slug,
        ]);

        return back()->with('ok', "Role {$role->name} diberikan ke {$user->name}.");
    }

    public function revoke(Request $request, string $slug, User $user, Role $role): RedirectResponse
    {
        abort_unless($role->module_slug === $slug, 404, 'Role bukan milik modul ini.');

        $user->roles()->detach([$role->id]);

        Audit::log('module.role.revoke', subject: $user, properties: [
            'module' => $slug, 'role' => $role->slug,
        ]);

        return back()->with('ok', "Role {$role->name} dicabut dari {$user->name}.");
    }
}
