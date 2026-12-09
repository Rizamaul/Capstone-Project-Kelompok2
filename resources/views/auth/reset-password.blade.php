<x-guest-layout>
    <div class="auth-header">
        <img src="{{ asset('images/logo-uper.svg') }}" alt="Logo Universitas Pertamina" class="logo-up">
        <h1>Atur Ulang Password</h1>
        <p>Masukkan password baru yang kuat untuk mengamankan kembali akun ASISTIN Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <label for="email">Alamat Email</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email', $request->email) }}"
                   autocomplete="username"
                   required
                   autofocus>
            @error('email')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password Baru</label>
            <input id="password"
                   type="password"
                   name="password"
                   placeholder="Minimal 8 karakter"
                   autocomplete="new-password"
                   required>
            @error('password')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi Password Baru</label>
            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   placeholder="Ulangi password baru"
                   autocomplete="new-password"
                   required>
            @error('password_confirmation')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="primary">
            Simpan Password Baru
        </button>
    </form>

    <p class="auth-footer">
        <a href="{{ route('login') }}">← Kembali ke Halaman Masuk</a>
    </p>
</x-guest-layout>
