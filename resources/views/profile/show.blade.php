@extends($portalLayout)

@section('title', 'Profil Saya')

@section('content')
@php
    $isDosen = ($portal ?? 'mahasiswa') === 'dosen';
    $backRoute = $isDosen ? route('dosen.dashboard') : route('mahasiswa.dashboard');
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    {{-- Notifikasi Sukses --}}
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                <span class="font-medium">{{ session('status') }}</span>
            </div>
        </div>
    @endif

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Profil Pengguna</h1>
            <p class="text-sm text-gray-500 mt-1">Informasi identitas dan detail akun Anda pada portal ASSISTIN.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ $backRoute }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                <span>Kembali</span>
            </a>

            <a href="{{ route('profile.edit') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1E5EFF] text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                <span>Edit Profil</span>
            </a>
        </div>
    </div>

    {{-- Kartu Utama Profil --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-xs">
        <div class="h-28 bg-gradient-to-r from-[#1E5EFF] via-[#2058B2] to-[#173F82]"></div>

        <div class="px-6 sm:px-8 pb-8">
            <div class="-mt-12 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div class="flex items-end gap-4">
                    <img src="{{ $user->avatar_url }}"
                         alt="{{ $user->name }}"
                         class="w-24 h-24 rounded-2xl border-4 border-white bg-white object-cover shadow-md">
                    <div class="pb-1">
                        <h2 class="text-xl font-bold text-gray-900">{{ $user->name }}</h2>
                        <p class="text-sm text-gray-500">{{ $user->email }}</p>
                    </div>
                </div>

                <span class="inline-flex items-center gap-2 self-start sm:self-auto px-3.5 py-1.5 rounded-full text-xs font-bold {{ $isDosen ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'bg-emerald-50 text-emerald-700' }}">
                    <span class="w-2 h-2 rounded-full {{ $isDosen ? 'bg-[#1E5EFF]' : 'bg-emerald-500' }}"></span>
                    {{ $isDosen ? 'Akun Dosen' : 'Akun Mahasiswa' }}
                </span>
            </div>

            <div class="mt-8 pt-6 border-t border-gray-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">Detail Informasi Akun</h3>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium text-gray-500">Nama Lengkap</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->name }}</dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium text-gray-500">Alamat Email</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->email }}</dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium text-gray-500">{{ $isDosen ? 'NIP / NIDN' : 'NIM' }}</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->nim_nip ?: '-' }}</dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium text-gray-500">Program Studi / Unit</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->program_studi ?: '-' }}</dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium text-gray-500">Nomor Telepon / WhatsApp</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->no_hp ?: '-' }}</dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium text-gray-500">Terdaftar Sejak</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900">
                            {{ $user->created_at ? $user->created_at->translatedFormat('d F Y') : '-' }}
                        </dd>
                    </div>

                    @unless($isDosen)
                        <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                            <dt class="text-xs font-medium text-gray-500">Nama Bank</dt>
                            <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->nama_bank ?: '-' }}</dd>
                        </div>

                        <div class="rounded-xl border border-gray-100 bg-[#F8F9FA] p-4">
                            <dt class="text-xs font-medium text-gray-500">Nomor Rekening</dt>
                            <dd class="mt-1 text-sm font-bold text-gray-900">{{ $user->nomor_rekening ?: '-' }}</dd>
                        </div>
                    @endunless
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
