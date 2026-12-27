<x-guest-layout>
    <div class="auth-header">
        <x-assistin-brand :size="40" />
        <h1>Konfirmasi Kata Sandi</h1>
        <p>Ini adalah area aman aplikasi. Masukkan kata sandi Anda terlebih dahulu untuk melanjutkan.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" novalidate data-validate-id>
        @csrf

        <div class="field">
            <label for="password">Kata Sandi</label>
            <input id="password"
                   type="password"
                   name="password"
                   placeholder="Masukkan kata sandi Anda"
                   autocomplete="current-password"
                   required
                   autofocus>
            <p class="error-text" @if(! $errors->has('password')) hidden @endif>{{ $errors->first('password') }}</p>
        </div>

        <button type="submit" class="primary">
            Konfirmasi
        </button>
    </form>
</x-guest-layout>
