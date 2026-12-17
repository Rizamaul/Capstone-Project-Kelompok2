@extends('layouts.dosen')

@section('content')
<div x-data="{ selectedJobId: null }" @keydown.escape.window="selectedJobId = null">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#2058B2]">Pendaftar Asisten Praktikum</h1>
            <p class="mt-1 text-sm text-gray-500">Pilih mata kuliah untuk melihat mahasiswa yang mendaftar, lalu klik baris mahasiswa untuk membuka detailnya.</p>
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

    <div class="space-y-4">
        @forelse($lowongans as $lowongan)
            <section class="overflow-hidden rounded-2xl border bg-white shadow-xs transition-all"
                     :class="selectedJobId === {{ $lowongan->id }} ? 'border-[#1E5EFF] shadow-md' : 'border-gray-200 hover:border-[#1E5EFF]/70'">
                <!-- Baris / Kartu Mata Kuliah (Klik untuk tampilkan pendaftar) -->
                <button type="button"
                        @click="selectedJobId = selectedJobId === {{ $lowongan->id }} ? null : {{ $lowongan->id }}"
                        :aria-expanded="selectedJobId === {{ $lowongan->id }} ? 'true' : 'false'"
                        aria-label="Lihat pendaftar {{ $lowongan->mata_kuliah }}"
                        class="flex w-full cursor-pointer flex-col gap-3 p-5 text-left transition-colors hover:bg-blue-50/25 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-gray-900">{{ $lowongan->mata_kuliah }}</h2>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $lowongan->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $lowongan->status_aktif ? 'Dibuka' : 'Ditutup' }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">Kode {{ $lowongan->kode }} · {{ $lowongan->semester ?? 'Semester tidak ditentukan' }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <span class="rounded-xl bg-[#EDF5FF] px-3 py-1.5 text-xs font-bold text-[#1E5EFF]">
                            {{ $lowongan->pendaftarans_count }} pendaftar
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1E5EFF]">
                            <span x-text="selectedJobId === {{ $lowongan->id }} ? 'Tutup Daftar' : 'Lihat Pendaftar'">Lihat Pendaftar</span>
                            <svg :class="selectedJobId === {{ $lowongan->id }} ? 'rotate-180' : ''"
                                 class="h-4 w-4 transition-transform duration-200"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24"
                                 aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </span>
                    </div>
                </button>

                <!-- Daftar Mahasiswa Pendaftar (Muncul saat Mata Kuliah ditekan) -->
                <div x-show="selectedJobId === {{ $lowongan->id }}"
                     x-cloak
                     x-transition
                     class="border-t border-gray-100 bg-[#F8FAFC]">
                    @if($lowongan->pendaftarans->isNotEmpty())
                        <div class="hidden sm:grid grid-cols-12 gap-4 border-b border-gray-200/80 bg-[#F0F5FD] px-5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#1E5EFF]">
                            <div class="col-span-5">Mahasiswa</div>
                            <div class="col-span-3">NIM</div>
                            <div class="col-span-2">Status</div>
                            <div class="col-span-2 text-right">Detail</div>
                        </div>

                        <div class="divide-y divide-gray-200/70">
                            @foreach($lowongan->pendaftarans as $pendaftaran)
                                @php
                                    $statusClass = match($pendaftaran->status) {
                                        'disetujui' => 'bg-emerald-50 text-emerald-700',
                                        'ditolak' => 'bg-red-50 text-red-700',
                                        default => 'bg-amber-50 text-amber-700',
                                    };
                                @endphp
                                <a href="{{ route('dosen.pendaftar.show', $pendaftaran) }}"
                                   class="grid grid-cols-1 sm:grid-cols-12 sm:items-center gap-2 sm:gap-4 px-5 py-3.5 transition-colors hover:bg-blue-50/70 cursor-pointer group">
                                    <div class="sm:col-span-5 flex items-center gap-3 min-w-0">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-[#1E5EFF]">
                                            {{ strtoupper(substr($pendaftaran->nama, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-gray-900 group-hover:text-[#1E5EFF]">{{ $pendaftaran->nama }}</p>
                                            @if($pendaftaran->mahasiswa)
                                                <p class="truncate text-xs text-gray-500">{{ $pendaftaran->mahasiswa->email }}</p>
                                            @else
                                                <p class="text-xs text-amber-700">Akun pelamar belum terhubung.</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="sm:col-span-3 text-xs font-medium text-gray-600">
                                        <span class="sm:hidden font-semibold text-gray-400">NIM: </span>{{ $pendaftaran->nim }}
                                    </div>

                                    <div class="sm:col-span-2">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                            {{ ucfirst($pendaftaran->status) }}
                                        </span>
                                    </div>

                                    <div class="sm:col-span-2 text-right text-xs font-bold text-[#1E5EFF] group-hover:translate-x-0.5 transition-transform">
                                        Lihat Detail →
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="p-8 text-center">
                            <p class="font-semibold text-sm text-gray-800">Belum ada pendaftar untuk mata kuliah ini.</p>
                            <p class="mt-1 text-xs text-gray-500">Daftar mahasiswa akan tampil di sini setelah ada yang mendaftar.</p>
                        </div>
                    @endif
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
                <h2 class="font-bold text-gray-900">Belum ada lowongan</h2>
                <p class="mt-2 text-sm text-gray-500">Lowongan yang Anda buat akan tampil di sini.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
