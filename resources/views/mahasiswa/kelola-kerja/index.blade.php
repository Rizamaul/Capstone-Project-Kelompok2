@extends('layouts.mahasiswa')
@section('title', 'Kelola Kerja')

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-7 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold text-[#1E5EFF] tracking-wider uppercase">KELOLA KERJA &amp; HONORARIUM</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-1">Mata Kuliah Asistensi Anda.</h1>
            <p class="text-xs text-gray-500 mt-1">Pilih mata kuliah untuk mencatat timesheet serta melihat honor yang belum atau sudah dibayar.</p>
        </div>
        <a href="{{ route('mahasiswa.timesheet') }}" class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50 shrink-0">
            Riwayat Semua Timesheet
        </a>
    </div>

    @if($courses->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-[#FFF9EB] p-5 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="status">
            <p class="font-medium leading-relaxed">
                Menu Kelola Kerja baru aktif setelah Anda diterima sebagai <strong>Asisten Praktikum (pendaftaran disetujui)</strong> pada minimal satu mata kuliah.
            </p>
            <a href="{{ route('mahasiswa.status') }}" class="shrink-0 font-bold text-[#1E5EFF] hover:underline">
                Cek Status Pendaftaran →
            </a>
        </div>
    @endif

    <!-- 4 KARTU KUOTA & HONOR -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-gray-200/90 p-5 shadow-xs space-y-2">
            <p class="text-xs font-semibold text-gray-600">Kuota Minggu Ini</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($quota['weekly_used'], 1, ',', '.') }} / {{ (int) $quota['weekly_limit'] }} <span class="text-xs font-semibold text-gray-400">Jam</span></p>
            <p class="text-[11px] text-gray-400">Sisa minggu ini: {{ number_format($quota['weekly_remaining'], 1, ',', '.') }} jam</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200/90 p-5 shadow-xs space-y-2">
            <p class="text-xs font-semibold text-gray-600">Kuota Bulan Ini</p>
            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($quota['monthly_used'], 1, ',', '.') }} / {{ (int) $quota['monthly_limit'] }} <span class="text-xs font-semibold text-gray-400">Jam</span></p>
            <p class="text-[11px] text-gray-400">Sisa bulan ini: {{ number_format($quota['monthly_remaining'], 1, ',', '.') }} jam</p>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200/90 p-5 shadow-xs space-y-2">
            <p class="text-xs font-bold text-amber-700">Honor Belum Dibayar</p>
            <p class="text-2xl font-extrabold text-amber-700">Rp {{ number_format($totalUnpaidHonor, 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-400">Sudah disetujui dosen</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200/90 p-5 shadow-xs space-y-2">
            <p class="text-xs font-bold text-emerald-700">Honor Sudah Dibayar</p>
            <p class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($totalPaidHonor, 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-400">{{ $totalPaidHonor > 0 ? 'Bukti pembayaran tersedia' : 'Belum ada pembayaran' }}</p>
        </div>
    </div>

    <!-- GRID KARTU MATA KULIAH -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        @foreach($courses as $item)
            @php
                $course = $item['model'];
                $stats = $item['stats'];
            @endphp
            <a href="{{ route('mahasiswa.kelola-kerja.show', $course) }}"
               class="block bg-white rounded-2xl border border-gray-200/90 p-6 shadow-xs hover:border-[#1E5EFF] hover:shadow-md transition-all group">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-[#1E5EFF] font-bold text-xs">{{ $course->kode ?? 'MK' }} · {{ $course->sks }} SKS</span>
                            @if($course->kelas)
                                <span class="text-xs text-gray-500 font-medium">Kelas {{ $course->kelas }}</span>
                            @endif
                        </div>
                        <h2 class="text-lg font-extrabold text-gray-900 mt-2.5 group-hover:text-[#1E5EFF] transition-colors break-words [overflow-wrap:anywhere]">{{ $course->mata_kuliah }}</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Dosen: {{ $course->dosen?->name ?? 'Dosen Pengampu' }}</p>
                    </div>
                    <span class="shrink-0 px-3 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700">
                        Rp {{ number_format($stats['tarif'], 0, ',', '.') }}/jam
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-3 mt-5 pt-4 border-t border-gray-100 text-xs">
                    <div>
                        <p class="text-gray-400">Menunggu</p>
                        <p class="font-bold mt-1 text-gray-900">{{ $stats['pending_count'] }} Entri</p>
                    </div>
                    <div>
                        <p class="text-gray-400">Belum Dibayar</p>
                        <p class="font-bold mt-1 text-amber-600">Rp {{ number_format($stats['unpaid_honor'], 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-gray-400">Sudah Dibayar</p>
                        <p class="font-bold mt-1 text-emerald-600">Rp {{ number_format($stats['paid_honor'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs font-bold text-[#1E5EFF]">
                    <span>Isi Timesheet &amp; Cek Honor</span>
                    <span>→</span>
                </div>
            </a>
        @endforeach
    </div>

</div>
@endsection
