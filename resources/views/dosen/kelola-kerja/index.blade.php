@extends('layouts.dosen')
@section('title', 'Kelola Kerja')

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white rounded-2xl border border-gray-100 p-6 sm:p-7 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#1E5EFF]">KELOLA KERJA & HONORARIUM</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#1E5EFF] tracking-tight mt-1">Kelola Kerja Asisten per Mata Kuliah</h1>
            <p class="text-sm text-gray-500 mt-1">Pilih mata kuliah untuk meninjau timesheet, memantau honor belum dibayar, dan mengirim bukti pembayaran.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('dosen.timesheet') }}" class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                Rekap Semua Timesheet
            </a>
            <a href="{{ route('dosen.timesheet.export-pdf') }}" class="px-4 py-2.5 rounded-xl bg-[#EFF5FF] border border-blue-200/70 text-xs font-semibold text-[#1E5EFF] hover:bg-blue-100 transition-colors">
                📄 Eksport PDF
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    <!-- 4 KARTU METRIK -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-xs">
            <p class="text-xs font-medium text-gray-500">Mata Kuliah</p>
            <p class="text-3xl font-bold text-gray-900 mt-3">{{ $summary['total_courses'] }}</p>
            <p class="text-xs text-gray-400 mt-2">Lowongan / kelas terdaftar</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-xs">
            <p class="text-xs font-medium text-gray-500">Timesheet Menunggu</p>
            <p class="text-3xl font-bold text-amber-600 mt-3">{{ $summary['total_pending'] }}</p>
            <p class="text-xs text-amber-600 font-medium mt-2">Perlu tinjauan dosen</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200/80 shadow-xs">
            <p class="text-xs font-medium text-amber-700">Honor Belum Dibayar</p>
            <p class="text-2xl sm:text-3xl font-bold text-amber-700 mt-3">Rp {{ number_format($summary['total_unpaid_honor'], 0, ',', '.') }}</p>
            <p class="text-xs text-gray-400 mt-2">Sudah disetujui, menunggu bukti</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-xs">
            <p class="text-xs font-medium text-emerald-700">Honor Sudah Dibayar</p>
            <p class="text-2xl sm:text-3xl font-bold text-emerald-700 mt-3">Rp {{ number_format($summary['total_paid_honor'], 0, ',', '.') }}</p>
            <p class="text-xs text-gray-400 mt-2">Bukti pembayaran sudah terkirim</p>
        </div>
    </div>

    <!-- PENCARIAN MATA KULIAH -->
    <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs">
        <form action="{{ route('dosen.kelola-kerja.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama mata kuliah, kode, kelas, atau semester..." class="w-full pl-4 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-700 focus:outline-none focus:border-[#1E5EFF]">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#1E5EFF] text-white text-xs font-semibold hover:bg-blue-700 cursor-pointer">
                Cari
            </button>
            @if($q !== '')
                <a href="{{ route('dosen.kelola-kerja.index') }}" class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- GRID KARTU MATA KULIAH -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        @forelse($courses as $item)
            @php
                $course = $item['model'];
                $stats = $item['stats'];
            @endphp
            <a href="{{ route('dosen.kelola-kerja.show', $course) }}"
               class="block bg-white rounded-2xl border border-gray-200/80 p-6 shadow-xs hover:border-[#1E5EFF] hover:shadow-md transition-all group">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-[#1E5EFF] text-xs font-bold">
                                {{ $course->kode ?? 'MK' }} · {{ $course->sks }} SKS
                            </span>
                            @if($course->kelas)
                                <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-600 text-xs font-semibold">
                                    Kelas {{ $course->kelas }}
                                </span>
                            @endif
                            @if($course->semester)
                                <span class="text-xs text-gray-400 font-medium">{{ $course->semester }}</span>
                            @endif
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 mt-2.5 group-hover:text-[#1E5EFF] transition-colors break-words [overflow-wrap:anywhere]">
                            {{ $course->mata_kuliah }}
                        </h2>
                    </div>
                    <span class="shrink-0 px-3 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700">
                        Rp {{ number_format($stats['tarif'], 0, ',', '.') }}/jam
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-3 mt-5 pt-4 border-t border-gray-100 text-xs">
                    <div>
                        <p class="text-gray-400">Menunggu</p>
                        <p class="font-bold mt-1 {{ $stats['pending_count'] > 0 ? 'text-amber-600' : 'text-gray-800' }}">
                            {{ $stats['pending_count'] }} Entri
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-400">Belum Dibayar</p>
                        <p class="font-bold mt-1 {{ $stats['unpaid_honor'] > 0 ? 'text-amber-600' : 'text-gray-800' }}">
                            Rp {{ number_format($stats['unpaid_honor'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-400">Sudah Dibayar</p>
                        <p class="font-bold mt-1 text-emerald-600">
                            Rp {{ number_format($stats['paid_honor'], 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs font-bold text-[#1E5EFF]">
                    <span>Buka Timesheet &amp; Honor Mata Kuliah</span>
                    <span>→</span>
                </div>
            </a>
        @empty
            <div class="xl:col-span-2 rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
                <p class="font-bold text-gray-900">Belum ada mata kuliah tersedia.</p>
                <p class="text-xs text-gray-500 mt-1">Buat lowongan terlebih dahulu di menu Kelola Lowongan.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
