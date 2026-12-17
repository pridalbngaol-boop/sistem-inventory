<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // Daftar pengguna: cari, filter role dan status, pagination
    public function index(Request $request)
    {
        $query = User::with('role');

        if ($q = $request->q) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%"));
        }
        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status);
        }

        return view('users.index', [
            'users' => $query->orderBy('id')->paginate(10)->withQueryString(),
            'roles' => Role::orderBy('id')->pluck('label', 'id'),
        ]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User, 'roles' => $this->roles()]);
    }

    public function store(UserRequest $request)
    {
        $user = User::create($request->validated()); // sandi otomatis di-hash oleh model

        AuditLogger::log('Manajemen Pengguna', 'Tambah', "Menambah pengguna {$user->username}",
            null, $this->snapshot($user->load('role')));

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('users.form', ['user' => User::findOrFail($id), 'roles' => $this->roles()]);
    }

    public function update(UserRequest $request, int $id)
    {
        $user = User::with('role')->findOrFail($id);
        $old  = $this->snapshot($user);
        $data = $request->validated();

        // Sandi kosong = tidak diganti
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // Akun sendiri: role dan status tidak boleh diubah (mencegah terkunci)
        if ($user->id === auth()->id()) {
            $data['role_id']   = $user->role_id;
            $data['is_active'] = $user->is_active;
        }

        // Admin aktif terakhir tidak boleh diturunkan atau dinonaktifkan
        $roleChanged = (int) $data['role_id'] !== (int) $user->role_id;
        $deactivated = $user->is_active && !(bool) $data['is_active'];

        if (($roleChanged || $deactivated) && $this->isLastAdmin($user)) {
            return back()->withInput()
                ->with('error', 'Admin aktif terakhir tidak dapat diubah role atau statusnya.');
        }

        $user->update($data);

        AuditLogger::log('Manajemen Pengguna', 'Ubah', "Mengubah pengguna {$user->username}",
            $old, $this->snapshot($user->fresh('role')));

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $user = User::with('role')->findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        if ($this->isLastAdmin($user)) {
            return back()->with('error', 'Admin aktif terakhir tidak dapat dihapus.');
        }
        // Pengguna yang sudah punya riwayat stok dinonaktifkan, bukan dihapus
        if (StockMovement::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Pengguna sudah memiliki riwayat transaksi. Ubah statusnya menjadi Tidak Aktif.');
        }

        $old = $this->snapshot($user);
        $user->delete(); // soft delete

        AuditLogger::log('Manajemen Pengguna', 'Hapus', "Menghapus pengguna {$user->username}", $old, null);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    // Apakah $user adalah satu-satunya Admin yang aktif?
    private function isLastAdmin(User $user): bool
    {
        if (!$user->isAdmin() || !$user->is_active) {
            return false;
        }

        $activeAdmins = User::where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('name', 'admin'))
            ->count();

        return $activeAdmins <= 1;
    }

    // Data ringkas untuk audit log (tanpa sandi)
    private function snapshot(User $user): array
    {
        return [
            'Nama'        => $user->name,
            'Username'    => $user->username,
            'Email'       => $user->email,
            'No. Telepon' => $user->phone,
            'Role'        => $user->role?->label,
            'Status'      => $user->is_active ? 'Aktif' : 'Tidak Aktif',
        ];
    }

    private function roles()
    {
        return Role::orderBy('id')->pluck('label', 'id');
    }
}