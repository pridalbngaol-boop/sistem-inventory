@php
    $user = auth()->user();

    // [label, nama route, modul hak akses, warna titik]
    $menus = [
        ['Dashboard',            'dashboard',           null,         'bg-indigo-400'],
        ['Manajemen Pengguna',   'users.index',         'users',      'bg-emerald-400'],
        ['Master Data Barang',   'items.index',         'items',      'bg-amber-400'],
        ['Kategori Barang',      'categories.index',    'categories', 'bg-rose-400'],
        ['Satuan Barang',        'units.index',         'units',      'bg-violet-400'],
        ['Data Supplier',        'suppliers.index',     'suppliers',  'bg-indigo-400'],
        ['Data Lokasi / Gudang', 'locations.index',     'locations',  'bg-emerald-400'],
        ['Barang Masuk',         'incoming.index',      'incoming',   'bg-amber-400'],
        ['Barang Keluar',        'outgoing.index',      'outgoing',   'bg-rose-400'],
        ['Manajemen Stok',       'stocks.index',        'stocks',     'bg-violet-400'],
        ['Stock Opname',         'opnames.index',       'opnames',    'bg-indigo-400'],
        ['Laporan',              'reports.index',       'reports',    'bg-emerald-400'],
        ['Notifikasi',           'notifications.index', null,         'bg-amber-400'],
        ['Pengaturan Sistem',    'settings.index',      'settings',   'bg-rose-400'],
        ['Audit Log',            'audit.index',         'audit',      'bg-violet-400'],
    ];
@endphp

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-40 w-72 transform overflow-y-auto bg-gradient-to-b from-[#1E1B4B] to-[#0F172A] text-slate-200 transition-transform duration-200">

    <div class="flex items-center gap-3 px-5 py-5">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 font-bold text-white">SI</div>
        <span class="text-lg font-extrabold tracking-wide text-white">SISTEM INVENTORY</span>
    </div>

    <p class="px-6 pb-2 text-xs font-semibold uppercase text-slate-400">Menu</p>

    <nav class="space-y-1 px-3 pb-12">
        @foreach ($menus as [$label, $route, $module, $dot])
            {{-- Sembunyikan menu jika tanpa hak lihat (keamanan sebenarnya tetap di middleware) --}}
            @continue($module && !$user->canAccess($module, 'view'))
            {{-- Menu yang modulnya belum dibuat disembunyikan dulu --}}
            @continue(!Route::has($route))

            @php $active = request()->routeIs($route) || request()->routeIs(Str::before($route, '.') . '.*'); @endphp

            <a href="{{ route($route) }}"
               class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition
                      {{ $active ? 'bg-gradient-to-r from-indigo-500 to-violet-600 font-semibold text-white shadow-lg' : 'hover:bg-white/10' }}">
                <span class="h-2 w-2 rounded-full {{ $dot }}"></span>
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <p class="absolute bottom-4 left-6 text-xs text-slate-500">v1.0.0</p>
</aside>