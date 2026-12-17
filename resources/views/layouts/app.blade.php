<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Sistem Inventory</title>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F6FB] text-slate-800" style="font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;">
<div x-data="{ sidebarOpen: false }" class="min-h-screen">

    {{-- Sidebar (bisa dilipat di tablet/mobile) --}}
    <x-sidebar />

    {{-- Overlay saat sidebar terbuka di mobile --}}
    <div x-show="sidebarOpen" @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden" x-cloak></div>

    <div class="lg:ml-72">
        <x-header />

        <main class="p-6">
            {{-- Judul + breadcrumb --}}
            <div class="mb-6 border-b border-slate-200 pb-3">
                <h1 class="text-3xl font-bold text-slate-900">@yield('title')</h1>
                <p class="text-sm text-slate-500">@yield('breadcrumb')</p>
            </div>

            {{-- Flash message --}}
                      {{-- Flash message: hilang otomatis setelah 6 detik --}}
            @foreach (['success' => 'emerald', 'error' => 'red'] as $type => $color)
                @if (session($type))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition
                         class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-{{ $color }}-300 bg-{{ $color }}-50 px-4 py-3 text-sm text-{{ $color }}-800">
                        <span>{{ session($type) }}</span>
                        <button type="button" @click="show = false" class="font-bold" aria-label="Tutup">×</button>
                    </div>
                @endif
            @endforeach

            {{-- Konten halaman --}}

            @yield('content')
        </main>
    </div>

    <x-modal-confirm />
</div>
</body>
</html>