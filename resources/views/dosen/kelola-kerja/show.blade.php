@extends('layouts.dosen')
@section('title', 'Kelola Kerja - ' . $lowongan->mata_kuliah)

@section('content')
<div class="space-y-6"
     x-data="{
         showRejectModal: false,
         rejectUrl: '',
         rejectName: '',
         showPayModal: false,
         selectedBills: [],
         payPayload: { asisten_id: null, nama: '', nim: '', bank: '', rekening: '', bills: [], periode_label: '', total_entries: 0, total_hours: 0, total_honor: 0 },
         copiedKey: '',
         get selectedAssistantId() {
             return this.selectedBills.length > 0 ? this.selectedBills[0].asisten_id : null;
         },
         get selectedBillsHours() {
             return this.selectedBills.reduce((sum, b) => sum + Number(b.total_hours || 0), 0);
         },
         get selectedBillsHonor() {
             return this.selectedBills.reduce((sum, b) => sum + Number(b.total_honor || 0), 0);
         },
         isBillSelected(asistenId, monthKey) {
             return this.selectedBills.some(b => b.asisten_id === asistenId && b.month_key === monthKey);
         },
         toggleBill(bill) {
             if (this.isBillSelected(bill.asisten_id, bill.month_key)) {
                 this.selectedBills = this.selectedBills.filter(
                     b => !(b.asisten_id === bill.asisten_id && b.month_key === bill.month_key)
                 );
                 return;
             }
             if (this.selectedAssistantId !== null && this.selectedAssistantId !== bill.asisten_id) {
                 return;
             }
             this.selectedBills = [...this.selectedBills, bill];
         },
         copyText(text, key) {
             if (!text) return;
             if (navigator.clipboard?.writeText) {
                 navigator.clipboard.writeText(String(text)).then(() => {
                     this.copiedKey = key;
                     setTimeout(() => { if (this.copiedKey === key) this.copiedKey = ''; }, 1800);
                 }).catch(() => {});
             }
         },
         openRejectModal(url, name) {
             this.rejectUrl = url;
             this.rejectName = name;
             this.showRejectModal = true;
         },
         openPayModal(billsInput) {
             const list = Array.isArray(billsInput) ? billsInput : [billsInput];
             if (list.length === 0) return;
             const first = list[0];
             const joinedPeriode = list.map(b => b.periode_label).join(', ').slice(0, 80);
             this.payPayload = {
                 asisten_id: first.asisten_id,
                 nama: first.nama,
                 nim: first.nim,
                 bank: first.bank,
                 rekening: first.rekening,
                 bills: list,
                 periode_label: joinedPeriode,
                 total_entries: list.reduce((sum, b) => sum + Number(b.entries_count || 0), 0),
                 total_hours: list.reduce((sum, b) => sum + Number(b.total_hours || 0), 0),
                 total_honor: list.reduce((sum, b) => sum + Number(b.total_honor || 0), 0),
             };
             this.showPayModal = true;
         },
         formatHours(val) {
             return Number(val || 0).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
         },
         formatRp(val) {
             return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
         }
     }">

    <!-- KEMBALI -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('dosen.kelola-kerja.index') }}" class="text-xs font-semibold text-[#1E5EFF] hover:underline inline-flex items-center gap-1">
            ← Kembali ke Daftar Mata Kuliah
        </a>
        <span class="text-xs text-gray-400">Kelola Kerja / {{ $lowongan->mata_kuliah }}</span>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- HEADER MATA KULIAH -->
    <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-[#1E5EFF] text-xs font-bold">{{ $lowongan->kode ?? 'MK' }}</span>
                @if($lowongan->kelas)
                    <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold">Kelas {{ $lowongan->kelas }}</span>
                @endif
                <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold">{{ $lowongan->sks }} SKS</span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-gray-700 text-xs font-bold">
                    Tarif: Rp {{ number_format($stats['tarif'], 0, ',', '.') }}/jam
                </span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $lowongan->mata_kuliah }}</h1>
            <p class="text-xs text-gray-500">{{ $lowongan->semester ?: 'Semester Aktif' }} · Jadwal: {{ $lowongan->jadwal ?: 'Belum diatur' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if($tab === 'timesheet' && $stats['pending_count'] > 0)
                <form action="{{ route('dosen.kelola-kerja.approve-pending', $lowongan) }}" method="POST" onsubmit="return confirm('Setujui semua {{ $stats['pending_count'] }} timesheet menunggu pada mata kuliah ini?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-5 py-2.5 bg-[#1E5EFF] text-white rounded-xl text-xs font-bold hover:bg-blue-700 transition-colors cursor-pointer">
                        ✓ Setujui Semua ({{ $stats['pending_count'] }})
                    </button>
                </form>
            @endif
            <a href="{{ route('dosen.timesheet.export-pdf', array_filter(['matakuliah' => $lowongan->mata_kuliah, 'bulan' => $bulanFilter ?: null])) }}"
               class="px-4 py-2.5 bg-[#EFF5FF] border border-blue-200/70 rounded-xl text-xs font-semibold text-[#1E5EFF] hover:bg-blue-100 transition-colors">
                📄 Eksport PDF
            </a>
        </div>
    </div>

    <!-- TAB SWITCHER -->
    <div class="bg-white rounded-2xl border border-gray-100 p-1.5 inline-flex gap-1.5 shadow-2xs">
        <a href="{{ route('dosen.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'timesheet']) }}"
           class="px-5 py-2.5 rounded-xl text-xs font-bold transition-colors {{ $tab === 'timesheet' ? 'bg-[#1E5EFF] text-white shadow-xs' : 'text-gray-600 hover:bg-gray-50' }}">
            1. Timesheet ({{ $stats['total_entries'] }})
        </a>
        <a href="{{ route('dosen.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'honor']) }}"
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
        <!-- FILTER BAR -->
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs">
            <form action="{{ route('dosen.kelola-kerja.show', $lowongan) }}" method="GET" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="tab" value="timesheet">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama asisten atau aktivitas..." class="flex-1 min-w-[200px] px-4 py-2.5 border border-gray-200 rounded-xl text-xs text-gray-700 focus:outline-none focus:border-[#1E5EFF]">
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
                    <a href="{{ route('dosen.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'timesheet']) }}"
                       class="px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- TABEL TIMESHEET -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F0F5FD] border-b border-blue-100/50 text-[#1E5EFF] font-bold">
                            <th class="py-4 px-5">Asisten</th>
                            <th class="py-4 px-5">Tanggal &amp; Jam</th>
                            <th class="py-4 px-5">Aktivitas</th>
                            <th class="py-4 px-5">Durasi &amp; Estimasi</th>
                            <th class="py-4 px-5">Status</th>
                            <th class="py-4 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($entries as $entry)
                            <tr onclick="window.location='{{ route('dosen.timesheet.show', ['id' => $entry->id, 'from' => 'kelola-kerja']) }}'"
                                title="Klik baris untuk melihat detail timesheet"
                                class="hover:bg-blue-50/30 transition-colors cursor-pointer">
                                <td class="py-4 px-5">
                                    <p class="font-bold text-gray-900">{{ $entry->asisten?->name ?? 'Mahasiswa #' . $entry->asisten_id }}</p>
                                    <p class="text-[11px] text-gray-400">Asisten #{{ $entry->asisten_id }}</p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="font-bold text-gray-900">{{ $entry->tanggal?->translatedFormat('d M Y') ?? '-' }}</p>
                                    <p class="text-[11px] text-gray-400">
                                        @if($entry->jam_mulai && $entry->jam_selesai)
                                            {{ substr((string) $entry->jam_mulai, 0, 5) }} - {{ substr((string) $entry->jam_selesai, 0, 5) }} WIB
                                        @else
                                            {{ $lowongan->jadwal ?: 'Sesuai jadwal MK' }}
                                        @endif
                                    </p>
                                </td>
                                <td class="py-4 px-5 max-w-xs">
                                    <p class="font-bold text-gray-900">{{ $entry->aktivitas ?: 'Asistensi Praktikum' }}</p>
                                    <p class="text-[11px] text-gray-500 mt-0.5 line-clamp-2">{{ $entry->uraian_pekerjaan }}</p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="font-bold text-[#1E5EFF]">{{ number_format((float) $entry->jumlah_jam, 1, ',', '.') }} Jam</p>
                                    <p class="text-[11px] text-gray-400">Rp {{ number_format($entry->estimasiHonor(), 0, ',', '.') }}</p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    @if($entry->status_approval === 'approved')
                                        <span class="px-3 py-1 bg-[#E8F8F0] text-[#10B981] rounded-full font-bold inline-flex items-center gap-1">
                                            ● Disetujui
                                        </span>
                                        <div class="mt-1 text-[11px] font-semibold {{ $entry->status_pembayaran === 'sudah_dibayar' ? 'text-blue-600' : 'text-amber-600' }}">
                                            {{ $entry->status_pembayaran === 'sudah_dibayar' ? '✓ Sudah Dibayar' : '⏳ Belum Dibayar' }}
                                        </div>
                                    @elseif($entry->status_approval === 'rejected')
                                        <span class="px-3 py-1 bg-red-50 text-red-600 rounded-full font-bold">● Ditolak</span>
                                    @else
                                        <span class="px-3 py-1 bg-amber-50 text-amber-700 rounded-full font-bold">● Menunggu</span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 text-center whitespace-nowrap" onclick="event.stopPropagation()">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($entry->status_approval === 'pending')
                                            <button type="button"
                                                    @click="openRejectModal('{{ route('dosen.timesheet.status', $entry) }}', '{{ addslashes($entry->asisten?->name ?? 'Mahasiswa #' . $entry->asisten_id) }}')"
                                                    title="Tolak & Berikan Catatan"
                                                    class="w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 font-bold cursor-pointer">
                                                ✕
                                            </button>
                                            <form action="{{ route('dosen.timesheet.status', $entry) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="approved">
                                                <input type="hidden" name="redirect_to" value="kelola-kerja">
                                                <button type="submit" title="Setujui" class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 font-bold cursor-pointer">
                                                    ✓
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('dosen.timesheet.show', ['id' => $entry->id, 'from' => 'kelola-kerja']) }}"
                                           class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-600 hover:text-[#1E5EFF] hover:border-blue-200 font-semibold">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-gray-400">Belum ada pengajuan timesheet pada mata kuliah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- TAB 2: HONOR & BUKTI PEMBAYARAN -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-xs">
                <p class="text-xs font-medium text-gray-500">Total Jam Disetujui</p>
                <p class="text-2xl font-bold text-gray-900 mt-2">{{ number_format($stats['approved_hours'], 1, ',', '.') }} Jam</p>
                <p class="text-xs text-gray-400 mt-1">Tarif MK: Rp {{ number_format($stats['tarif'], 0, ',', '.') }}/jam</p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200/80 p-5 shadow-xs">
                <p class="text-xs font-bold text-amber-700">Honor Belum Dibayar</p>
                <p class="text-2xl font-bold text-amber-700 mt-2">Rp {{ number_format($stats['unpaid_honor'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ number_format($stats['unpaid_hours'], 1, ',', '.') }} jam menunggu bukti pembayaran</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-5 shadow-xs">
                <p class="text-xs font-bold text-emerald-700">Honor Sudah Dibayar</p>
                <p class="text-2xl font-bold text-emerald-700 mt-2">Rp {{ number_format($stats['paid_honor'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ number_format($stats['paid_hours'], 1, ',', '.') }} jam sudah dikirim buktinya</p>
            </div>
        </div>

        <!-- TAGIHAN HONOR PER BULAN -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Tagihan Honor per Bulan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Centang beberapa bulan milik asisten yang sama untuk dibayar sekaligus, atau klik kirim bukti langsung per bulan.</p>
                </div>

                <div x-show="selectedBills.length > 0" x-cloak class="flex flex-wrap items-center gap-2.5 rounded-xl border border-blue-200 bg-[#EFF5FF] px-3.5 py-2 text-xs">
                    <span class="font-bold text-gray-800">
                        <span x-text="selectedBills.length"></span> bulan terpilih (<span x-text="selectedBills[0]?.nama"></span>) ·
                        <span class="text-[#1E5EFF]" x-text="formatHours(selectedBillsHours) + ' Jam · ' + formatRp(selectedBillsHonor)"></span>
                    </span>
                    <button type="button"
                            @click="selectedBills = []"
                            class="px-2.5 py-1 rounded-lg border border-blue-200 bg-white font-semibold text-gray-600 hover:bg-gray-50 cursor-pointer">
                        Reset
                    </button>
                    <button type="button"
                            @click="openPayModal([...selectedBills])"
                            class="px-3.5 py-1.5 rounded-lg bg-[#1E5EFF] font-bold text-white hover:bg-blue-700 cursor-pointer">
                        + Bayar Bulan Terpilih (<span x-text="selectedBills.length"></span>)
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F0F5FD] border-b border-blue-100/50 text-[#1E5EFF] font-bold">
                            <th class="py-3.5 px-4 w-12 text-center">Pilih</th>
                            <th class="py-3.5 px-5">Bulan Tagihan</th>
                            <th class="py-3.5 px-5">Asisten</th>
                            <th class="py-3.5 px-5">Rekening Tujuan (BNI)</th>
                            <th class="py-3.5 px-5">Total Jam</th>
                            <th class="py-3.5 px-5">Total Tagihan</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($monthlyBills as $bill)
                            @php
                                $billJs = [
                                    'asisten_id' => $bill['asisten_id'],
                                    'nama' => $bill['nama'],
                                    'nim' => $bill['nim'],
                                    'bank' => $bill['nama_bank'],
                                    'rekening' => $bill['nomor_rekening'],
                                    'month_key' => $bill['month_key'],
                                    'periode_label' => $bill['periode_label'],
                                    'entries_count' => $bill['entries_count'],
                                    'total_hours' => $bill['total_hours'],
                                    'total_honor' => $bill['total_honor'],
                                ];
                            @endphp
                            <tr :class="isBillSelected({{ $bill['asisten_id'] }}, @js($bill['month_key'])) ? 'bg-blue-50/40' : ''">
                                <td class="py-4 px-4 text-center">
                                    <input type="checkbox"
                                           aria-label="Pilih tagihan {{ $bill['periode_label'] }} untuk {{ $bill['nama'] }}"
                                           :checked="isBillSelected({{ $bill['asisten_id'] }}, @js($bill['month_key']))"
                                           :disabled="selectedAssistantId !== null && selectedAssistantId !== {{ $bill['asisten_id'] }}"
                                           @change="toggleBill(@js($billJs))"
                                           :title="selectedAssistantId !== null && selectedAssistantId !== {{ $bill['asisten_id'] }} ? 'Hanya dapat menggabungkan bulan untuk asisten yang sama' : 'Pilih untuk dibayar sekaligus'"
                                           class="w-4 h-4 rounded border-gray-300 text-[#1E5EFF] disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed">
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="font-bold text-gray-900">{{ $bill['periode_label'] }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $bill['entries_count'] }} entri timesheet disetujui</p>
                                </td>
                                <td class="py-4 px-5">
                                    <p class="font-bold text-gray-900">{{ $bill['nama'] }}</p>
                                    <p class="text-[11px] text-gray-400">NIM {{ $bill['nim'] }}</p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    @if(!empty($bill['nomor_rekening']))
                                        <div class="inline-flex items-center gap-2 rounded-xl border border-blue-100 bg-blue-50/70 px-3 py-1.5">
                                            <span class="rounded-md bg-[#1E5EFF] px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $bill['nama_bank'] ?: 'BNI' }}</span>
                                            <span class="font-mono font-bold text-gray-900">{{ $bill['nomor_rekening'] }}</span>
                                            <button type="button"
                                                    @click="copyText(@js($bill['nomor_rekening']), 'row-{{ $bill['asisten_id'] }}-{{ $bill['month_key'] }}')"
                                                    class="rounded-lg border border-blue-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-[#1E5EFF] hover:bg-blue-50 cursor-pointer">
                                                <span x-text="copiedKey === 'row-{{ $bill['asisten_id'] }}-{{ $bill['month_key'] }}' ? '✓ Tersalin' : 'Salin'">Salin</span>
                                            </button>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                            Belum diisi mahasiswa
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="font-bold text-gray-900">{{ number_format((float) $bill['total_hours'], 1, ',', '.') }} Jam</p>
                                    <p class="text-[11px] text-gray-400">Rp {{ number_format($stats['tarif'], 0, ',', '.') }}/jam</p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="font-bold text-amber-600">
                                        Rp {{ number_format($bill['total_honor'], 0, ',', '.') }}
                                    </p>
                                    <p class="text-[11px] text-amber-600/80">Belum dibayar</p>
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap">
                                    <button type="button"
                                            @click="openPayModal(@js($billJs))"
                                            class="px-4 py-2 rounded-xl bg-[#1E5EFF] text-white font-bold hover:bg-blue-700 cursor-pointer">
                                        + Kirim Bukti Pembayaran
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-400">Semua tagihan honor bulanan sudah dibayar atau belum ada timesheet yang disetujui.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RIWAYAT BUKTI PEMBAYARAN -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100">
                <h2 class="text-base font-bold text-gray-900">Riwayat Bukti Pembayaran</h2>
                <p class="text-xs text-gray-500 mt-0.5">Arsip bukti transfer atau transkrip PDF yang telah dikirim kepada asisten.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-gray-600 font-bold">
                            <th class="py-3.5 px-5">Tanggal Bayar</th>
                            <th class="py-3.5 px-5">Asisten</th>
                            <th class="py-3.5 px-5">Periode &amp; Referensi</th>
                            <th class="py-3.5 px-5">Total Dibayar</th>
                            <th class="py-3.5 px-5 text-right">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($payments as $pay)
                            <tr>
                                <td class="py-4 px-5 font-bold whitespace-nowrap">{{ $pay->tanggal_bayar?->translatedFormat('d M Y') }}</td>
                                <td class="py-4 px-5">
                                    <p class="font-bold text-gray-900">{{ $pay->asisten?->name ?? 'Mahasiswa #' . $pay->asisten_id }}</p>
                                </td>
                                <td class="py-4 px-5">
                                    <p class="font-bold text-gray-900">{{ $pay->periode }}</p>
                                    <p class="text-[11px] text-gray-400">
                                        {{ $pay->kode_referensi ? 'Ref: ' . $pay->kode_referensi . ' · ' : '' }}{{ $pay->catatan ?: '-' }}
                                    </p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="font-bold text-emerald-600">Rp {{ number_format($pay->total_honor, 0, ',', '.') }}</p>
                                    <p class="text-[11px] text-gray-400">{{ number_format((float) $pay->total_jam, 1, ',', '.') }} Jam</p>
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap">
                                    <a href="{{ route('dosen.pembayaran.bukti', $pay) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-gray-200 font-semibold text-gray-700 hover:text-[#1E5EFF] hover:border-blue-200">
                                        📄 Lihat Bukti
                                    </a>
                                    <a href="{{ route('dosen.pembayaran.bukti', ['pembayaran' => $pay->id, 'download' => 1]) }}" class="ml-1.5 px-3 py-1.5 rounded-lg bg-blue-50 font-semibold text-[#1E5EFF] hover:bg-blue-100">
                                        Unduh
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-400">Belum ada bukti pembayaran yang diunggah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- MODAL TOLAK TIMESHEET -->
    <div x-show="showRejectModal" x-cloak @keydown.escape.window="showRejectModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="showRejectModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div>
                    <h3 class="font-bold text-gray-900 text-sm">Berikan Alasan Penolakan</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Asisten: <span class="font-semibold text-gray-700" x-text="rejectName"></span></p>
                </div>
                <button type="button" @click="showRejectModal = false" class="text-gray-400 hover:text-gray-600 font-bold cursor-pointer">✕</button>
            </div>
            <form :action="rejectUrl" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="rejected">
                <input type="hidden" name="redirect_to" value="kelola-kerja">
                <textarea name="catatan_revisi" required rows="4" placeholder="Masukkan alasan penolakan..." class="w-full rounded-xl border border-gray-200 bg-gray-50 p-3 text-xs text-gray-800 focus:outline-none focus:border-red-500"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showRejectModal = false" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-red-600 text-white rounded-xl text-xs font-semibold cursor-pointer">Kirim Penolakan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KIRIM BUKTI PEMBAYARAN -->
    <div x-show="showPayModal" x-cloak @keydown.escape.window="showPayModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="if (! $event.target.closest('.flatpickr-calendar')) showPayModal = false" class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl space-y-5 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Kirim Bukti Pembayaran Honor Bulanan</h3>
                    <p class="text-xs text-gray-500 mt-0.5"><span class="font-semibold text-gray-800" x-text="payPayload.nama"></span> · NIM <span x-text="payPayload.nim"></span></p>
                    <p x-show="payPayload.rekening" x-cloak class="text-[11px] text-[#1E5EFF] font-semibold mt-0.5">
                        Rekening: <span x-text="(payPayload.bank ? payPayload.bank + ' · ' : '') + payPayload.rekening"></span>
                    </p>
                </div>
                <button type="button" @click="showPayModal = false" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
            </div>

            <form action="{{ route('dosen.kelola-kerja.pembayaran.store', $lowongan) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="asisten_id" :value="payPayload.asisten_id">
                <template x-for="b in payPayload.bills" :key="b.month_key">
                    <input type="hidden" name="bulan[]" :value="b.month_key">
                </template>

                <div class="rounded-xl bg-[#EFF5FF] border border-blue-200/70 p-4 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-gray-700">Rincian Tagihan Bulan Dipilih (<span x-text="payPayload.bills.length"></span> bulan):</span>
                        <span class="text-[11px] font-semibold text-gray-600" x-text="payPayload.total_entries + ' entri (' + formatHours(payPayload.total_hours) + ' Jam)'"></span>
                    </div>

                    <div class="space-y-1.5 max-h-36 overflow-y-auto">
                        <template x-for="b in payPayload.bills" :key="b.month_key">
                            <div class="flex items-center justify-between rounded-lg bg-white/80 border border-blue-100 px-3 py-2">
                                <div>
                                    <span class="font-bold text-gray-900" x-text="b.periode_label"></span>
                                    <span class="text-[11px] text-gray-500 ml-1" x-text="'· ' + b.entries_count + ' entri (' + formatHours(b.total_hours) + ' Jam)'"></span>
                                </div>
                                <span class="font-bold text-amber-600" x-text="formatRp(b.total_honor)"></span>
                            </div>
                        </template>
                    </div>

                    <div class="pt-2 border-t border-blue-200/70 flex items-center justify-between">
                        <span class="font-bold text-gray-700">Total Pembayaran:</span>
                        <span class="text-base font-extrabold text-[#1E5EFF]" x-text="formatHours(payPayload.total_hours) + ' Jam · ' + formatRp(payPayload.total_honor)"></span>
                    </div>
                </div>

                <div x-show="payPayload.rekening" x-cloak class="rounded-xl border border-blue-200 bg-white p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Rekening Tujuan Transfer</p>
                        <p class="text-xs font-bold text-gray-900 mt-0.5">
                            <span class="inline-block rounded bg-[#1E5EFF] px-1.5 py-0.5 text-[10px] font-bold text-white mr-1" x-text="payPayload.bank || 'BNI'"></span>
                            <span class="font-mono text-sm" x-text="payPayload.rekening"></span>
                        </p>
                        <p class="text-[11px] text-gray-500 mt-0.5">a.n. <span class="font-semibold text-gray-700" x-text="payPayload.nama"></span></p>
                    </div>
                    <button type="button"
                            @click="copyText(payPayload.rekening, 'modal-rek')"
                            class="shrink-0 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-[#1E5EFF] hover:bg-blue-100 cursor-pointer">
                        <span x-text="copiedKey === 'modal-rek' ? '✓ Tersalin' : 'Salin Rekening'"></span>
                    </button>
                </div>

                <div x-show="!payPayload.rekening" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800">
                    <span class="font-bold">Catatan:</span> Mahasiswa ini belum mengisi nomor rekening BNI di profilnya.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="block">
                        <span class="font-bold text-gray-700 block mb-1">Tanggal Bayar *</span>
                        <input type="text" data-datepicker="date" name="tanggal_bayar" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white">
                    </label>
                    <label class="block">
                        <span class="font-bold text-gray-700 block mb-1">Periode *</span>
                        <input type="text" name="periode" x-model="payPayload.periode_label" maxlength="80" required placeholder="Contoh: November 2026, Desember 2026" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="block">
                        <span class="font-bold text-gray-700 block mb-1">Nomor Referensi (Opsional)</span>
                        <input type="text" name="kode_referensi" placeholder="Contoh: TRF-20261207" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">
                    </label>
                    <label class="block">
                        <span class="font-bold text-gray-700 block mb-1">Catatan (Opsional)</span>
                        <input type="text" name="catatan" placeholder="Keterangan transfer..." class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200">
                    </label>
                </div>

                <label class="block">
                    <span class="font-bold text-gray-700 block mb-1">Unggah Bukti Transfer / Transkrip PDF (Maks. 10 MB) *</span>
                    <input type="file" name="bukti_pembayaran" accept=".pdf,.jpg,.jpeg,.png" required class="w-full px-3 py-2.5 rounded-xl border border-dashed border-gray-300 bg-gray-50">
                </label>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="showPayModal = false" class="px-4 py-2.5 rounded-xl border border-gray-200 font-bold text-gray-600 cursor-pointer">Batal</button>
                    <button type="submit" :disabled="payPayload.bills.length === 0" class="px-5 py-2.5 rounded-xl bg-[#1E5EFF] text-white font-bold hover:bg-blue-700 disabled:opacity-50 cursor-pointer">
                        Kirim Bukti &amp; Tandai Bulan Dibayar
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
