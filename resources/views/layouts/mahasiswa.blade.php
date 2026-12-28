<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Mahasiswa') - ASSISTIN</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-assistin.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F9FA] font-sans antialiased text-gray-800 overflow-x-hidden">

    <!-- Container Utama Full Screen -->
    <div class="flex min-h-screen w-full relative" x-data="portalLayout" @keydown.escape.window="closeMobileMenu()">

        <!-- Backdrop Mobile -->
        <div x-show="mobileMenuOpen"
             x-cloak
             @click="closeMobileMenu()"
             class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs md:hidden"
             aria-hidden="true"></div>

        <!-- SIDEBAR KIRI -->
        <aside id="portal-sidebar"
               :data-collapsed="sidebarCollapsed ? 'true' : 'false'"
               :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
               @click="handleSidebarClick($event)"
               title="Klik sidebar untuk meluaskan / menciutkan"
               class="portal-sidebar fixed inset-y-0 left-0 z-50 flex w-[260px] cursor-pointer flex-col justify-between border-r border-gray-200 bg-white p-5 transition-[transform,width] duration-300 ease-in-out md:z-30 md:p-6">
            <div>
                <!-- Logo & Brand ASSISTIN -->
                <div class="mb-8 flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-3">
                        <img src="{{ asset('images/logo-assistin.svg') }}" alt="Logo ASSISTIN" class="w-10 h-10 object-contain shrink-0">
                        <div class="portal-sidebar-brand min-w-0">
                            <h1 class="text-base font-extrabold text-[#0F172A] tracking-tight leading-none">ASSIST<span class="text-[#155DFC]">IN</span></h1>
                            <p class="text-[9.5px] text-slate-500 font-bold tracking-wider mt-1 uppercase whitespace-nowrap">PORTAL ASISTEN PRAKTIKUM</p>
                        </div>
                    </div>
                    <button type="button"
                            @click.stop="closeMobileMenu()"
                            aria-label="Tutup menu navigasi"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-700 md:hidden cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Navigasi Menu -->
                <nav class="space-y-1.5">
                    @php
                        $isDashboard = request()->is('mahasiswa/dashboard');
                        $isPengumuman = request()->is('mahasiswa/lowongan*');
                        $isStatus = request()->is('mahasiswa/status*');
                        $isKelolaKerja = request()->is('mahasiswa/kelola-kerja*') || request()->is('mahasiswa/timesheet*');
                    @endphp

                    <!-- Dashboard -->
                    <a href="{{ route('mahasiswa.dashboard') }}" 
                       aria-label="Dashboard"
                       title="Dashboard"
                       class="group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all duration-200 hover:translate-x-0.5 {{ $isDashboard ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 shrink-0 {{ $isDashboard ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                        </svg>
                        <span class="portal-sidebar-label">Dashboard</span>
                    </a>

                    <!-- Pengumuman -->
                    <a href="{{ route('mahasiswa.lowongan.index') }}" 
                       aria-label="Pengumuman"
                       title="Pengumuman"
                       class="group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all duration-200 hover:translate-x-0.5 {{ $isPengumuman ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 shrink-0 {{ $isPengumuman ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span class="portal-sidebar-label">Pengumuman</span>
                    </a>

                    <!-- Status Pendaftaran -->
                    <a href="{{ route('mahasiswa.status') }}" 
                       aria-label="Status Pendaftaran"
                       title="Status Pendaftaran"
                       class="group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all duration-200 hover:translate-x-0.5 {{ $isStatus ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 shrink-0 {{ $isStatus ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="portal-sidebar-label">Status Pendaftaran</span>
                    </a>

                    <!-- Kelola Kerja -->
                    <a href="{{ route('mahasiswa.kelola-kerja.index') }}" 
                       aria-label="Kelola Kerja"
                       title="Kelola Kerja"
                       class="group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all duration-200 hover:translate-x-0.5 {{ $isKelolaKerja ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 shrink-0 {{ $isKelolaKerja ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="portal-sidebar-label">Kelola Kerja</span>
                    </a>
                </nav>
            </div>

            <!-- Tombol Logout -->
            <div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" aria-label="Keluar" title="Keluar" class="portal-sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-red-600 transition-colors text-left cursor-pointer">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span class="portal-sidebar-label">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- AREA KONTEN (KANAN) -->
        <div class="portal-content ml-0 md:ml-[260px] flex min-h-screen min-w-0 flex-1 flex-col transition-[margin] duration-300 ease-in-out">
            
            <!-- TOP BAR HEADER -->
            <header class="sticky top-0 z-40 flex min-h-16 items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 sm:px-6 md:h-20 md:px-8">
                <div class="flex flex-1 min-w-0 items-center gap-3">
                    <!-- Tombol Buka/Tutup Sidebar -->
                    <button type="button"
                            @click="toggleSidebar()"
                            aria-label="Buka atau tutup menu navigasi"
                            title="Menu navigasi"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:border-blue-200 hover:text-[#1E5EFF] transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <!-- Badge Semester -->
                    <div class="hidden shrink-0 items-center gap-2 rounded-xl bg-[#EDF5FF] px-3.5 py-2 text-xs font-semibold text-[#1E5EFF] sm:inline-flex">
                        <span class="w-2 h-2 rounded-full bg-[#1E5EFF]"></span>
                        <span>Semester Ganjil 2026</span>
                    </div>

                    <!-- Search Input Bar -->
                    @php
                        $mahasiswaSearchAction = match (true) {
                            request()->routeIs('mahasiswa.kelola-kerja.show') => url()->current(),
                            request()->is('mahasiswa/kelola-kerja*') => route('mahasiswa.kelola-kerja.index'),
                            request()->is('mahasiswa/status*') => route('mahasiswa.status'),
                            default => route('mahasiswa.lowongan.index'),
                        };
                        $mahasiswaSearchPlaceholder = match (true) {
                            request()->routeIs('mahasiswa.kelola-kerja.show') => 'Cari aktivitas timesheet...',
                            request()->is('mahasiswa/kelola-kerja*') => 'Cari mata kuliah asistensi...',
                            request()->is('mahasiswa/status*') => 'Cari status pendaftaran mata kuliah...',
                            default => 'Cari lowongan atau mata kuliah...',
                        };
                    @endphp
                    <form action="{{ $mahasiswaSearchAction }}" method="GET" class="min-w-0 flex-1 max-w-xl">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </span>
                            <input type="search" 
                                   name="q" 
                                   value="{{ request('q') }}"
                                   placeholder="{{ $mahasiswaSearchPlaceholder }}" 
                                   class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-[#1E5EFF] transition-colors">
                        </div>
                    </form>
                </div>

                <!-- Profile & Notifications -->
                <div class="flex shrink-0 items-center gap-3 sm:gap-5">
                    <!-- Bell Icon with notification popover -->
                    @php
                        $hasMahasiswaNotif = !empty($mahasiswaNotifications);
                        $mahasiswaNotifKey = 'asistin_notif_seen_mahasiswa_'.(auth()->id() ?? 'guest');
                    @endphp
                    <div class="relative"
                         data-has-notif="{{ $hasMahasiswaNotif ? '1' : '0' }}"
                         data-signature="{{ $mahasiswaNotifSignature ?? '' }}"
                         data-seen-key="{{ $mahasiswaNotifKey }}"
                         x-data="notifBell"
                         @click.outside="openNotif = false"
                         @keydown.escape.window="openNotif = false">
                        <button type="button"
                                @click.stop="toggleNotif()"
                                aria-label="Buka notifikasi mahasiswa"
                                class="relative text-gray-500 hover:text-[#1E5EFF] p-1 rounded-lg transition-colors cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            @if($hasMahasiswaNotif)
                                <span x-show="hasUnread" x-cloak class="absolute top-0 right-0 w-2 h-2 bg-[#1E5EFF] rounded-full ring-2 ring-white"></span>
                            @endif
                        </button>

                        <div x-show="openNotif"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             x-cloak
                             class="absolute right-0 mt-3 w-80 sm:w-96 bg-white rounded-2xl border border-gray-200 shadow-xl z-50 overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between bg-gray-50/60">
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Notifikasi</h3>
                                    <p class="text-[11px] text-gray-400">Pembaruan pendaftaran & timesheet Anda</p>
                                </div>
                                <span :class="hasUnread ? 'bg-blue-50 text-[#1E5EFF]' : 'bg-gray-100 text-gray-500'"
                                      class="px-2 py-0.5 rounded-full font-bold text-xs">
                                    {{ count($mahasiswaNotifications ?? []) }}
                                </span>
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                @forelse($mahasiswaNotifications ?? [] as $notif)
                                    @php
                                        $dotClass = match($notif['type']) {
                                            'success' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                                            'danger' => 'bg-red-50 text-red-600 border-red-200',
                                            'warning' => 'bg-amber-50 text-amber-600 border-amber-200',
                                            default => 'bg-blue-50 text-[#1E5EFF] border-blue-200',
                                        };
                                        $iconChar = match($notif['type']) {
                                            'success' => '✓',
                                            'danger' => '✕',
                                            'warning' => '!',
                                            default => 'i',
                                        };
                                    @endphp
                                    <a href="{{ $notif['url'] }}" @click="markSeen()" class="flex items-start gap-3 p-4 hover:bg-blue-50/40 transition-colors">
                                        <span class="w-7 h-7 rounded-full border flex items-center justify-center shrink-0 text-xs font-bold {{ $dotClass }}">
                                            {{ $iconChar }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-gray-900">{{ $notif['title'] }}</p>
                                            <p class="text-xs text-gray-600 mt-0.5 break-words">{{ $notif['message'] }}</p>
                                            <p class="text-[10px] text-gray-400 mt-1">{{ $notif['time'] }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <div class="p-6 text-center text-xs text-gray-400">
                                        Belum ada notifikasi terbaru.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    @include('profile.partials.profile-dropdown', ['portal' => 'mahasiswa'])
                </div>
            </header>

            <!-- ISI KONTEN UTAMA -->
            <main class="portal-page-enter min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
                @if(session('success'))
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>

            <!-- FOOTER -->
            <footer class="py-6 text-center text-xs text-gray-400">
                ASSISTIN · Portal Asisten Praktikum
            </footer>

        </div>

    </div>

</body>
</html>
