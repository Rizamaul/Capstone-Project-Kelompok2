<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Dosen') - ASISTIN</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F9FA] font-sans antialiased text-gray-800 overflow-x-hidden">

    <!-- Container Utama Full Screen -->
    <div class="flex min-h-screen w-full relative">
        
        <!-- SIDEBAR KIRI -->
        <aside class="w-[260px] bg-white border-r border-gray-200 fixed inset-y-0 left-0 z-30 flex flex-col justify-between p-6">
            <div>
                <!-- Logo & Brand Universitas Pertamina -->
                <div class="flex items-center gap-3 mb-8">
                    <img src="{{ asset('images/logo-uper.svg') }}" alt="Logo UPER" class="w-12 h-10 object-contain">
                    <div>
                        <h1 class="text-base font-bold text-gray-900 tracking-tight leading-none">ASISTIN</h1>
                        <p class="text-[10px] text-gray-400 font-semibold tracking-wider mt-1">PORTAL DOSEN</p>
                    </div>
                </div>

                <!-- Navigasi Menu -->
                <nav class="space-y-1.5">
                    @php
                        $isDashboard = request()->is('dosen/dashboard');
                        $isKelolaLowongan = request()->is('dosen/lowongan*');
                        $isPendaftar = request()->is('dosen/pendaftar*');
                        $isKelolaKerja = request()->is('dosen/kelola-kerja*') || request()->is('dosen/timesheet*');
                    @endphp

                    <!-- Dashboard -->
                    <a href="{{ route('dosen.dashboard') }}" 
                       class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-colors {{ $isDashboard ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 {{ $isDashboard ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <!-- Kelola Lowongan -->
                    <a href="{{ route('dosen.lowongan.index') }}" 
                       class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-colors {{ $isKelolaLowongan ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 {{ $isKelolaLowongan ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>Kelola Lowongan</span>
                    </a>

                    <!-- Pendaftar -->
                    <a href="{{ route('dosen.pendaftar.index') }}" 
                       class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-colors {{ $isPendaftar ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 {{ $isPendaftar ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.824-1M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.824-1M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Pendaftar</span>
                    </a>

                    <!-- Kelola Kerja -->
                    <a href="{{ route('dosen.kelola-kerja.index') }}" 
                       class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-colors {{ $isKelolaKerja ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-600 hover:bg-gray-50' }}">
                        <svg class="w-5 h-5 {{ $isKelolaKerja ? 'text-[#1E5EFF]' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Kelola Kerja</span>
                    </a>
                </nav>
            </div>

            <!-- Tombol Logout (Sama dengan Mahasiswa: Abu-abu, hover merah) -->
            <div>
                <a href="{{ route('home') }}" aria-label="Keluar ke pilihan ruang kerja" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-red-600 transition-colors group">
                    <svg class="w-5 h-5 text-gray-500 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    <span>Log Out</span>
                    <span class="sr-only">Keluar</span>
                </a>
            </div>
        </aside>

        <!-- KONTEN KANAN -->
        <div class="flex-1 ml-[260px] min-w-0 flex flex-col min-h-screen">
            
            <!-- Navbar Atas  -->
            <header class="h-20 bg-white border-b border-gray-200 sticky top-0 z-40 flex items-center justify-between px-8 w-full">
                <div class="flex flex-1 min-w-0 items-center gap-3">
                    <!-- Badge Semester Ganjil 2026 -->
                    <div class="flex items-center shrink-0">
                        <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-[#EDF5FF] text-[#2058B2] text-xs font-semibold rounded-xl">
                            <span class="w-2 h-2 rounded-full bg-[#1E5EFF]"></span>
                            <span>Semester Ganjil 2026</span>
                        </div>
                    </div>

                    <!-- Kolom Pencarian -->
                    @php
                        $dosenSearchAction = match (true) {
                            request()->is('dosen/timesheet*') => route('dosen.timesheet'),
                            request()->is('dosen/lowongan*') => route('dosen.lowongan.index'),
                            default => route('dosen.pendaftar.index'),
                        };
                    @endphp
                    <form action="{{ $dosenSearchAction }}" method="GET" class="flex-1 min-w-0">
                        <div class="relative w-full">
                            <button type="submit" aria-label="Cari" class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400 hover:text-[#1E5EFF] cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </button>
                            <input
                                type="search"
                                name="q"
                                value="{{ request('q') }}"
                                class="w-full min-w-0 pl-10 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-[#1E5EFF]"
                                placeholder="Cari pendaftar, matakuliah, atau berkas lainnya..."
                            >
                        </div>
                    </form>
                </div>

                <!-- Bagian Kanan: Notifikasi & Profil Dosen (Menempel rapat di pojok kanan) -->
                <div class="flex items-center gap-6 shrink-0 ml-8">
                    <!-- Notifikasi Popover -->
                    <div class="relative" x-data="{ openNotif: false }" @click.outside="openNotif = false" @keydown.escape.window="openNotif = false">
                        <button type="button"
                                @click.stop="openNotif = !openNotif"
                                aria-label="Buka notifikasi dosen"
                                class="relative cursor-pointer text-gray-600 hover:text-[#1E5EFF] p-1 rounded-lg transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                            @if(!empty($dosenNotifications))
                                <span class="absolute top-0 right-0 w-2.5 h-2.5 bg-[#1E5EFF] rounded-full ring-2 ring-white"></span>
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
                                    <p class="text-[11px] text-gray-400">Aktivitas & peninjauan Portal Dosen</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-[#1E5EFF] font-bold text-xs">
                                    {{ count($dosenNotifications ?? []) }}
                                </span>
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                @forelse($dosenNotifications ?? [] as $notif)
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
                                    <a href="{{ $notif['url'] }}" class="flex items-start gap-3 p-4 hover:bg-blue-50/40 transition-colors">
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
                                        Belum ada notifikasi baru untuk ditinjau.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Profil Dosen (Klik -> Menu Profil / Edit Profil / Keluar) -->
                    @php
                        $dosenUser = Auth::user() ?? \App\Models\User::query()->first();
                        $dosenAvatar = $dosenUser?->avatar_url ?? asset('images/foto-avatar.svg');
                        $dosenName = $dosenUser?->name ?? 'Nama Dosen Pemangku';
                        $dosenSubtitle = $dosenUser?->program_studi ?: 'Dosen Pemangku';
                    @endphp
                    <div class="relative pl-6 border-l border-gray-200" data-profile-dropdown>
                        <button type="button"
                                data-profile-trigger
                                aria-expanded="false"
                                aria-haspopup="true"
                                aria-label="Buka menu profil dosen"
                                class="flex items-center gap-3 rounded-xl px-2.5 py-1.5 text-left transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500/20 cursor-pointer select-none">
                            <img src="{{ $dosenAvatar }}" alt="{{ $dosenName }}" class="w-10 h-10 rounded-full object-cover border border-gray-200 shadow-xs bg-gray-100 shrink-0 pointer-events-none">
                            <div class="hidden sm:block pointer-events-none">
                                <p class="text-sm font-bold text-gray-900 whitespace-nowrap leading-tight">{{ $dosenName }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $dosenSubtitle }}</p>
                            </div>
                            <svg data-profile-chevron class="w-4 h-4 text-gray-400 transition-transform duration-150 shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <div data-profile-menu
                             class="hidden absolute right-0 mt-3 w-60 bg-white rounded-2xl border border-gray-200 shadow-xl z-50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70">
                                <p class="text-xs font-bold text-gray-900 truncate">{{ $dosenName }}</p>
                                <p class="text-[11px] text-gray-500 truncate mt-0.5">{{ $dosenUser?->email ?? 'Portal Dosen · ASISTIN' }}</p>
                            </div>

                            <div class="py-1.5">
                                <a href="{{ route('profile.show', ['portal' => 'dosen']) }}"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold transition-colors {{ request()->routeIs('profile.show') ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-700 hover:bg-gray-50' }}">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                    <span>Lihat Profil</span>
                                </a>

                                <a href="{{ route('profile.edit', ['portal' => 'dosen']) }}"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold transition-colors {{ request()->routeIs('profile.edit') ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-700 hover:bg-gray-50' }}">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    <span>Edit Profil</span>
                                </a>
                            </div>

                            <div class="border-t border-gray-100 py-1.5">
                                @auth
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors cursor-pointer">
                                            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                            </svg>
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('home') }}"
                                       class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors">
                                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                        </svg>
                                        <span>Keluar</span>
                                    </a>
                                @endauth
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 w-full p-8">
                @yield('content')
            </main>
        </div>

    </div>

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-profile-dropdown]').forEach(function (wrapper) {
                var trigger = wrapper.querySelector('[data-profile-trigger]');
                var menu = wrapper.querySelector('[data-profile-menu]');
                var chevron = wrapper.querySelector('[data-profile-chevron]');
                if (!trigger || !menu) return;

                function setOpen(isOpen) {
                    menu.classList.toggle('hidden', !isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    if (chevron) {
                        chevron.classList.toggle('rotate-180', isOpen);
                    }
                }

                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var willOpen = menu.classList.contains('hidden');
                    setOpen(willOpen);
                });

                document.addEventListener('click', function (e) {
                    if (!wrapper.contains(e.target)) {
                        setOpen(false);
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        setOpen(false);
                    }
                });
            });
        });
    </script>

</body>
</html>
