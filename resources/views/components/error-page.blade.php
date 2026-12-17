@props(['code', 'title', 'text'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} - {{ $title }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-indigo-50 via-violet-50 to-pink-50 p-4">
    <div class="w-full max-w-md rounded-3xl bg-white p-10 text-center shadow-xl">
        <p class="bg-gradient-to-r from-indigo-500 to-violet-600 bg-clip-text text-7xl font-extrabold text-transparent">{{ $code }}</p>
        <h1 class="mt-2 text-xl font-bold text-slate-900">{{ $title }}</h1>
        <p class="mt-2 text-sm text-slate-500">{{ $text }}</p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="javascript:history.back()" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold">Kembali</a>
            <a href="{{ url('/dashboard') }}" class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">Ke Dashboard</a>
        </div>
    </div>
</body>
</html>