@extends('layouts.dosen')

@section('title', 'Pusat Notifikasi')

@section('content')
@php
    $dosenNotifKey = 'asistin_notif_seen_dosen_'.(auth()->id() ?? 'guest');
    $rekrutmenCount = collect($notifications)->where('category', 'rekrutmen')->count();
    $timesheetCount = collect($notifications)->where('category', 'timesheet')->count();
@endphp
<div class="py-2 max-w-5xl mx-auto space-y-6"
     x-data="{
         search: '',
         category: 'all',
         course: 'all',
         markedAll: false,
         seenKey: @js($dosenNotifKey),
         signature: @js($dosenNotifSignature ?? ''),
         init() {
             if (!this.signature) {
                 this.markedAll = true;
                 return;
             }
             try {
                 this.markedAll = localStorage.getItem(this.seenKey) === this.signature;
             } catch {
                 this.markedAll = false;
             }
         },
         markAllRead() {
             this.markedAll = true;
             if (!this.signature) return;
             try {
                 localStorage.setItem(this.seenKey, this.signature);
             } catch {}
         },
         matches(itemCategory, itemCourse, itemText) {
             if (this.category !== 'all' && itemCategory !== this.category) return false;
             if (this.course !== 'all' && itemCourse !== this.course) return false;
             if (this.search.trim() !== '') {
                 return itemText.toLowerCase().includes(this.search.trim().toLowerCase());
             }
             return true;
         }
     }">

    <!-- HEADER & AKSI -->
    <div class="bg-white rounded-2xl border border-gray-200/80 p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 mb-1">Pusat Notifikasi &amp; Pemberitahuan</h1>
            <p class="text-sm text-gray-500">Pantau semua pelamar baru, jadwal wawancara, dan timesheet asisten yang menunggu persetujuan.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button"
                    @click="markAllRead()"
                    :class="markedAll ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#1E5EFF] text-white hover:bg-blue-700 shadow-xs'"
                    class="px-4 py-2.5 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <span x-text="markedAll ? '✓ Semua Sudah Dibaca' : '✓ Tandai Semua Dibaca'">✓ Tandai Semua Dibaca</span>
            </button>
        </div>
    </div>

    <!-- FILTER & PENCARIAN -->
    <div class="bg-white rounded-2xl border border-gray-200/80 p-4 shadow-xs space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="md:col-span-2">
                <input type="search"
                       x-model="search"
                       placeholder="Cari pelamar, mata kuliah, atau aktivitas timesheet..."
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-800 focus:outline-none focus:border-[#1E5EFF]">
            </div>
            <div>
                <select x-model="course"
                        aria-label="Filter mata kuliah"
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-xs text-gray-800 focus:outline-none focus:border-[#1E5EFF]">
                    <option value="all">Semua Mata Kuliah</option>
                    @foreach($courseOptions as $courseName)
                        <option value="{{ $courseName }}">{{ $courseName }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- TAB KATEGORI -->
        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100 text-xs">
            <button type="button"
                    @click="category = 'all'"
                    :class="category === 'all' ? 'bg-[#1E5EFF] text-white shadow-xs' : 'bg-gray-50 text-gray-600 border border-gray-200 hover:bg-gray-100'"
                    class="px-4 py-2 rounded-xl font-semibold cursor-pointer">
                Semua ({{ count($notifications) }})
            </button>
            <button type="button"
                    @click="category = 'rekrutmen'"
                    :class="category === 'rekrutmen' ? 'bg-[#1E5EFF] text-white shadow-xs' : 'bg-gray-50 text-gray-600 border border-gray-200 hover:bg-gray-100'"
                    class="px-4 py-2 rounded-xl font-semibold cursor-pointer">
                Rekrutmen &amp; Pelamar ({{ $rekrutmenCount }})
            </button>
            <button type="button"
                    @click="category = 'timesheet'"
                    :class="category === 'timesheet' ? 'bg-[#1E5EFF] text-white shadow-xs' : 'bg-gray-50 text-gray-600 border border-gray-200 hover:bg-gray-100'"
                    class="px-4 py-2 rounded-xl font-semibold cursor-pointer">
                Timesheet Asisten ({{ $timesheetCount }})
            </button>
        </div>
    </div>

    <!-- LIST NOTIFIKASI -->
    <div class="space-y-4">
        @forelse($notifications as $notif)
            @php
                $badgeStyle = $notif['category'] === 'rekrutmen'
                    ? 'bg-blue-50 text-[#1E5EFF]'
                    : 'bg-amber-50 text-amber-700';
                $categoryLabel = $notif['category'] === 'rekrutmen'
                    ? 'Rekrutmen Asisten'
                    : 'Timesheet Praktikum';
                $searchText = ($notif['title'] ?? '').' '.($notif['message'] ?? '').' '.($notif['course'] ?? '');
            @endphp
            <div x-show="matches(@js($notif['category']), @js($notif['course']), @js($searchText))"
                 class="bg-white rounded-2xl border border-gray-200/80 p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-lg text-xs font-semibold {{ $badgeStyle }}">
                            {{ $categoryLabel }}
                        </span>
                        <span class="px-3 py-1 bg-gray-50 text-gray-600 border border-gray-200 rounded-lg text-xs font-medium">
                            {{ $notif['course'] }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400">{{ $notif['time'] }}</span>
                        <span x-show="!markedAll" class="w-2 h-2 rounded-full bg-[#1E5EFF]"></span>
                    </div>
                </div>

                <div>
                    <h2 class="text-base font-bold text-gray-900 mb-1">{{ $notif['title'] }}</h2>
                    <p class="text-xs text-gray-600">{{ $notif['message'] }}</p>
                </div>

                <div class="pt-3 border-t border-gray-100 flex justify-end">
                    <a href="{{ $notif['url'] }}"
                       @click="markAllRead()"
                       class="px-4 py-2 rounded-xl bg-blue-50 text-xs font-bold text-[#1E5EFF] hover:bg-blue-100 transition-colors">
                        {{ $notif['action_label'] }}
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-10 text-center">
                <p class="font-bold text-gray-900 text-sm">Belum ada notifikasi baru untuk ditinjau</p>
                <p class="text-xs text-gray-500 mt-1">Pendaftaran pelamar baru dan pengajuan timesheet akan tampil otomatis di sini.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
