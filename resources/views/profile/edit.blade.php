@extends($portalLayout)

@section('title', 'Edit Profil')

@section('content')
@php
    $isDosen = ($portal ?? 'mahasiswa') === 'dosen';
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Edit Profil</h1>
            <p class="text-sm text-gray-500 mt-1">Perbarui foto profil, data diri, dan kata sandi akun Anda.</p>
        </div>

        <a href="{{ route('profile.show') }}"
           class="inline-flex items-center gap-2 self-start sm:self-auto px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
            <span>&larr; Kembali ke Profil</span>
        </a>
    </div>

    {{-- Pesan Notifikasi Sukses --}}
    @if (session('status') === 'password-updated')
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 flex items-center gap-3">
            <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
            <span class="font-medium">Password berhasil diperbarui.</span>
        </div>
    @elseif (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 flex items-center gap-3">
            <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif

    {{-- Pesan Notifikasi Kesalahan Input --}}
    @if ($errors->any() || $errors->updatePassword->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800 flex items-start gap-3">
            <span class="w-7 h-7 rounded-full bg-red-100 text-red-700 flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">!</span>
            <div>
                <p class="font-bold">Perubahan belum dapat disimpan</p>
                <p class="text-xs text-red-700 mt-0.5">Beberapa kolom tidak valid. Silakan periksa pesan kesalahan di bawah ini.</p>
            </div>
        </div>
    @endif

    {{-- 1. Form Ubah Data Diri & Foto Profil --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs">
        <div class="border-b border-gray-100 pb-4">
            <h2 class="text-lg font-bold text-gray-900">Informasi Data Diri</h2>
            <p class="text-xs text-gray-500 mt-1">Data ini ditampilkan pada header dan halaman profil Anda.</p>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
            @csrf
            @method('PATCH')
            {{-- Foto Profil + Live Preview --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-5 rounded-2xl border border-gray-100 bg-[#F8F9FA] p-4">
                <img id="avatar-preview"
                     src="{{ $user->avatar_url }}"
                     alt="Preview Foto Profil"
                     class="w-20 h-20 rounded-2xl border border-gray-200 bg-white object-cover shrink-0">

                <div class="flex-1 space-y-2">
                    <label for="avatar" class="block text-sm font-bold text-gray-800">Foto Profil</label>
                    <input id="avatar"
                           name="avatar"
                           type="file"
                           accept="image/png,image/jpeg,image/webp"
                           onchange="previewAvatar(event)"
                           class="block w-full text-xs text-gray-600 file:mr-4 file:rounded-xl file:border-0 file:bg-[#1E5EFF] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700 cursor-pointer">
                    <p class="text-[11px] text-gray-500">Format JPG, JPEG, PNG, atau WEBP. Maksimal ukuran file 2 MB.</p>

                    @if ($user->avatar)
                        <label class="inline-flex items-center gap-2 pt-1 text-xs font-medium text-red-600 cursor-pointer">
                            <input type="checkbox" name="remove_avatar" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                            <span>Hapus foto profil saat ini dan gunakan avatar bawaan</span>
                        </label>
                    @endif

                    @error('avatar')
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                {{-- Nama Lengkap --}}
                <div>
                    <label for="name" class="block text-xs font-bold text-gray-700">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input id="name"
                           name="name"
                           type="text"
                           value="{{ old('name', $user->name) }}"
                           required
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label for="email" class="block text-xs font-bold text-gray-700">Alamat Email <span class="text-red-500">*</span></label>
                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email', $user->email) }}"
                           required
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- NIM / NIP --}}
                @php
                    $isNimLocked = ! $isDosen && filled($user->nim_nip);
                @endphp
                <div>
                    <label for="nim_nip" class="block text-xs font-bold text-gray-700">{{ $isDosen ? 'NIP / NIDN' : 'NIM' }}</label>
                    <input id="nim_nip"
                           name="nim_nip"
                           type="text"
                           value="{{ $isNimLocked ? $user->nim_nip : old('nim_nip', $user->nim_nip) }}"
                           placeholder="{{ $isDosen ? 'Masukkan NIP / NIDN' : 'Masukkan NIM' }}"
                           @readonly($isNimLocked)
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20 {{ $isNimLocked ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}">
                    @if ($isNimLocked)
                        <p class="mt-1 text-[11px] text-gray-400">NIM dikunci sesuai data registrasi dan tidak dapat diubah sendiri.</p>
                    @endif
                    @error('nim_nip')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Program Studi / Unit --}}
                <div>
                    <label for="program_studi" class="block text-xs font-bold text-gray-700">Program Studi</label>
                    <select id="program_studi"
                            name="program_studi"
                            class="mt-1.5 w-full rounded-xl border-gray-200 bg-gray-50 text-sm font-medium text-gray-800 focus:border-[#1E5EFF] focus:ring-blue-500/20">
                        <option value="Ilmu Komputer" @selected(old('program_studi', $user->program_studi ?: 'Ilmu Komputer') === 'Ilmu Komputer')>
                            Ilmu Komputer
                        </option>
                    </select>
                    <p class="mt-1 text-[11px] text-gray-400">Saat ini ruang lingkup sistem dibatasi untuk Program Studi Ilmu Komputer.</p>
                    @error('program_studi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nomor HP --}}
                <div class="sm:col-span-2">
                    <label for="no_hp" class="block text-xs font-bold text-gray-700">Nomor Telepon / WhatsApp</label>
                    <input id="no_hp"
                           name="no_hp"
                           type="text"
                           value="{{ old('no_hp', $user->no_hp) }}"
                           placeholder="08xxxxxxxxxx"
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                    @error('no_hp')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @unless($isDosen)
                    {{-- Nama Bank --}}
                    <div>
                        <label for="nama_bank" class="block text-xs font-bold text-gray-700">Nama Bank</label>
                        <select id="nama_bank"
                                name="nama_bank"
                                class="mt-1.5 w-full rounded-xl border-gray-200 bg-gray-50 text-sm font-medium text-gray-800 focus:border-[#1E5EFF] focus:ring-blue-500/20">
                            <option value="BNI" @selected(old('nama_bank', $user->nama_bank ?: 'BNI') === 'BNI')>
                                BNI (Bank Negara Indonesia)
                            </option>
                        </select>
                        <p class="mt-1 text-[11px] text-gray-400">Saat ini pembayaran honor hanya menggunakan rekening Bank BNI.</p>
                        @error('nama_bank')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Nomor Rekening --}}
                    <div>
                        <label for="nomor_rekening" class="block text-xs font-bold text-gray-700">Nomor Rekening BNI</label>
                        <input id="nomor_rekening"
                               name="nomor_rekening"
                               type="text"
                               inputmode="numeric"
                               value="{{ old('nomor_rekening', $user->nomor_rekening) }}"
                               placeholder="Masukkan nomor rekening BNI aktif"
                               class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                        <p class="mt-1 text-[11px] text-gray-400">Digunakan untuk penyaluran honor asistensi praktikum.</p>
                        @error('nomor_rekening')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endunless
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('profile.show') }}"
                   class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#1E5EFF] text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    {{-- 2. Form Ubah Kata Sandi --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs">
        <div class="border-b border-gray-100 pb-4">
            <h2 class="text-lg font-bold text-gray-900">Ubah Kata Sandi</h2>
            <p class="text-xs text-gray-500 mt-1">Pastikan akun Anda menggunakan kata sandi yang kuat dan aman.</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="update_password_current_password" class="block text-xs font-bold text-gray-700">Kata Sandi Saat Ini</label>
                <input id="update_password_current_password"
                       name="current_password"
                       type="password"
                       autocomplete="current-password"
                       class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                @if ($errors->updatePassword->has('current_password'))
                    <p class="mt-1 text-xs text-red-600">{{ $errors->updatePassword->first('current_password') }}</p>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="update_password_password" class="block text-xs font-bold text-gray-700">Kata Sandi Baru</label>
                    <input id="update_password_password"
                           name="password"
                           type="password"
                           autocomplete="new-password"
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                    @if ($errors->updatePassword->has('password'))
                        <p class="mt-1 text-xs text-red-600">{{ $errors->updatePassword->first('password') }}</p>
                    @endif
                </div>

                <div>
                    <label for="update_password_password_confirmation" class="block text-xs font-bold text-gray-700">Konfirmasi Kata Sandi Baru</label>
                    <input id="update_password_password_confirmation"
                           name="password_confirmation"
                           type="password"
                           autocomplete="new-password"
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-[#1E5EFF] focus:ring-blue-500/20">
                    @if ($errors->updatePassword->has('password_confirmation'))
                        <p class="mt-1 text-xs text-red-600">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                    @endif
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-gray-100">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-gray-900 text-sm font-semibold text-white shadow-sm hover:bg-gray-800 transition-colors cursor-pointer">
                    Simpan Kata Sandi
                </button>
            </div>
        </form>
    </div>

    {{-- 3. Hapus Akun + Popup Konfirmasi --}}
    <div class="bg-white rounded-2xl border border-red-200 p-6 sm:p-8 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-red-600">Hapus Akun</h2>
                <p class="text-xs text-gray-600 mt-1">Setelah akun dihapus, seluruh data profil Anda akan dihapus secara permanen.</p>
            </div>

            <button type="button"
                    onclick="toggleDeleteModal(true)"
                    class="self-start sm:self-auto px-4 py-2.5 rounded-xl bg-red-600 text-sm font-semibold text-white hover:bg-red-700 transition-colors cursor-pointer">
                Hapus Akun
            </button>
        </div>
    </div>

    {{-- Modal / Popup Konfirmasi Hapus Akun --}}
    <div id="delete-account-modal"
         onclick="if (event.target === this) toggleDeleteModal(false)"
         class="{{ $errors->userDeletion->isNotEmpty() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900">Konfirmasi Hapus Akun</h3>
            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                Apakah Anda yakin ingin menghapus akun ini secara permanen? Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.
            </p>

            <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 space-y-4">
                @csrf
                @method('DELETE')

                <div>
                    <label for="delete_account_password" class="block text-xs font-bold text-gray-700">Kata Sandi</label>
                    <input id="delete_account_password"
                           name="password"
                           type="password"
                           placeholder="Masukkan kata sandi Anda"
                           class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-red-500 focus:ring-red-500/20">
                    @if ($errors->userDeletion->has('password'))
                        <p class="mt-1 text-xs text-red-600">{{ $errors->userDeletion->first('password') }}</p>
                    @endif
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button"
                            onclick="toggleDeleteModal(false)"
                            class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-red-600 text-xs font-semibold text-white hover:bg-red-700 cursor-pointer">
                        Ya, Hapus Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function previewAvatar(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById('avatar-preview').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    function toggleDeleteModal(show) {
        const modal = document.getElementById('delete-account-modal');
        if (!modal) return;
        modal.classList.toggle('hidden', !show);
        modal.classList.toggle('flex', show);
    }
</script>
@endsection
