@extends('layouts.dosen')

@section('content')
<div x-data="{ createModalOpen: {{ ($errors->any() || request()->boolean('buat')) ? 'true' : 'false' }} }">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#2058B2]">Daftar Lowongan Asisten</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola pengumuman dan status rekrutmen asisten praktikum.</p>
            @if(request('q'))
                <a href="{{ route('dosen.lowongan.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#1E5EFF] hover:underline">
                    Reset pencarian "{{ request('q') }}" ✕
                </a>
            @endif
        </div>
        <button type="button"
                @click="createModalOpen = true"
                class="bg-[#2058B2] text-white px-4 py-3 rounded-lg text-sm font-semibold hover:bg-blue-700 cursor-pointer">
            + Buat Pengumuman
        </button>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-4">
        @foreach($lowongans as $lowongan)
            <article onclick="window.location.href='{{ route('dosen.lowongan.show', $lowongan['id']) }}'"
                     class="min-w-0 overflow-hidden bg-white border border-gray-200 rounded-2xl p-5 shadow-xs hover:border-[#1E5EFF] hover:shadow-md cursor-pointer transition-all group">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ ($lowongan['status'] ?? 'aktif') === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                            {{ ucfirst($lowongan['status'] ?? 'aktif') }}
                        </span>
                        <span class="text-xs font-medium text-gray-500">{{ $lowongan['kode'] ?? 'MK' }}</span>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900 group-hover:text-[#1E5EFF] transition-colors break-words [overflow-wrap:anywhere]">{{ $lowongan['nama'] ?? 'Lowongan' }}</h2>
                    <p class="text-sm text-gray-500 mt-1 break-words [overflow-wrap:anywhere] line-clamp-3">{{ $lowongan['deskripsi'] ?? 'Deskripsi belum tersedia.' }}</p>
                    <p class="mt-2 text-sm text-gray-500">{{ $lowongan['total_pendaftar'] }} pendaftar · {{ $lowongan['terisi'] }}/{{ $lowongan['kuota'] }} kuota terisi</p>
                </div>
            </article>
        @endforeach
        @if($lowongans === [])
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
                <h2 class="font-bold text-gray-900">Belum ada lowongan</h2>
                <p class="mt-2 text-sm text-gray-500">Buat pengumuman pertama untuk mulai menerima pendaftar.</p>
            </div>
        @endif
    </div>

    <!-- MODAL POPUP: BUAT LOWONGAN BARU -->
    <div x-show="createModalOpen"
         x-cloak
         @keydown.escape.window="createModalOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
        <div @click.away="if (! $event.target.closest('.flatpickr-calendar')) createModalOpen = false"
             class="bg-white rounded-3xl max-w-4xl w-full shadow-2xl border border-gray-100 max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between px-6 py-5 border-b border-gray-100 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-[#2058B2]">Buat Lowongan Asisten Praktikum</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Isi informasi mata kuliah dan persyaratan rekrutmen.</p>
                </div>
                <button type="button"
                        @click="createModalOpen = false"
                        aria-label="Tutup modal"
                        class="w-8 h-8 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-700 font-bold flex items-center justify-center cursor-pointer">
                    ✕
                </button>
            </div>

            <form action="{{ route('dosen.lowongan.store') }}" method="POST" class="p-6 overflow-y-auto space-y-5">
                @csrf

                @if($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                        <p class="font-bold">Periksa kembali formulir:</p>
                        <ul class="mt-2 list-inside list-disc">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @include('dosen.lowongan._form', ['lowongan' => null])

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button"
                            @click="createModalOpen = false"
                            class="rounded-lg border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-lg bg-[#2058B2] px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 cursor-pointer">
                        Publikasikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
