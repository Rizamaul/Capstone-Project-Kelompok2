<x-guest-layout>
    <div class="auth-header">
        <img src="{{ asset('images/logo-uper.svg') }}" alt="Logo Universitas Pertamina" class="logo-up">
        <h1>Lupa Kata Sandi?</h1>
        <p>Masukkan alamat email akun ASISTIN Anda, dan kami akan mengirimkan tautan untuk mengatur ulang password.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <p>{{ session('status') }}</p>

            @if (session('local_reset_url'))
                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #a7f3d0;">
                    <p style="font-size: .8rem; margin-bottom: 8px;">
                        <strong>Mode Lokal:</strong> Server email SMTP belum dikonfigurasi (<code>MAIL_MAILER=log</code>), jadi tautan reset langsung tersedia di bawah ini:
                    </p>
                    <a href="{{ session('local_reset_url') }}"
                       style="display: inline-block; padding: 8px 14px; border-radius: 6px; background: #2058b2; color: #fff; font-weight: 600; font-size: .82rem; text-decoration: none;">
                        Buka Halaman Reset Password →
                    </a>
                </div>
            @endif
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
