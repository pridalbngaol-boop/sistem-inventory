@php $logo = \App\Models\Setting::get('org_logo'); @endphp

<div class="mx-auto mb-3 flex h-16 w-24 items-center justify-center overflow-hidden rounded-xl {{ $logo ? '' : 'border bg-slate-100' }}">
    @if ($logo)
        <img src="{{ asset('storage/' . $logo) }}" alt="Logo" class="max-h-full max-w-full object-contain">
    @else
        <span class="text-sm text-slate-400">LOGO</span>
    @endif
</div>