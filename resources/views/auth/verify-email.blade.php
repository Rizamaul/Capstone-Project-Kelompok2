<x-guest-layout>
    <div class="auth-header">
        <img src="{{ asset('images/logo-uper.svg') }}" alt="Logo Universitas Pertamina" class="logo-up">
        <h1>Verifikasi Alamat Email</h1>
        <p>Terima kasih telah mendaftar! Silakan klik tautan verifikasi yang baru saja kami kirimkan ke email Anda.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success" role="status">
            Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="primary">
            Kirim Ulang Email Verifikasi
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="secondary-btn">
            Keluar dari Akun
        </button>
    </form>
</x-guest-layout>
