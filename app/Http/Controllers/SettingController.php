<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    // Halaman dengan 3 tab: profile, config, backup
    public function index(Request $request)
    {
        $tab = in_array($request->tab, ['profile', 'config', 'backup']) ? $request->tab : 'profile';

        return view('settings.index', [
            'tab'     => $tab,
            'backups' => $tab === 'backup' ? Backup::with('user')->orderByDesc('id')->limit(20)->get() : collect(),
        ]);
    }

    // ---------------- Profil organisasi ----------------
    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'org_name'    => ['required', 'string', 'max:150'],
            'org_address' => ['nullable', 'string', 'max:500'],
            'org_phone'   => ['nullable', 'string', 'max:30'],
            'org_email'   => ['nullable', 'email', 'max:100'],
            'org_website' => ['nullable', 'url', 'max:150'],
            'logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'required'  => ':Attribute wajib diisi.',
            'email'     => 'Format :attribute tidak valid.',
            'url'       => 'Format :attribute tidak valid (contoh: https://contoh.com).',
            'max'       => ':Attribute maksimal :max karakter.',
            'image'     => ':Attribute harus berupa gambar.',
            'mimes'     => 'Format logo harus JPG, PNG, atau WEBP.',
            'logo.max'  => 'Ukuran logo maksimal 2 MB.',
        ], [
            'org_name' => 'nama organisasi', 'org_address' => 'alamat', 'org_phone' => 'telepon',
            'org_email' => 'email', 'org_website' => 'website', 'logo' => 'logo',
        ]);

        $old  = $this->orgSnapshot();
        $logo = Setting::get('org_logo');

        if ($request->hasFile('logo')) {
            if ($logo) {
                Storage::disk('public')->delete($logo);
            }
            $logo = $request->file('logo')->store('org', 'public');
        } elseif ($request->boolean('remove_logo') && $logo) {
            Storage::disk('public')->delete($logo);
            $logo = null;
        }

        Setting::putMany([
            'org_name'    => $data['org_name'],
            'org_address' => $data['org_address'] ?? null,
            'org_phone'   => $data['org_phone'] ?? null,
            'org_email'   => $data['org_email'] ?? null,
            'org_website' => $data['org_website'] ?? null,
            'org_logo'    => $logo,
        ]);

        AuditLogger::log('Pengaturan', 'Ubah', 'Mengubah profil organisasi', $old, $this->orgSnapshot());

        return redirect()->route('settings.index', ['tab' => 'profile'])->with('success', 'Profil organisasi berhasil disimpan.');
    }

    // ---------------- Konfigurasi aplikasi ----------------
    public function updateConfig(Request $request)
    {
        $data = $request->validate([
            'default_min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'session_timeout'   => ['required', 'integer', 'min:5', 'max:480'],
        ], [
            'required' => ':Attribute wajib diisi.',
            'integer'  => ':Attribute harus berupa angka.',
            'min'      => ':Attribute minimal :min.',
            'max'      => ':Attribute maksimal :max.',
        ], ['default_min_stock' => 'stok minimum default', 'session_timeout' => 'timeout sesi']);

        $old = $this->configSnapshot();

        Setting::putMany([
            'default_min_stock' => $data['default_min_stock'],
            'session_timeout'   => $data['session_timeout'],
            'notif_low_stock'   => $request->boolean('notif_low_stock') ? 1 : 0,
            'notif_transaction' => $request->boolean('notif_transaction') ? 1 : 0,
        ]);

        AuditLogger::log('Pengaturan', 'Ubah', 'Mengubah konfigurasi aplikasi', $old, $this->configSnapshot());

        return redirect()->route('settings.index', ['tab' => 'config'])->with('success', 'Konfigurasi berhasil disimpan.');
    }

    // ---------------- Backup ----------------
    public function runBackup()
    {
        $backup = BackupService::run('manual', auth()->id());

        AuditLogger::log('Pengaturan', 'Tambah', "Backup manual {$backup->filename}", null, [
            'File' => $backup->filename, 'Status' => $backup->status === 'success' ? 'Berhasil' : 'Gagal',
        ]);

        $redirect = redirect()->route('settings.index', ['tab' => 'backup']);

        return $backup->status === 'success'
            ? $redirect->with('success', "Backup berhasil dibuat ({$backup->filename}).")
            : $redirect->with('error', 'Backup gagal: ' . $backup->error);
    }

    public function updateSchedule(Request $request)
    {
        $data = $request->validate(['backup_schedule' => ['required', 'in:off,daily,weekly']],
            ['in' => 'Jadwal tidak valid.', 'required' => 'Jadwal wajib dipilih.']);

        $old = ['Jadwal' => Setting::get('backup_schedule', 'daily')];
        Setting::put('backup_schedule', $data['backup_schedule']);

        AuditLogger::log('Pengaturan', 'Ubah', 'Mengubah jadwal backup otomatis', $old, ['Jadwal' => $data['backup_schedule']]);

        return redirect()->route('settings.index', ['tab' => 'backup'])->with('success', 'Jadwal backup otomatis disimpan.');
    }

    public function download(int $id)
    {
        $backup = Backup::where('status', 'success')->findOrFail($id);
        $path   = BackupService::path($backup);
        abort_unless(is_file($path), 404, 'File backup tidak ditemukan.');

        AuditLogger::log('Pengaturan', 'Ekspor', "Mengunduh backup {$backup->filename}");

        return response()->download($path, $backup->filename);
    }

    public function destroy(int $id)
    {
        $backup = Backup::findOrFail($id);
        @unlink(BackupService::path($backup));
        $backup->delete();

        AuditLogger::log('Pengaturan', 'Hapus', "Menghapus backup {$backup->filename}");

        return redirect()->route('settings.index', ['tab' => 'backup'])->with('success', 'Backup dihapus.');
    }

    // Restore: wajib konfirmasi kata sandi, lalu pengguna keluar dan masuk kembali
    public function restore(Request $request, int $id)
    {
        $request->validate(['password' => ['required', 'current_password']], [
            'password.required'         => 'Kata sandi wajib diisi untuk restore.',
            'password.current_password' => 'Kata sandi salah.',
        ]);

        $backup   = Backup::where('status', 'success')->findOrFail($id);
        $username = $request->user()->username;

        try {
            BackupService::restore($backup);
        } catch (\Throwable $e) {
            return redirect()->route('settings.index', ['tab' => 'backup'])
                ->with('error', 'Restore gagal: ' . $e->getMessage());
        }

        Setting::flush();

        // Tabel audit_logs ikut dikembalikan, jadi catat restore setelahnya (tanpa relasi pengguna)
        try {
            AuditLog::create([
                'user_id' => null, 'module' => 'Pengaturan', 'action' => 'Restore',
                'description' => "Restore data dari {$backup->filename} oleh {$username}",
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable) {
            // diabaikan: pemulihan data lebih penting daripada catatan log
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Restore berhasil. Silakan masuk kembali.');
    }

    private function orgSnapshot(): array
    {
        return [
            'Nama Organisasi' => Setting::get('org_name'), 'Alamat' => Setting::get('org_address'),
            'Telepon' => Setting::get('org_phone'), 'Email' => Setting::get('org_email'),
            'Website' => Setting::get('org_website'), 'Logo' => Setting::get('org_logo') ? 'Ada' : 'Tidak ada',
        ];
    }

    private function configSnapshot(): array
    {
        return [
            'Stok Minimum Default'       => (int) Setting::get('default_min_stock', 10),
            'Timeout Sesi (menit)'       => (int) Setting::get('session_timeout', 30),
            'Notifikasi Stok Minimum'    => Setting::bool('notif_low_stock') ? 'Aktif' : 'Nonaktif',
            'Notifikasi Transaksi'       => Setting::bool('notif_transaction') ? 'Aktif' : 'Nonaktif',
        ];
    }
}