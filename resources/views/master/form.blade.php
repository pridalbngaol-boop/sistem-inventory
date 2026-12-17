@extends('layouts.app')

@php
    $isEdit = $record->exists;
    $module = $cfg['module'];
    $input  = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

@section('title', ($isEdit ? 'Ubah ' : 'Tambah ') . $cfg['title'])
@section('breadcrumb', $cfg['breadcrumb'] . ' / ' . ($isEdit ? 'Ubah' : 'Tambah'))

@section('content')
<form method="POST"
      action="{{ $isEdit ? route($module . '.update', $record->id) : route($module . '.store') }}"
      x-data="{ loading: false }" @submit="loading = true"
      class="rounded-2xl bg-white p-6 shadow">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="grid gap-5 md:grid-cols-2">
        {{-- Kode otomatis, tidak bisa diubah --}}
        <div>
            <label class="mb-1 block text-sm font-semibold">Kode {{ ucfirst($cfg['label']) }}</label>
            <input type="text" value="{{ $record->code ?: $nextCode }}" readonly
                   class="{{ $input }} bg-slate-100 text-slate-500">
        </div>

        @foreach ($cfg['fields'] as $f)
            @php
                $name  = $f['name'];
                $type  = $f['type'] ?? 'text';
                $value = old($name, $record->{$name});
                if (is_bool($value)) { $value = (int) $value; }
            @endphp

            <div class="{{ $type === 'textarea' ? 'md:col-span-2' : '' }}">
                <label class="mb-1 block text-sm font-semibold">
                    {{ $f['label'] }} @if (!empty($f['required'])) <span class="text-red-500">*</span> @endif
                </label>

                @if ($type === 'textarea')
                    <textarea name="{{ $name }}" rows="4" placeholder="{{ $f['placeholder'] ?? '' }}"
                              class="{{ $input }}">{{ $value }}</textarea>
                @elseif ($type === 'select')
                    <select name="{{ $name }}" class="{{ $input }}">
                        @foreach ($f['options'] as $val => $text)
                            <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $text }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}"
                           placeholder="{{ $f['placeholder'] ?? '' }}" class="{{ $input }}">
                @endif

                @error($name)
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </div>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route($module . '.index') }}"
           class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Simpan</span>
            <span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endsection