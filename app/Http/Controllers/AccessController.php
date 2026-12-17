<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AccessController extends Controller
{
    // Tampilkan matriks hak akses untuk satu role
    public function index(Request $request)
    {
        $this->onlyAdmin();

        $roles = Role::orderBy('id')->get();
        $role  = $roles->firstWhere('id', (int) $request->role_id)
              ?? $roles->firstWhere('name', 'petugas_gudang');

        return view('users.access', [
            'roles' => $roles,
            'role'  => $role,
            'perms' => $role->permissions()->get()->keyBy('module'),
        ]);
    }

    // Simpan matriks hak akses
    public function update(Request $request)
    {
        $this->onlyAdmin();

        $request->validate(['role_id' => ['required', 'exists:roles,id']]);
        $role = Role::findOrFail($request->role_id);

        if ($role->name === 'admin') {
            return back()->with('error', 'Hak akses Admin tidak dapat diubah.');
        }

        $old = $this->describe($role);

        foreach (Permission::MODULES as $module => $label) {
            $in     = $request->input("perm.$module", []);
            $create = isset($in['create']);
            $update = isset($in['update']);
            $delete = isset($in['delete']);
            // Tambah/ubah/hapus tanpa "lihat" tidak masuk akal, jadi lihat otomatis aktif
            $view   = isset($in['view']) || $create || $update || $delete;

            Permission::updateOrCreate(
                ['role_id' => $role->id, 'module' => $module],
                ['can_view' => $view, 'can_create' => $create, 'can_update' => $update, 'can_delete' => $delete]
            );
        }

        AuditLogger::log('Manajemen Pengguna', 'Ubah', "Mengubah hak akses role {$role->label}",
            $old, $this->describe($role));

        return redirect()->route('users.access', ['role_id' => $role->id])
            ->with('success', 'Hak akses berhasil disimpan.');
    }

    // Hanya Admin yang boleh mengatur hak akses
    private function onlyAdmin(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Hanya Admin yang dapat mengatur hak akses.');
    }

    // Ringkasan hak akses untuk audit log, mis. "Master Data Barang" => "Lihat, Tambah"
    private function describe(Role $role): array
    {
        $perms  = $role->permissions()->get()->keyBy('module');
        $result = [];

        foreach (Permission::MODULES as $module => $label) {
            $p = $perms[$module] ?? null;

            $result[$label] = $p
                ? (collect(['Lihat' => $p->can_view, 'Tambah' => $p->can_create,
                            'Ubah' => $p->can_update, 'Hapus' => $p->can_delete])
                    ->filter()->keys()->implode(', ') ?: '-')
                : '-';
        }

        return $result;
    }
}