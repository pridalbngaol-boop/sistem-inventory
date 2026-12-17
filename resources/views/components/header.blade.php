@php
    $me     = auth()->user();
    $unread = \App\Services\NotificationService::unreadCount($me);
    $latest = \App\Services\NotificationService::latestUnread($me, 3);
@endphp

<header class="sticky top-0 z-20 flex items-center justify-between bg-white px-6 py-3 shadow-sm">
    <button @click="sidebarOpen = true" class="rounded-lg p-2 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">☰</button>
    <div class="hidden lg:block"></div>

    <div class="flex items-center gap-3">
        {{-- Notifikasi --}}
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" type="button"
                    class="rounded-full bg-amber-100 px-4 py-1.5 text-sm font-semibold text-amber-800">
                ● Notifikasi ({{ $unread }})
            </button>

            <div x-show="open" @click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <span class="font-bold">Notifikasi</span>
                    @if ($unread > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="text-xs text-slate-500 hover:text-indigo-700">Tandai dibaca</button>
                        </form>
                    @endif
                </div>

                @forelse ($latest as $n)
                    <a href="{{ route('notifications.open', $n->id) }}"
                       class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 hover:bg-slate-50">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold
                                     {{ $n->type === 'low_stock' ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700' }}">
                            {{ $n->type === 'low_stock' ? '!' : 'i' }}
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-slate-800">{{ $n->title }}</span>
                            <span class="block text-xs text-slate-500">{{ $n->created_at->diffForHumans() }}</span>
                        </span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-sm text-slate-400">Tidak ada notifikasi baru.</p>
                @endforelse

                <div class="p-3 text-center">
                    <a href="{{ route('notifications.index') }}"
                       class="inline-block rounded-xl border border-slate-300 px-5 py-2 text-sm font-semibold hover:bg-slate-50">
                        Lihat Semua Notifikasi
                    </a>
                </div>
            </div>
        </div>

        {{-- Menu profil --}}
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" type="button"
                    class="flex items-center gap-2 rounded-full bg-indigo-50 px-4 py-1.5 text-sm font-semibold text-indigo-900">
                <span class="h-5 w-5 rounded-full bg-gradient-to-br from-fuchsia-500 to-violet-600"></span>
                {{ $me->name }} ▾
            </button>

            <div x-show="open" @click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-52 overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-700 text-sm text-white shadow-xl">
                <a href="{{ route('profile.edit', ['tab' => 'profile']) }}" class="block px-4 py-2.5 hover:bg-white/10">Profil Saya</a>
                <a href="{{ route('profile.edit', ['tab' => 'password']) }}" class="block px-4 py-2.5 hover:bg-white/10">Ubah Kata Sandi</a>
                <a href="{{ route('profile.edit', ['tab' => 'account']) }}" class="block px-4 py-2.5 hover:bg-white/10">Pengaturan Akun</a>
                <button type="button"
                        @click="open = false; $dispatch('confirm-open', {
                            title: 'Konfirmasi Logout',
                            message: 'Apakah Anda yakin ingin keluar dari sistem?',
                            confirmText: 'Ya, Logout',
                            action: '{{ route('logout') }}',
                            method: 'POST',
                            danger: false })"
                        class="block w-full bg-white/20 px-4 py-2.5 text-left hover:bg-white/30">
                    Logout
                </button>
            </div>
        </div>
    </div>
</header>