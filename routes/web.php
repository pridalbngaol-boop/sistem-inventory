<?php
use App\Http\Controllers\AuditController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AccessController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncomingController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpnameController;
use App\Http\Controllers\OutgoingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Halaman tamu (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Halaman yang butuh login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil sendiri (semua pengguna yang login)
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Notifikasi (isinya difilter menurut hak akses di dalam model)
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])
        ->name('notifications.open')->whereNumber('id');

    // Master data sederhana: tiap route dijaga middleware hak akses
    $masters = [
        'categories' => CategoryController::class,
        'units'      => UnitController::class,
        'suppliers'  => SupplierController::class,
        'locations'  => LocationController::class,
    ];

    foreach ($masters as $name => $controller) {
        Route::get($name, [$controller, 'index'])
            ->name("$name.index")->middleware("permission:$name,view");

        Route::get("$name/create", [$controller, 'create'])
            ->name("$name.create")->middleware("permission:$name,create");

        Route::post($name, [$controller, 'store'])
            ->name("$name.store")->middleware("permission:$name,create");

        Route::get("$name/{id}/edit", [$controller, 'edit'])
            ->name("$name.edit")->middleware("permission:$name,update")->whereNumber('id');

        Route::put("$name/{id}", [$controller, 'update'])
            ->name("$name.update")->middleware("permission:$name,update")->whereNumber('id');

        Route::delete("$name/{id}", [$controller, 'destroy'])
            ->name("$name.destroy")->middleware("permission:$name,delete")->whereNumber('id');
    }

    // Master data barang
    Route::get('items', [ItemController::class, 'index'])
        ->name('items.index')->middleware('permission:items,view');

    Route::get('items/create', [ItemController::class, 'create'])
        ->name('items.create')->middleware('permission:items,create');

    Route::post('items', [ItemController::class, 'store'])
        ->name('items.store')->middleware('permission:items,create');

    Route::get('items/{id}', [ItemController::class, 'show'])
        ->name('items.show')->middleware('permission:items,view')->whereNumber('id');

    Route::get('items/{id}/edit', [ItemController::class, 'edit'])
        ->name('items.edit')->middleware('permission:items,update')->whereNumber('id');

    Route::put('items/{id}', [ItemController::class, 'update'])
        ->name('items.update')->middleware('permission:items,update')->whereNumber('id');

    Route::delete('items/{id}', [ItemController::class, 'destroy'])
        ->name('items.destroy')->middleware('permission:items,delete')->whereNumber('id');

    // Transaksi barang masuk dan keluar
    $transactions = [
        'incoming' => IncomingController::class,
        'outgoing' => OutgoingController::class,
    ];

    foreach ($transactions as $name => $controller) {
        Route::get($name, [$controller, 'index'])
            ->name("$name.index")->middleware("permission:$name,view");

        Route::get("$name/export", [$controller, 'export'])
            ->name("$name.export")->middleware("permission:$name,view");

        Route::get("$name/create", [$controller, 'create'])
            ->name("$name.create")->middleware("permission:$name,create");

        Route::post($name, [$controller, 'store'])
            ->name("$name.store")->middleware("permission:$name,create");

        Route::get("$name/{id}", [$controller, 'show'])
            ->name("$name.show")->middleware("permission:$name,view")->whereNumber('id');

        Route::get("$name/{id}/print", [$controller, 'print'])
            ->name("$name.print")->middleware("permission:$name,view")->whereNumber('id');

        Route::get("$name/{id}/edit", [$controller, 'edit'])
            ->name("$name.edit")->middleware("permission:$name,update")->whereNumber('id');

        Route::put("$name/{id}", [$controller, 'update'])
            ->name("$name.update")->middleware("permission:$name,update")->whereNumber('id');

        // Hapus draft memakai hak "ubah" (transaksi final tidak bisa dihapus)
        Route::delete("$name/{id}", [$controller, 'destroy'])
            ->name("$name.destroy")->middleware("permission:$name,update")->whereNumber('id');
    }

    // Manajemen stok
    Route::get('stocks', [StockController::class, 'index'])
        ->name('stocks.index')->middleware('permission:stocks,view');

    Route::get('stocks/movements', [StockController::class, 'movements'])
        ->name('stocks.movements')->middleware('permission:stocks,view');

    Route::get('stocks/card', [StockController::class, 'card'])
        ->name('stocks.card')->middleware('permission:stocks,view');

    Route::get('stocks/transfer', [StockController::class, 'transferCreate'])
        ->name('stocks.transfer')->middleware('permission:stocks,create');

    Route::post('stocks/transfer', [StockController::class, 'transferStore'])
        ->name('stocks.transfer.store')->middleware('permission:stocks,create');

    Route::put('stocks/min/{id}', [StockController::class, 'updateMin'])
        ->name('stocks.min')->middleware('permission:stocks,update')->whereNumber('id');

    // Stock opname
    Route::get('opnames', [OpnameController::class, 'index'])
        ->name('opnames.index')->middleware('permission:opnames,view');

    Route::get('opnames/create', [OpnameController::class, 'create'])
        ->name('opnames.create')->middleware('permission:opnames,create');

    Route::post('opnames', [OpnameController::class, 'store'])
        ->name('opnames.store')->middleware('permission:opnames,create');

    Route::get('opnames/{id}', [OpnameController::class, 'show'])
        ->name('opnames.show')->middleware('permission:opnames,view')->whereNumber('id');

    Route::get('opnames/{id}/print', [OpnameController::class, 'print'])
        ->name('opnames.print')->middleware('permission:opnames,view')->whereNumber('id');

    Route::get('opnames/{id}/edit', [OpnameController::class, 'edit'])
        ->name('opnames.edit')->middleware('permission:opnames,update')->whereNumber('id');

    Route::put('opnames/{id}', [OpnameController::class, 'update'])
        ->name('opnames.update')->middleware('permission:opnames,update')->whereNumber('id');

    // Hapus draft memakai hak "ubah" (opname selesai tidak bisa dihapus)
    Route::delete('opnames/{id}', [OpnameController::class, 'destroy'])
        ->name('opnames.destroy')->middleware('permission:opnames,update')->whereNumber('id');
        // Laporan (hak akses modul "reports")
    Route::get('reports', [ReportController::class, 'index'])
        ->name('reports.index')->middleware('permission:reports,view');

    Route::get('reports/print', [ReportController::class, 'print'])
        ->name('reports.print')->middleware('permission:reports,view');

    Route::get('reports/pdf', [ReportController::class, 'pdf'])
        ->name('reports.pdf')->middleware('permission:reports,view');

    Route::get('reports/excel', [ReportController::class, 'excel'])
        ->name('reports.excel')->middleware('permission:reports,view');
        // Audit log (khusus Admin)
    Route::get('audit', [AuditController::class, 'index'])
        ->name('audit.index')->middleware('permission:audit,view');
    Route::get('audit/export', [AuditController::class, 'export'])
        ->name('audit.export')->middleware('permission:audit,view');
    Route::get('audit/{id}', [AuditController::class, 'show'])
        ->name('audit.show')->middleware('permission:audit,view')->whereNumber('id');

    // Pengaturan sistem (khusus Admin)
    Route::get('settings', [SettingController::class, 'index'])
        ->name('settings.index')->middleware('permission:settings,view');
    Route::put('settings/profile', [SettingController::class, 'updateProfile'])
        ->name('settings.profile')->middleware('permission:settings,update');
    Route::put('settings/config', [SettingController::class, 'updateConfig'])
        ->name('settings.config')->middleware('permission:settings,update');

    Route::post('settings/backup', [SettingController::class, 'runBackup'])
        ->name('settings.backup.run')->middleware('permission:settings,update');
    Route::put('settings/backup/schedule', [SettingController::class, 'updateSchedule'])
        ->name('settings.backup.schedule')->middleware('permission:settings,update');
    Route::get('settings/backup/{id}/download', [SettingController::class, 'download'])
        ->name('settings.backup.download')->middleware('permission:settings,update')->whereNumber('id');
    Route::post('settings/backup/{id}/restore', [SettingController::class, 'restore'])
        ->name('settings.backup.restore')->middleware('permission:settings,update')->whereNumber('id');
    Route::delete('settings/backup/{id}', [SettingController::class, 'destroy'])
        ->name('settings.backup.destroy')->middleware('permission:settings,update')->whereNumber('id');
    // Manajemen pengguna
    Route::get('users', [UserController::class, 'index'])
        ->name('users.index')->middleware('permission:users,view');

    Route::get('users/create', [UserController::class, 'create'])
        ->name('users.create')->middleware('permission:users,create');

    Route::post('users', [UserController::class, 'store'])
        ->name('users.store')->middleware('permission:users,create');

    // Hak akses (khusus Admin, dicek lagi di AccessController)
    Route::get('users/access', [AccessController::class, 'index'])
        ->name('users.access')->middleware('permission:users,update');

    Route::put('users/access', [AccessController::class, 'update'])
        ->name('users.access.update')->middleware('permission:users,update');

    Route::get('users/{id}/edit', [UserController::class, 'edit'])
        ->name('users.edit')->middleware('permission:users,update')->whereNumber('id');

    Route::put('users/{id}', [UserController::class, 'update'])
        ->name('users.update')->middleware('permission:users,update')->whereNumber('id');

    Route::delete('users/{id}', [UserController::class, 'destroy'])
        ->name('users.destroy')->middleware('permission:users,delete')->whereNumber('id');
});

// Lupa & reset kata sandi bawaan Breeze
require __DIR__.'/auth.php';