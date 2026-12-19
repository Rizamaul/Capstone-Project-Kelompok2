@extends('layouts.mahasiswa')
@section('title', 'Kelola Kerja - ' . $lowongan->mata_kuliah)

@section('content')
<div class="space-y-6"
     x-data="{
         addModalOpen: {{ $errors->any() ? 'true' : 'false' }},
         jamMulai: '{{ old('jam_mulai', '08:00') }}',
         jamSelesai: '{{ old('jam_selesai', '10:00') }}',
         get computedDuration() {
             if (!this.jamMulai || !this.jamSelesai) return '-';
             const [sh, sm] = this.jamMulai.split(':').map(Number);
             const [eh, em] = this.jamSelesai.split(':').map(Number);
             const diff = ((eh * 60 + em) - (sh * 60 + sm)) / 60;
             return diff > 0 ? diff.toFixed(1) + ' Jam' : 'Jam selesai harus lebih besar';
         }
     }">

    <!-- KEMBALI -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('mahasiswa.kelola-kerja.index') }}" class="text-xs font-semibold text-[#1E5EFF] hover:underline inline-flex items-center gap-1">
            ← Kembali ke Daftar Mata Kuliah
        </a>
        <span class="text-xs text-gray-400">Kelola Kerja / {{ $lowongan->mata_kuliah }}</span>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs text-red-800 space-y-1" role="alert">
            <p class="font-bold">Periksa kembali input timesheet:</p>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER MATA KULIAH -->
    <div class="bg-white rounded-2xl border border-gray-200/90 p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-[#1E5EFF] font-bold text-xs">{{ $lowongan->kode ?? 'MK' }}</span>
                @if($lowongan->kelas)
                    <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-semibold text-xs">Kelas {{ $lowongan->kelas }}</span>
                @endif
                <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-semibold text-xs">{{ $lowongan->sks }} SKS</span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-gray-700 font-bold text-xs">
                    Tarif: Rp {{ number_format($tarif, 0, ',', '.') }}/jam
                </span>
            </div>
            <h1 class="text-2xl font-extrabold text-gray-900">{{ $lowongan->mata_kuliah }}</h1>
            <p class="text-xs text-gray-500">Dosen: {{ $lowongan->dosen?->name ?? 'Dosen Pengampu' }} · {{ $lowongan->semester ?: 'Semester Aktif' }}</p>
        </div>

        @if($isAsistenKursus)
            <button type="button"
                    @click="addModalOpen = true"
                    class="px-5 py-3 bg-[#1E5EFF] text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition-colors shadow-xs shrink-0 cursor-pointer">
                + Tambah Timesheet
            </button>
        @endif
    </div>

    <!-- TAB SWITCHER -->
    <div class="bg-white rounded-2xl border border-gray-200/90 p-1.5 inline-flex gap-1.5 shadow-2xs">
        <a href="{{ route('mahasiswa.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'timesheet']) }}"
           class="px-5 py-2.5 rounded-xl text-xs font-bold transition-colors {{ $tab === 'timesheet' ? 'bg-[#1E5EFF] text-white shadow-xs' : 'text-gray-600 hover:bg-gray-50' }}">
            1. Timesheet ({{ $stats['total_entries'] }})
        </a>
        <a href="{{ route('mahasiswa.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'honor']) }}"
           class="px-5 py-2.5 rounded-xl text-xs font-bold transition-colors {{ $tab === 'honor' ? 'bg-[#1E5EFF] text-white shadow-xs' : 'text-gray-600 hover:bg-gray-50' }}">
            2. Honor &amp; Bukti Pembayaran
            @if($stats['unpaid_honor'] > 0)
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] {{ $tab === 'honor' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700' }}">
                    Rp {{ number_format($stats['unpaid_honor'], 0, ',', '.') }} Belum Dibayar
                </span>
            @endif
        </a>
    </div>

    @if($tab === 'timesheet')
        <!-- INFO KUOTA -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200/90 p-4 shadow-xs flex items-center justify-between text-xs">
                <div>
                    <p class="font-bold text-gray-800">Batas Minggu Ini (Maks. 10 Jam)</p>
                    <p class="text-gray-400 mt-0.5">Sisa: {{ number_format($quota['weekly_remaining'], 1, ',', '.') }} jam</p>
                </div>
                <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#1E5EFF] font-extrabold">{{ number_format($quota['weekly_used'], 1, ',', '.') }} / 10 Jam</span>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200/90 p-4 shadow-xs flex items-center justify-between text-xs">
                <div>
                    <p class="font-bold text-gray-800">Batas Bulan Ini (Maks. 40 Jam)</p>
                    <p class="text-gray-400 mt-0.5">Sisa: {{ number_format($quota['monthly_remaining'], 1, ',', '.') }} jam</p>
                </div>
                <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#1E5EFF] font-extrabold">{{ number_format($quota['monthly_used'], 1, ',', '.') }} / 40 Jam</span>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="bg-white rounded-2xl border border-gray-200/90 p-4 shadow-xs">
            <form action="{{ route('mahasiswa.kelola-kerja.show', $lowongan) }}" method="GET" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="tab" value="timesheet">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari aktivitas atau deskripsi..." class="flex-1 min-w-[200px] px-4 py-2.5 border border-gray-200 rounded-xl text-xs text-gray-700 focus:outline-none focus:border-[#1E5EFF]">
                <select name="bulan" onchange="this.form.submit()" class="px-4 py-2.5 bg-[#EFF5FF] border border-blue-200/60 rounded-xl text-xs font-semibold text-[#1E5EFF]">
                    <option value="">Semua Bulan</option>
                    @foreach($monthOptions as $monthKey => $monthLabel)
                        <option value="{{ $monthKey }}" @selected($bulanFilter === $monthKey)>{{ $monthLabel }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="px-4 py-2.5 bg-[#EFF5FF] border border-blue-200/60 rounded-xl text-xs font-semibold text-[#1E5EFF]">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Menunggu</option>
                    <option value="approved" @selected($statusFilter === 'approved')>Disetujui</option>
                    <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
                </select>
                <button type="submit" class="px-4 py-2.5 bg-[#1E5EFF] text-white rounded-xl text-xs font-semibold cursor-pointer">Filter</button>
                @if($q !== '' || $bulanFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('mahasiswa.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'timesheet']) }}"
                       class="px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- TABEL TIMESHEET -->
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F4F8FF] text-gray-700 font-bold border-b border-gray-100">
                            <th class="px-5 py-4">Tanggal &amp; Jam</th>
                            <th class="px-5 py-4">Aktivitas</th>
                            <th class="px-5 py-4">Durasi &amp; Estimasi</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($entries as $entry)
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <p class="font-bold text-gray-900">{{ $entry->tanggal?->translatedFormat('d M Y') ?? '-' }}</p>
                                    <p class="text-[11px] text-gray-400">
                                        @if($entry->jam_mulai && $entry->jam_selesai)
                                            {{ substr((string) $entry->jam_mulai, 0, 5) }} - {{ substr((string) $entry->jam_selesai, 0, 5) }} WIB
                                        @else
                                            {{ $lowongan->jadwal ?: 'Sesuai jadwal MK' }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-4 max-w-sm">
                                    <p class="font-bold text-gray-900">{{ $entry->aktivitas }}</p>
                                    <p class="text-[11px] text-gray-500 mt-0.5 line-clamp-2">{{ $entry->uraian_pekerjaan }}</p>
                                    @if($entry->status_approval === 'rejected' && $entry->catatan_revisi)
                                        <p class="text-[11px] text-red-600 mt-1">Catatan dosen: {{ $entry->catatan_revisi }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <p class="font-bold text-[#1E5EFF]">{{ number_format((float) $entry->jumlah_jam, 1, ',', '.') }} Jam</p>
                                    <p class="text-[11px] text-gray-400">Rp {{ number_format($entry->estimasiHonor(), 0, ',', '.') }}</p>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if($entry->status_approval === 'approved')
                                        <span class="px-3 py-1 rounded-full bg-[#EBF9F1] text-[#22C55E] font-bold">● Disetujui</span>
                                        <div class="mt-1 text-[11px] font-semibold {{ $entry->status_pembayaran === 'sudah_dibayar' ? 'text-blue-600' : 'text-amber-600' }}">
                                            {{ $entry->status_pembayaran === 'sudah_dibayar' ? '✓ Sudah Dibayar' : '⏳ Belum Dibayar' }}
                                        </div>
                                    @elseif($entry->status_approval === 'rejected')
                                        <span class="px-3 py-1 rounded-full bg-[#FEECEC] text-[#EF4444] font-bold">● Ditolak</span>
                                    @else
                                        <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-700 font-bold">● Menunggu</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('mahasiswa.timesheet.show', $entry) }}" class="font-bold text-gray-600 hover:text-[#1E5EFF]">Detail</a>
                                    @if($entry->status_approval !== 'approved')
                                        <a href="{{ route('mahasiswa.timesheet.edit', $entry) }}" class="font-bold text-[#1E5EFF] hover:underline">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-400">Belum ada timesheet pada mata kuliah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- TAB 2: HONOR & BUKTI PEMBAYARAN -->
        @if(!empty($mahasiswaUser?->nomor_rekening))
            <div class="rounded-2xl border border-blue-200 bg-[#EFF5FF] px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="rounded-lg bg-[#1E5EFF] px-2.5 py-1 text-xs font-bold text-white shrink-0">
                        {{ $mahasiswaUser->nama_bank ?: 'BNI' }}
                    </span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">
                            Rekening Pencairan Honor: <span class="font-mono text-sm text-[#1E5EFF]">{{ $mahasiswaUser->nomor_rekening }}</span>
                        </p>
                        <p class="text-[11px] text-gray-600 mt-0.5">Atas nama {{ $mahasiswaUser->name }} · Digunakan dosen saat transfer honor asistensi.</p>
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}"
                   class="self-start sm:self-auto px-3.5 py-2 rounded-xl border border-blue-200 bg-white text-xs font-bold text-[#1E5EFF] hover:bg-blue-50 transition-colors shrink-0">
                    Ubah di Profil
                </a>
            </div>
        @else
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-amber-900">Nomor rekening BNI Anda belum diisi</p>
                    <p class="text-[11px] text-amber-800 mt-0.5">Lengkapi nomor rekening BNI di halaman profil agar dosen dapat mengirimkan pembayaran honor asistensi Anda.</p>
                </div>
                <a href="{{ route('profile.edit') }}"
                   class="self-start sm:self-auto px-4 py-2 rounded-xl bg-amber-600 text-xs font-bold text-white hover:bg-amber-700 transition-colors shrink-0">
                    Isi Rekening BNI di Profil →
                </a>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200/90 p-5 shadow-xs">
                <p class="text-xs font-semibold text-gray-500">Total Jam Disetujui</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-2">{{ number_format($stats['approved_hours'], 1, ',', '.') }} Jam</p>
                <p class="text-xs text-gray-400 mt-1">Tarif: Rp {{ number_format($tarif, 0, ',', '.') }}/jam</p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200 p-5 shadow-xs">
                <p class="text-xs font-bold text-amber-700">Honor Belum Dibayar</p>
                <p class="text-2xl font-extrabold text-amber-700 mt-2">Rp {{ number_format($stats['unpaid_honor'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ number_format($stats['unpaid_hours'], 1, ',', '.') }} jam menunggu transfer dosen</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-xs">
                <p class="text-xs font-bold text-emerald-700">Honor Sudah Dibayar</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-2">Rp {{ number_format($stats['paid_honor'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ number_format($stats['paid_hours'], 1, ',', '.') }} jam sudah dibayarkan</p>
            </div>
        </div>

        <!-- TAGIHAN HONOR PER BULAN -->
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100">
                <h2 class="text-base font-bold text-gray-900">Tagihan Honor per Bulan (Belum Dibayar)</h2>
                <p class="text-xs text-gray-500 mt-0.5">Rekap tagihan honor bulanan dari seluruh aktivitas yang sudah disetujui dosen.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-amber-50/70 border-b border-amber-100 text-amber-900 font-bold">
                            <th class="px-5 py-3.5">Bulan Tagihan</th>
                            <th class="px-5 py-3.5">Jumlah Aktivitas</th>
                            <th class="px-5 py-3.5">Total Jam</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Total Tagihan Honor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($unpaidMonthlyBills as $bill)
                            <tr>
                                <td class="px-5 py-3.5 font-bold whitespace-nowrap text-gray-900">{{ $bill['periode_label'] }}</td>
                                <td class="px-5 py-3.5 text-gray-700">{{ $bill['entries_count'] }} entri timesheet</td>
                                <td class="px-5 py-3.5 text-gray-700">{{ number_format((float) $bill['total_hours'], 1, ',', '.') }} Jam</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 font-semibold text-[11px]">
                                        ⏳ Menunggu Pembayaran
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-amber-600">Rp {{ number_format($bill['total_honor'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-gray-400">Tidak ada tagihan honor bulanan yang tertunda untuk mata kuliah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RIWAYAT BUKTI PEMBAYARAN -->
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100">
                <h2 class="text-base font-bold text-gray-900">Riwayat Bukti Pembayaran</h2>
                <p class="text-xs text-gray-500 mt-0.5">Bukti transfer / transkrip pembayaran yang sudah dikirim dosen.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-gray-600 font-bold">
                            <th class="px-5 py-3.5">Tanggal Bayar</th>
                            <th class="px-5 py-3.5">Periode &amp; Catatan</th>
                            <th class="px-5 py-3.5">Total Dibayar</th>
                            <th class="px-5 py-3.5 text-right">Bukti Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($payments as $pay)
                            <tr>
                                <td class="px-5 py-4 font-bold whitespace-nowrap">{{ $pay->tanggal_bayar?->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-gray-900">{{ $pay->periode }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $pay->kode_referensi ? 'Ref: ' . $pay->kode_referensi . ' · ' : '' }}{{ $pay->catatan ?: '-' }}</p>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <p class="font-bold text-emerald-600">Rp {{ number_format($pay->total_honor, 0, ',', '.') }}</p>
                                    <p class="text-[11px] text-gray-400">{{ number_format((float) $pay->total_jam, 1, ',', '.') }} Jam</p>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('mahasiswa.pembayaran.bukti', $pay) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-gray-200 font-semibold text-gray-700 hover:text-[#1E5EFF] hover:border-blue-200">
                                        📄 Lihat Bukti
                                    </a>
                                    <a href="{{ route('mahasiswa.pembayaran.bukti', ['pembayaran' => $pay->id, 'download' => 1]) }}" class="ml-1.5 px-3 py-1.5 rounded-lg bg-blue-50 font-semibold text-[#1E5EFF] hover:bg-blue-100">
                                        Unduh
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-gray-400">Belum ada bukti pembayaran yang diterima.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- MODAL TAMBAH TIMESHEET -->
    @if($isAsistenKursus)
        <div x-show="addModalOpen" x-cloak @keydown.escape.window="addModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
            <div @click.away="if (! $event.target.closest('.flatpickr-calendar')) addModalOpen = false"
                 class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-gray-100 space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-900">Tambah Timesheet — {{ $lowongan->mata_kuliah }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Sisa kuota minggu ini: {{ number_format($quota['weekly_remaining'], 1, ',', '.') }} jam · Bulan ini: {{ number_format($quota['monthly_remaining'], 1, ',', '.') }} jam</p>
                    </div>
                    <button type="button" @click="addModalOpen = false" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
                </div>

                <form action="{{ route('mahasiswa.kelola-kerja.timesheet.store', $lowongan) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="block">
                            <span class="font-bold text-gray-700 block mb-1">Tanggal *</span>
                            <input type="text" data-datepicker="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white">
                        </label>
                        <label class="block">
                            <span class="font-bold text-gray-700 block mb-1">Jam Mulai *</span>
                            <input type="time" name="jam_mulai" x-model="jamMulai" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">
                        </label>
                        <label class="block">
                            <span class="font-bold text-gray-700 block mb-1">Jam Selesai *</span>
                            <input type="time" name="jam_selesai" x-model="jamSelesai" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">
                        </label>
                    </div>

                    <div class="rounded-xl bg-[#EFF5FF] border border-blue-200/70 px-4 py-2.5 flex items-center justify-between">
                        <span class="font-semibold text-gray-700">Durasi Otomatis:</span>
                        <span class="font-extrabold text-[#1E5EFF]" x-text="computedDuration"></span>
                    </div>

                    <label class="block">
                        <span class="font-bold text-gray-700 block mb-1">Aktivitas Utama *</span>
                        <input type="text" name="aktivitas" value="{{ old('aktivitas') }}" required placeholder="Contoh: Mendampingi Praktikum Modul 4" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">
                    </label>

                    <label class="block">
                        <span class="font-bold text-gray-700 block mb-1">Uraian / Deskripsi Pekerjaan *</span>
                        <textarea name="deskripsi" rows="3" required placeholder="Jelaskan aktivitas dan hasil asistensi..." class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">{{ old('deskripsi') }}</textarea>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="addModalOpen = false" class="px-5 py-2.5 rounded-xl border border-gray-200 font-bold text-gray-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1E5EFF] text-white font-bold hover:bg-blue-700 cursor-pointer">Ajukan Timesheet</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
@endsection
