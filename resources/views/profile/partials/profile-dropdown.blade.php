@php
    $isDosen = ($portal ?? 'mahasiswa') === 'dosen';
    $activeUser = Auth::user()
        ?? \App\Models\User::query()->where('role', $portal ?? 'mahasiswa')->first()
        ?? \App\Models\User::query()->first();
    $avatarUrl = $activeUser?->avatar_url ?? asset('images/foto-avatar.svg');
    $displayName = $activeUser?->name ?? ($isDosen ? 'Nama Dosen Pemangku' : 'Nama Mahasiswa Aktif');
    $identityLabel = $activeUser?->nim_nip ? ($isDosen ? 'NIP ' : 'NIM ').$activeUser->nim_nip : null;
    $subtitle = collect([$identityLabel, $activeUser?->program_studi])->filter()->implode(' · ')
        ?: ($isDosen ? 'Dosen Pengampu' : 'Mahasiswa');
    $emailLabel = $activeUser?->email ?? ($isDosen ? 'Portal Dosen · ASISTIN' : 'Portal Mahasiswa · ASISTIN');
@endphp

<div class="relative {{ $isDosen ? 'pl-6' : 'pl-5' }} border-l border-gray-200"
     x-data="{ openProfile: false }"
     @click.outside="openProfile = false"
     @keydown.escape.window="openProfile = false">
    <button type="button"
            @click.stop="openProfile = !openProfile"
            :aria-expanded="openProfile ? 'true' : 'false'"
            aria-haspopup="true"
            aria-label="Buka menu profil {{ $isDosen ? 'dosen' : 'mahasiswa' }}"
            class="flex items-center gap-3 rounded-xl px-2.5 py-1.5 text-left transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500/20 cursor-pointer select-none">
        <img src="{{ $avatarUrl }}"
             alt="{{ $displayName }}"
             class="w-10 h-10 rounded-full object-cover border border-gray-200 shadow-xs bg-gray-100 shrink-0 pointer-events-none">
        <div class="hidden sm:block text-left pointer-events-none">
            <p class="{{ $isDosen ? 'text-sm' : 'text-xs' }} font-bold text-gray-900 whitespace-nowrap leading-tight">{{ $displayName }}</p>
            <p class="{{ $isDosen ? 'text-xs' : 'text-[10px]' }} text-gray-500 mt-0.5">{{ $subtitle }}</p>
        </div>
        <svg :class="openProfile ? 'rotate-180' : ''"
             class="w-4 h-4 text-gray-400 transition-transform duration-150 shrink-0 pointer-events-none"
             fill="none"
             stroke="currentColor"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>

    <div x-show="openProfile"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         x-cloak
         class="absolute right-0 mt-3 w-60 bg-white rounded-2xl border border-gray-200 shadow-xl z-50 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70">
            <p class="text-xs font-bold text-gray-900 truncate">{{ $displayName }}</p>
            <p class="text-[11px] text-gray-500 truncate mt-0.5">{{ $emailLabel }}</p>
        </div>

        <div class="py-1.5">
            <a href="{{ route('profile.show', ['portal' => $portal]) }}"
               class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold transition-colors {{ request()->routeIs('profile.show') ? 'bg-[#EBF3FF] text-[#1E5EFF]' : 'text-gray-700 hover:bg-gray-50' }}">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                <span>Lihat Profil</span>
            </a>

            <a href="{{ route('profile.edit', ['portal' => $portal]) }}"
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
