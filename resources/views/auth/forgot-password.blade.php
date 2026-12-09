<x-guest-layout>
    <div class="auth-header">
        <img src="{{ asset('images/logo-uper.svg') }}" alt="Logo Universitas Pertamina" class="logo-up">
        <h1>Lupa Kata Sandi?</h1>
        <p>Masukkan alamat email akun ASISTIN Anda, dan kami akan mengirimkan tautan untuk mengatur ulang password.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="field">
            <label for="email">Alamat Email</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   placeholder="contoh@universitaspertamina.ac.id"
                   required
                   autofocus>
            @error('email')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="primary">
            Kirim Tautan Reset Password
        </button>
    </form>

    <p class="auth-footer">
        Sudah ingat password? <a href="{{ route('login') }}">Kembali ke Halaman Masuk ›</a>
    </p>
</x-guest-layout>
