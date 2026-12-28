<x-guest-layout>
    <div class="auth-header">
        <x-assistin-brand :size="40" />
        <h1>Atur Ulang Kata Sandi</h1>
        <p>Masukkan kata sandi baru yang kuat untuk mengamankan kembali akun ASSISTIN Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" novalidate data-validate-id>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <label for="email">Alamat Email</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email', $request->email) }}"
                   autocomplete="username"
                   @readonly(filled(old('email', $request->email)))
                   required
                   @if(! filled(old('email', $request->email))) autofocus @endif>
            <p class="error-text" @if(! $errors->has('email')) hidden @endif>{{ $errors->first('email') }}</p>
        </div>

        <div class="field">
            <label for="password">Kata Sandi Baru</label>
            <input id="password"
                   type="password"
                   name="password"
                   minlength="8"
                   placeholder="Minimal 8 karakter"
                   autocomplete="new-password"
                   required
                   @if(filled(old('email', $request->email))) autofocus @endif>
            <p class="error-text" @if(! $errors->has('password')) hidden @endif>{{ $errors->first('password') }}</p>
        </div>

        <div class="field">
            <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   minlength="8"
                   placeholder="Ketik ulang kata sandi baru"
                   autocomplete="new-password"
                   required>
            <p class="error-text" @if(! $errors->has('password_confirmation')) hidden @endif>{{ $errors->first('password_confirmation') }}</p>
        </div>

        <button type="submit" class="primary">
            Simpan Kata Sandi Baru
        </button>
    </form>

    <p class="auth-footer">
        <a href="{{ route('login') }}">← Kembali ke Halaman Masuk</a>
    </p>
</x-guest-layout>
