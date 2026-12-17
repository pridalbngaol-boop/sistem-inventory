{{-- Modal konfirmasi reusable. Dipanggil lewat event 'confirm-open' --}}
<div x-data="{ show: false, title: '', message: '', confirmText: 'Ya', action: '', method: 'POST', danger: false }"
     @confirm-open.window="
        show = true;
        title = $event.detail.title;
        message = $event.detail.message;
        confirmText = $event.detail.confirmText ?? 'Ya';
        action = $event.detail.action;
        method = $event.detail.method ?? 'POST';
        danger = $event.detail.danger ?? false"
     x-show="show" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">

    <div @click.outside="show = false" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="bg-indigo-50 px-6 py-3 font-bold text-indigo-800" x-text="title"></div>
        <p class="px-6 py-5 text-sm text-slate-700" x-text="message"></p>

        <form :action="action" method="POST" class="flex justify-end gap-3 px-6 pb-5">
            @csrf
            <input type="hidden" name="_method" :value="method">
            <button type="button" @click="show = false"
                    class="rounded-xl border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</button>
            <button type="submit"
                    :class="danger ? 'bg-red-600' : 'bg-gradient-to-r from-indigo-500 to-violet-600'"
                    class="rounded-xl px-5 py-2 text-sm font-semibold text-white" x-text="confirmText"></button>
        </form>
    </div>
</div>