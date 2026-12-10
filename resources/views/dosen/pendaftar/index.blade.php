@extends('layouts.dosen')

@section('content')
<div x-data="{ selectedJobId: null }" @keydown.escape.window="selectedJobId = null">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#2058B2]">Pendaftar Asisten Praktikum</h1>
            <p class="mt-1 text-sm text-gray-500">Pilih lowongan untuk melihat dan meninjau para pendaftarnya.</p>
        </div>
        @if(request('q'))
            <a href="{{ route('dosen.pendaftar.index') }}" class="text-xs font-semibold text-[#1E5EFF] hover:underline">
                Reset pencarian "{{ request('q') }}" ✕
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @forelse($lowongans as $lowongan)
        <article class="mb-4 flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-[#1E5EFF] hover:shadow-md sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-gray-900">{{ $lowongan->mata_kuliah }}</h2>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $lowongan->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $lowongan->status_aktif ? 'Dibuka' : 'Ditutup' }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-500">Kode {{ $lowongan->kode }} · {{ $lowongan->semester ?? 'Semester tidak ditentukan' }}</p>
                <p class="mt-2 text-sm font-medium text-gray-700">{{ $lowongan->pendaftarans_count }} pendaftar</p>
            </div>
            <button type="button"
                    @click="selectedJobId = {{ $lowongan->id }}"
                    aria-label="Lihat pendaftar {{ $lowongan->mata_kuliah }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#1E5EFF] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E5EFF]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.824-1M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.824-1M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                Lihat Pendaftar
            </button>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
            <h2 class="font-bold text-gray-900">Belum ada lowongan</h2>
            <p class="mt-2 text-sm text-gray-500">Lowongan yang Anda buat akan tampil di sini.</p>
        </div>
    @endforelse

    @foreach($lowongans as $lowongan)
        <div x-show="selectedJobId === {{ $lowongan->id }}"
             x-cloak
             x-transition.opacity
             @click.self="selectedJobId = null"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900/50 p-4">
            <section role="dialog"
                     aria-modal="true"
                     aria-labelledby="applicants-modal-title-{{ $lowongan->id }}"
                     class="max-h-[85vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-gray-200 bg-white p-5 sm:p-6">
                    <div class="min-w-0">
                        <h2 id="applicants-modal-title-{{ $lowongan->id }}" class="text-lg font-bold text-gray-900 sm:text-xl">
                            Pendaftar — {{ $lowongan->mata_kuliah }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">{{ $lowongan->pendaftarans_count }} pendaftar untuk lowongan ini</p>
                    </div>
                    <button type="button"
                            @click="selectedJobId = null"
                            aria-label="Tutup daftar pendaftar"
                            class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E5EFF]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="space-y-3 p-5 sm:p-6">
                    @forelse($lowongan->pendaftarans as $pendaftaran)
                        <article class="flex flex-col gap-3 rounded-xl border border-gray-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-gray-900">{{ $pendaftaran->nama }}</h3>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $pendaftaran->status === 'menunggu' ? 'bg-amber-50 text-amber-700' : ($pendaftaran->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700') }}">
                                        {{ ucfirst($pendaftaran->status) }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">NIM {{ $pendaftaran->nim }}</p>
                                @if($pendaftaran->mahasiswa)
                                    <p class="mt-1 break-all text-xs text-gray-600">{{ $pendaftaran->mahasiswa->email }}</p>
                                @else
                                    <p class="mt-1 text-xs text-amber-700">Akun pelamar belum terhubung.</p>
                                @endif
                            </div>
                            <a href="{{ route('dosen.pendaftar.show', $pendaftaran) }}"
                               class="inline-flex shrink-0 items-center justify-center rounded-lg border border-[#1E5EFF] px-3 py-2 text-sm font-semibold text-[#1E5EFF] transition hover:bg-blue-50">
                                Tinjau Pendaftaran
                            </a>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center">
                            <p class="font-semibold text-gray-800">Belum ada pendaftar untuk lowongan ini.</p>
                            <p class="mt-1 text-sm text-gray-500">Daftar ini akan terisi setelah mahasiswa mendaftar.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endforeach
</div>
@endsection
