<x-guest-layout>
    <div class="auth-header">
        <img src="{{ asset('images/logo-uper.svg') }}" alt="Logo Universitas Pertamina" class="logo-up">
        <h1>Konfirmasi Password</h1>
        <p>Ini adalah area aman aplikasi. Masukkan password Anda terlebih dahulu untuk melanjutkan.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="field">
            <label for="password">Password</label>
            <input id="password"
                   type="password"
                   name="password"
                   placeholder="Masukkan password Anda"
                   autocomplete="current-password"
                   required
                   autofocus>
            @error('password')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="primary">
            Konfirmasi
        </button>
    </form>
</x-guest-layout>
