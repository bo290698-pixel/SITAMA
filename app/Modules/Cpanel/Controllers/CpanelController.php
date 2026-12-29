<?php

namespace App\Modules\Cpanel\Controllers;

use App\Core\Audit\Audit;
use App\Core\Audit\AuditLog;
use App\Core\Authorization\Role;
use App\Core\Support\Modules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Modul Control Panel — khusus Administrator / Superadmin.
 * Berisi Dashboard ringkasan sistem, Daftar Akun, dan Log Aktivitas seluruh modul.
 */
class CpanelController extends Controller
{
    private function ensureSuperadmin(Request $request): void
    {
        $user = $request->user();
        if (! $user || ! $user->isActive() || ! $user->isSuperadmin()) {
            Audit::log('access.denied', subject: null, properties: [
                'module' => 'cpanel',
                'path' => $request->path(),
            ], moduleSlug: 'cpanel');

            abort(403, 'Hanya Superadmin yang dapat mengakses Control Panel.');
        }
    }

    public function dashboard(Request $request)
    {
        $this->ensureSuperadmin($request);

        $enabledModules = Modules::enabled();

        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'total_roles' => Role::count(),
            'enabled_modules' => count($enabledModules),
            'logs_today' => AuditLog::whereDate('created_at', today())->count(),
            'logs_total' => AuditLog::count(),
            'denied_today' => AuditLog::whereDate('created_at', today())->where('action', 'access.denied')->count(),
        ];

        $moduleActivity = AuditLog::query()
            ->selectRaw('module_slug, COUNT(*) as total')
            ->groupBy('module_slug')
            ->orderByDesc('total')
            ->pluck('total', 'module_slug')
            ->all();

        $recentLogs = AuditLog::query()
            ->with('user:id,name,email')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $blockedIps = \App\Core\Security\IpBlacklist::query()
            ->latest()
            ->limit(8)
            ->get();

        $blockedIpTotal = \App\Core\Security\IpBlacklist::count();

        return view('modules.cpanel.dashboard', [
            'stats' => $stats,
            'modules' => $enabledModules,
            'moduleActivity' => $moduleActivity,
            'recentLogs' => $recentLogs,
            'blockedIps' => $blockedIps,
            'blockedIpTotal' => $blockedIpTotal,
        ]);
    }

    public function users(Request $request)
    {
        $this->ensureSuperadmin($request);

        $perPage = in_array((int) $request->per_page, [10, 25, 50], true) ? (int) $request->per_page : 10;
        $allowedSort = ['name', 'email', 'is_active', 'last_login_at', 'created_at'];
        $sort = in_array($request->sort, $allowedSort, true) ? $request->sort : 'name';
        $dir = $request->dir === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->select(['id', 'name', 'email', 'is_active', 'last_login_at', 'created_at'])
            ->whereDoesntHave('roles', fn ($q) => $q->where('slug', 'superadmin'))
            ->with('roles:id,slug,name,module_slug')
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%"));
            })
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->role, function ($query, $roleSlug) {
                $query->whereHas('roles', fn ($r) => $r->where('slug', $roleSlug));
            })
            ->orderBy($sort, $dir)
            ->paginate($perPage)
            ->withQueryString();

        $roles = Role::orderBy('module_slug')->orderBy('name')->get(['id', 'name', 'slug', 'module_slug']);
        $editing = $request->filled('edit') ? User::with('roles:id')->findOrFail((int) $request->edit) : null;

        return view('modules.cpanel.users', [
            'users' => $users,
            'roles' => $roles,
            'editing' => $editing,
            'filters' => $request->only(['q', 'status', 'role', 'per_page', 'sort', 'dir']),
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'is_active' => ['required', 'boolean'],
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $user = User::create(Arr::only($validated, ['name', 'email', 'is_active']) + [
            'password' => Hash::make($validated['password']),
        ]);

        $roleIds = Role::whereIn('id', $validated['roles'] ?? [])
            ->where('module_slug', '!=', 'core')
            ->pluck('id')
            ->all();
        $user->roles()->sync($roleIds);

        Audit::log('user.create', subject: $user, properties: [
            'roles' => $validated['roles'] ?? [],
        ], moduleSlug: 'cpanel');

        return redirect()->route('cpanel.users')->with('ok', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::min(8)],
            'is_active' => ['required', 'boolean'],
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        if ((int) $user->id === (int) $request->user()->id && ! $validated['is_active']) {
            return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('id')->all(),
        ];

        $user->fill(Arr::only($validated, ['name', 'email', 'is_active']));

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();
        $roleIds = Role::whereIn('id', $validated['roles'] ?? [])
            ->where('module_slug', '!=', 'core')
            ->pluck('id')
            ->all();
        if ($user->isSuperadmin()) {
            $superRoleId = Role::where('slug', 'superadmin')->value('id');
            if ($superRoleId && ! in_array($superRoleId, $roleIds, true)) {
                $roleIds[] = $superRoleId;
            }
        }
        $user->roles()->sync($roleIds);
        $user->refresh();

        Audit::log('user.update', subject: $user, properties: [
            'before' => $before,
            'after' => [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('id')->all(),
            ],
        ], moduleSlug: 'cpanel');

        return redirect()->route('cpanel.users')->with('ok', "Akun {$user->name} berhasil diperbarui.");
    }

    public function deactivateUser(Request $request, User $user): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        abort_unless((int) $user->id !== (int) $request->user()->id, 403, 'Anda tidak dapat menonaktifkan akun sendiri.');

        $user->update(['is_active' => false]);

        Audit::log('user.deactivate', subject: $user, moduleSlug: 'cpanel');

        return redirect()->route('cpanel.users')->with('ok', "Akun {$user->name} dinonaktifkan.");
    }

    public function bulkDeactivateUsers(Request $request): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selfId = (int) $request->user()->id;
        $targetIds = array_values(array_filter($validated['ids'], fn ($id) => (int) $id !== $selfId));

        if ($targetIds === []) {
            return back()->withErrors(['ids' => 'Tidak ada akun lain yang dipilih untuk dinonaktifkan.']);
        }

        $count = User::whereIn('id', $targetIds)->update(['is_active' => false]);

        Audit::log('user.bulk_deactivate', subject: null, properties: [
            'user_ids' => $targetIds,
            'count' => $count,
        ], moduleSlug: 'cpanel');

        return redirect()->route('cpanel.users')->with('ok', "{$count} akun berhasil dinonaktifkan.");
    }

    public function bulkDeleteUsers(Request $request): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selfId = (int) $request->user()->id;
        $targetIds = array_values(array_filter($validated['ids'], fn ($id) => (int) $id !== $selfId));

        if ($targetIds === []) {
            return back()->withErrors(['ids' => 'Tidak ada akun lain yang dipilih untuk dihapus.']);
        }

        $targets = User::whereIn('id', $targetIds)->get()->reject(fn (User $u) => $u->isSuperadmin());
        $deleted = 0;
        foreach ($targets as $u) {
            $u->roles()->detach();
            $u->delete();
            $deleted++;
        }

        Audit::log('user.bulk_delete', subject: null, properties: [
            'user_ids' => $targets->pluck('id')->all(),
            'count' => $deleted,
        ], moduleSlug: 'cpanel');

        return redirect()->route('cpanel.users')->with('ok', "{$deleted} akun berhasil dihapus.");
    }

    public function modules(Request $request)
    {
        $this->ensureSuperadmin($request);

        $internalModules = array_filter(
            Modules::all(),
            fn (array $m) => ! ($m['public'] ?? false),
        );

        $activityCounts = AuditLog::query()
            ->selectRaw('module_slug, COUNT(*) as total')
            ->groupBy('module_slug')
            ->pluck('total', 'module_slug')
            ->all();

        return view('modules.cpanel.modules', [
            'modules' => $internalModules,
            'activityCounts' => $activityCounts,
        ]);
    }

    public function portals(Request $request)
    {
        $this->ensureSuperadmin($request);

        $all = Modules::all();
        $publicPortals = array_filter($all, fn (array $m) => (bool) ($m['public'] ?? false));
        $internalModules = array_filter($all, fn (array $m) => ! ($m['public'] ?? false));

        $activityCounts = AuditLog::query()
            ->selectRaw('module_slug, COUNT(*) as total')
            ->groupBy('module_slug')
            ->pluck('total', 'module_slug')
            ->all();

        return view('modules.cpanel.portals', [
            'portals' => $publicPortals,
            'internalModules' => $internalModules,
            'activityCounts' => $activityCounts,
        ]);
    }

    public function toggleModule(Request $request, string $slug): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $module = Modules::find($slug);
        abort_unless($module !== null, 404, 'Modul tidak ditemukan.');

        if ($slug === 'cpanel') {
            return back()->withErrors(['module' => 'Modul Control Panel tidak dapat dinonaktifkan.']);
        }

        $newState = $request->boolean('enabled');
        Modules::setEnabled($slug, $newState, (int) $request->user()->id);

        $isPublic = (bool) ($module['public'] ?? false);
        Audit::log($isPublic ? 'portal.toggle' : 'module.toggle', subject: null, properties: [
            'module' => $slug,
            'name' => $module['name'] ?? $slug,
            'enabled' => $newState,
        ], moduleSlug: 'cpanel');

        $statusText = $newState ? 'diaktifkan' : 'dinonaktifkan';
        $label = $isPublic ? 'Portal' : 'Modul';
        $targetRoute = $isPublic ? 'cpanel.portals' : 'cpanel.modules';

        return redirect()->route($targetRoute)->with('ok', "{$label} {$module['name']} berhasil {$statusText}.");
    }

    public function updateModule(Request $request, string $slug): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $module = Modules::find($slug);
        abort_unless($module !== null, 404, 'Modul tidak ditemukan.');

        $internalSlugs = array_keys(array_filter(Modules::all(), fn (array $m) => ! ($m['public'] ?? false)));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'connected_module' => ['nullable', 'string', Rule::in($internalSlugs)],
        ], [
            'name.required' => 'Judul wajib diisi.',
        ]);

        $before = [
            'name' => $module['name'] ?? $slug,
            'description' => $module['description'] ?? '',
            'connected_module' => $module['connected_module'] ?? '',
        ];

        $isPublic = (bool) ($module['public'] ?? false);
        Modules::updateMeta(
            $slug,
            $validated['name'],
            $validated['description'] ?? '',
            (int) $request->user()->id,
            $isPublic ? ($validated['connected_module'] ?? '') : null,
        );
        Audit::log($isPublic ? 'portal.update' : 'module.update', subject: null, properties: [
            'module' => $slug,
            'before' => $before,
            'after' => $validated,
        ], moduleSlug: 'cpanel');

        $label = $isPublic ? 'Portal' : 'Modul';
        $targetRoute = $isPublic ? 'cpanel.portals' : 'cpanel.modules';

        return redirect()->route($targetRoute)->with('ok', "Informasi {$label} {$validated['name']} berhasil diperbarui.");
    }

    public function logs(Request $request)
    {
        $this->ensureSuperadmin($request);

        $perPage = in_array((int) $request->per_page, [10, 25, 50, 100], true) ? (int) $request->per_page : 10;

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($request->module, fn ($q, $m) => $q->where('module_slug', $m))
            ->when($request->start_date, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->end_date, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->q, function ($query, $s) {
                $query->where(fn ($w) => $w
                    ->where('action', 'like', "%{$s}%")
                    ->orWhere('ip_address', 'like', "%{$s}%")
                    ->orWhere('subject_type', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($u) => $u
                        ->where('name', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%")));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $moduleOptions = AuditLog::query()
            ->select('module_slug')
            ->distinct()
            ->orderBy('module_slug')
            ->pluck('module_slug')
            ->all();

        return view('modules.cpanel.logs', [
            'logs' => $logs,
            'moduleOptions' => $moduleOptions,
            'filters' => $request->only(['q', 'module', 'start_date', 'end_date', 'per_page']),
            'perPage' => $perPage,
        ]);
    }

    public function blacklist(Request $request)
    {
        $this->ensureSuperadmin($request);

        $q = trim((string) $request->q);
        $items = \App\Core\Security\IpBlacklist::query()
            ->with('blocker:id,name')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('ip_address', 'like', "%{$q}%")
                ->orWhere('reason', 'like', "%{$q}%")))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('modules.cpanel.blacklist', [
            'items' => $items,
            'q' => $q,
        ]);
    }

    public function storeBlacklist(Request $request): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $data = $request->validate([
            'ip_address' => ['required', 'ip'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'ip_address.ip' => 'Format alamat IP tidak valid.',
        ]);

        if ($data['ip_address'] === $request->ip()) {
            return back()->withErrors(['ip_address' => 'Tidak dapat memblokir IP yang sedang Anda gunakan.']);
        }

        $entry = \App\Core\Security\IpBlacklist::updateOrCreate(
            ['ip_address' => $data['ip_address']],
            [
                'reason' => $data['reason'] ?: 'Diblokir dari Control Panel',
                'blocked_by' => $request->user()->id,
            ]
        );
        \App\Core\Security\IpBlacklist::flushCache();

        Audit::log('security.ip_blocked', subject: $entry, properties: [
            'ip_address' => $data['ip_address'],
            'reason' => $entry->reason,
        ], moduleSlug: 'cpanel');

        return back()->with('ok', "IP {$data['ip_address']} berhasil diblokir.");
    }

    public function bulkDeleteBlacklist(Request $request): RedirectResponse
    {
        $this->ensureSuperadmin($request);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:ip_blacklists,id'],
        ]);

        $ips = \App\Core\Security\IpBlacklist::whereIn('id', $validated['ids'])->pluck('ip_address')->all();
        $count = \App\Core\Security\IpBlacklist::whereIn('id', $validated['ids'])->delete();
        \App\Core\Security\IpBlacklist::flushCache();

        Audit::log('security.ip_unblocked', properties: ['ips' => $ips, 'count' => $count], moduleSlug: 'cpanel');

        return redirect()->route('cpanel.blacklist')->with('ok', "{$count} IP berhasil dihapus dari blacklist.");
    }
}
