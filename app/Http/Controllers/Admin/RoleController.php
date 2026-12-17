<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\{Permission, Role};

class RoleController extends Controller
{
    private const PROTECTED = ['ADM', 'EKS'];

    private function allow(string $permission): void
    {
        abort_unless(auth()->user()->can($permission), 403);
    }

    /**
     * Hak akses yang disimpan: nama dirapikan (izin "Lihat" dilengkapi). Selain Administrator, seseorang
     * hanya boleh memberi izin yang ia pegang sendiri; izin grup yang tidak ia pegang dibiarkan apa adanya.
     *
     * @param  string[]  $requested
     * @return string[]
     */
    private function finalPermissions(array $requested, ?Role $role): array
    {
        $actor = auth()->user();

        if ($actor->hasRole('ADM')) {
            return Permissions::normalize($requested);
        }

        // Saring dulu menurut izin yang dipegang pelaku; "Lihat" dilengkapi setelahnya,
        // supaya izin yang tidak ia pegang tidak ikut masuk lewat kelengkapan itu.
        $mine = $actor->getAllPermissions()->pluck('name')->all();
        $untouchable = $role ? array_diff($role->permissions->pluck('name')->all(), $mine) : [];

        return Permissions::normalize(array_merge(array_intersect($requested, $mine), $untouchable));
    }

    public function index(Request $request)
    {
        $this->allow('roles.view');
        $q = trim((string) $request->query('q', ''));

        return view('roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])
                ->when($q !== '', fn ($b) => $b->whereLike('name', "%{$q}%"))
                ->orderBy('name')->get(),
            'protected' => self::PROTECTED,
            'q' => $q,
        ]);
    }

    public function create()
    {
        $this->allow('roles.create');

        return view('roles.form', ['role' => null, 'granted' => []]);
    }

    public function store(Request $request)
    {
        $this->allow('roles.create');
        $data = $request->validate([
            'name' => ['required', 'alpha_dash', 'max:30', Rule::unique('roles', 'name')],
            'permissions' => ['nullable', 'array'], 'permissions.*' => ['exists:permissions,name'],
        ]);

        $role = Role::create(['name' => strtoupper($data['name']), 'guard_name' => 'web']);
        $role->syncPermissions($this->finalPermissions($data['permissions'] ?? [], null));

        return redirect()->route('roles.index')->with('ok', "Grup {$role->name} dibuat.");
    }

    public function show(Role $role)
    {
        $this->allow('roles.view');

        return view('roles.show', [
            'role' => $role,
            'users' => $role->users()->orderBy('username')->get(),
            'groups' => Permissions::grouped($role->permissions->pluck('name')->all()),
            'protected' => in_array($role->name, self::PROTECTED),
        ]);
    }

    public function edit(Role $role)
    {
        $this->allow('roles.update');

        return view('roles.form', ['role' => $role, 'granted' => $role->permissions->pluck('name')->all()]);
    }

    public function update(Request $request, Role $role)
    {
        $this->allow('roles.update');
        $data = $request->validate([
            'name' => ['required', 'alpha_dash', 'max:30', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'], 'permissions.*' => ['exists:permissions,name'],
        ]);

        if ($role->name === 'ADM') {
            // Administrator selalu memegang seluruh hak akses
            $role->syncPermissions(Permission::all());
        } else {
            if (! in_array($role->name, self::PROTECTED)) {
                $role->update(['name' => strtoupper($data['name'])]);
            }
            $role->syncPermissions($this->finalPermissions($data['permissions'] ?? [], $role));
        }

        return redirect()->route('roles.index')->with('ok', "Grup {$role->name} diperbarui.");
    }

    public function destroy(Role $role)
    {
        $this->allow('roles.delete');

        if (in_array($role->name, self::PROTECTED)) {
            return back()->withErrors(['role' => 'Grup bawaan (ADM, EKS) tidak boleh dihapus.']);
        }
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Grup masih dipakai pengguna.']);
        }

        $role->delete();

        return back()->with('ok', 'Grup dihapus.');
    }
}
