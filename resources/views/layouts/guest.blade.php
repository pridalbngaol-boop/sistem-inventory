<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') - Sistem Inventory</title>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-hidden bg-gradient-to-br from-indigo-50 via-violet-50 to-pink-50"
      style="font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;">

    {{-- Lingkaran dekoratif seperti di desain --}}
    <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-indigo-200/50"></div>
    <div class="absolute -bottom-24 -left-24 h-96 w-96 rounded-full bg-fuchsia-200/50"></div>

    <div class="relative flex min-h-screen flex-col items-center justify-center p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl">
            {{-- Mendukung @extends (yield) maupun <x-guest-layout> bawaan Breeze (slot) --}}
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </div>
        <p class="mt-6 text-xs text-slate-500">© {{ date('Y') }} {{ \App\Models\Setting::get('org_name', 'Nama Organisasi') }}. All rights reserved.</p>
    </div>
</body>
</html>