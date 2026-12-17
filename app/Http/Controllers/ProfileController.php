<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // Halaman profil dengan 3 tab: profile, password, account
    public function edit(Request $request)
    {
        $tab = in_array($request->tab, ['profile', 'password', 'account']) ? $request->tab : 'profile';

        return view('profile.edit', [
            'user' => $request->user()->load('role'),
            'tab'  => $tab,
        ]);
    }

    // Ubah data diri (role dan status tidak bisa diubah sendiri)
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'regex:/^08\d{8,12}$/'],
        ], [
            'required'    => ':Attribute wajib diisi.',
            'unique'      => ':Attribute sudah digunakan.',
            'email'       => 'Format :attribute tidak valid.',
            'max'         => ':Attribute maksimal :max karakter.',
            'phone.regex' => 'Nomor telepon harus diawali 08 dan terdiri dari 10-14 digit.',
        ], [
            'name' => 'nama lengkap', 'email' => 'email', 'phone' => 'nomor telepon',
        ]);

        $old = $user->only(['name', 'email', 'phone']);
        $user->update($data);

        AuditLogger::log('Profil', 'Ubah', 'Mengubah profil sendiri', $old, $user->only(['name', 'email', 'phone']));

        return redirect()->route('profile.edit', ['tab' => 'profile'])
            ->with('success', 'Profil berhasil diperbarui.');
    }

    // Ubah kata sandi sendiri
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'min:8',
                                   'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'different:current_password'],
        ], [
            'required'                         => ':Attribute wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.min'                     => 'Kata sandi baru minimal 8 karakter.',
            'password.regex'                   => 'Kata sandi baru harus kombinasi huruf dan angka.',
            'password.confirmed'               => 'Konfirmasi kata sandi tidak cocok.',
            'password.different'               => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ], [
            'current_password' => 'kata sandi saat ini',
            'password'         => 'kata sandi baru',
        ]);

        $request->user()->update(['password' => $request->password]); // otomatis di-hash

        AuditLogger::log('Profil', 'Ubah', 'Mengubah kata sandi sendiri');

        return redirect()->route('profile.edit', ['tab' => 'password'])
            ->with('success', 'Kata sandi berhasil diubah.');
    }
}