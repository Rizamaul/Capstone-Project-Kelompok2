
@extends('layouts.dosen')
@section('title', 'Detail Lowongan')

@section('content')
<div class="min-w-0">

    {{-- Tombol kembali --}}
    <a href="{{ route('dosen.lowongan.index') }}"
       class="text-sm font-bold text-[#2058B2] hover:underline">
        ← Kembali ke kelola lowongan
    </a>

    @if(session('success'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    {{-- Layout utama --}}
    <div class="mt-5 grid min-w-0 grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">

        {{-- ===== Konten Utama ===== --}}
        <section class="min-w-0 max-w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

            {{-- Badge & Judul --}}
            <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-bold text-[#2058B2]">
                {{ $lowongan['kode'] ?? 'MK' }} · {{ $lowongan['sks'] ?? 3 }} SKS
            </span>

            <h1 class="mt-4 break-words text-2xl font-extrabold text-gray-900 sm:text-3xl [overflow-wrap:anywhere]">
                {{ $lowongan['nama'] ?? 'Lowongan' }}
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Rekrutmen asisten praktikum · {{ $lowongan['dosen'] ?? 'Dosen pengampu' }}
            </p>

            <div class="my-7 border-t border-slate-100"></div>

            {{-- Tentang Mata Kuliah --}}
            <h2 class="text-lg font-extrabold text-gray-900">
                Tentang mata kuliah
            </h2>

            <p class="mt-3 min-w-0 text-sm leading-7 text-slate-600 whitespace-pre-line [overflow-wrap:anywhere]">
                {{ $lowongan['deskripsi'] ?: 'Tidak ada deskripsi.' }}
            </p>

            {{-- Syarat --}}
            <h2 class="mt-7 text-lg font-extrabold text-gray-900">
                Syarat pendaftaran
            </h2>

            <div class="mt-3 min-w-0 space-y-2 text-sm leading-6 text-slate-600">

                @if(!empty($lowongan['syarat_nilai']))
                    <p class="[overflow-wrap:anywhere]">
                        <span class="font-semibold text-gray-800">Nilai minimum:</span>
                        {{ $lowongan['syarat_nilai'] }}
                    </p>
                @endif

                @if(!empty($lowongan['syarat_ipk']))
                    <p>
                        <span class="font-semibold text-gray-800">IPK minimum:</span>
                        {{ number_format((float) $lowongan['syarat_ipk'], 2, ',', '.') }}
                    </p>
                @endif

                <p class="whitespace-pre-line [overflow-wrap:anywhere]">
                    {{ $lowongan['persyaratan'] ?: 'Tidak ada persyaratan tambahan.' }}
                </p>

            </div>

            {{-- Dokumen --}}
            <h2 class="mt-7 text-lg font-extrabold text-gray-900">
                Dokumen yang diperlukan
            </h2>

            <div class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">

                @forelse($lowongan['berkas_diminta'] ?? [] as $doc)
                    <div class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 p-4">

                        <span class="shrink-0 rounded-lg bg-red-50 p-2 text-sm font-extrabold text-red-600">
                            PDF
                        </span>

                        <span class="min-w-0 break-words text-sm font-semibold text-gray-800 [overflow-wrap:anywhere]">
                            {{ $doc }}
                        </span>

                    </div>
                @empty
                    <p class="text-sm text-slate-500">
                        Tidak ada dokumen tambahan yang diminta.
                    </p>
                @endforelse

            </div>

        </section>

        {{-- ===== Sidebar Ringkasan ===== --}}
        <aside class="h-fit min-w-0 max-w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

            {{-- Status --}}
            @php($isAktif = ($lowongan['status'] ?? 'aktif') === 'aktif')

            <span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $isAktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                {{ $isAktif ? 'Dibuka' : 'Ditutup' }}
            </span>

            <h2 class="mt-5 text-lg font-extrabold text-gray-900">
                Ringkasan Lowongan
            </h2>

            {{-- Detail list --}}
            <dl class="mt-4 min-w-0 space-y-4 text-sm">

                @foreach([
                    ['Tenggat', $lowongan['tenggat_label'] ?? $lowongan['tenggat'] ?? '-'],
                    ['Kuota', ($lowongan['terisi'] ?? 0) . ' / ' . ($lowongan['kuota'] ?? 0) . ' asisten'],
                    ['Honor', !empty($lowongan['honor']) ? 'Rp ' . number_format((int) $lowongan['honor'], 0, ',', '.') . ' / jam' : 'Sesuai SK Dekanat'],
                    ['Dosen Pengampu', $lowongan['dosen'] ?? 'Dosen pengampu'],
                    ['Jadwal', $lowongan['jadwal'] ?? 'Belum diatur'],
                    ['Kelas', $lowongan['kelas'] ?: 'Belum ditentukan'],
                    ['Semester', $lowongan['semester'] ?: 'Belum ditentukan'],
                ] as $row)

                    <div class="flex min-w-0 justify-between gap-4 border-b border-slate-100 pb-3">

                        <dt class="shrink-0 text-slate-500">
                            {{ $row[0] }}
                        </dt>

                        <dd class="min-w-0 break-words text-right font-bold text-gray-900 [overflow-wrap:anywhere]">
                            {{ $row[1] }}
                        </dd>

                    </div>

                @endforeach

            </dl>

            {{-- Tombol aksi --}}
            <div class="mt-6 space-y-2.5">

                <a href="{{ route('dosen.lowongan.edit', $lowongan['id']) }}"
                   class="block rounded-xl bg-[#2058B2] px-4 py-3 text-center text-sm font-bold text-white transition-colors hover:bg-blue-800">
                    Edit Lowongan
                </a>

                <form action="{{ route('dosen.lowongan.toggle-status', $lowongan['id']) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <input type="hidden" name="status" value="{{ ($lowongan['status_aktif'] ?? 'aktif') === 'aktif' ? 'tutup' : 'aktif' }}">

                    <button type="submit"
                            class="w-full cursor-pointer rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                        {{ ($lowongan['status_aktif'] ?? 'aktif') === 'aktif' ? 'Tutup Lowongan' : 'Buka Lowongan' }}
                    </button>
                </form>

                <a href="{{ route('dosen.pendaftar.index') }}"
                   class="block rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                    Lihat Pendaftar ({{ $lowongan['total_pendaftar'] ?? 0 }})
                </a>

                @if(($lowongan['total_pendaftar'] ?? 0) === 0)
                    <form action="{{ route('dosen.lowongan.destroy', $lowongan['id']) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus pengumuman ini?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                class="w-full cursor-pointer rounded-xl border border-red-200 px-4 py-2.5 text-center text-sm font-semibold text-red-700 transition-colors hover:bg-red-50">
                            Hapus Lowongan
                        </button>
                    </form>
                @endif

            </div>

        </aside>

    </div>

</div>
@endsection
