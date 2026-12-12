@extends('layouts.admin')

@section('title', 'Edit Akun Divisi')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Edit Akun & Akses: {{ $division->division_name }}</h1>
            <p class="text-sm text-stone-500">Perbarui data login atau ubah menu yang boleh diakses oleh divisi ini</p>
        </div>
        <a href="{{ route('divisions.index') }}" class="text-sm text-stone-600 hover:text-stone-900 flex items-center gap-1">
            &larr; Kembali ke daftar divisi
        </a>
    </div>

    <form method="POST" action="{{ route('divisions.update', $division) }}" class="space-y-6">
        @csrf
        @method('PUT')

        @include('divisions._form', ['division' => $division])

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('divisions.index') }}" class="px-5 py-2.5 rounded-lg border border-stone-300 bg-white text-stone-700 text-sm font-medium hover:bg-stone-50">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow-xs flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Simpan Perubahan Akses
            </button>
        </div>
    </form>
</div>
@endsection
