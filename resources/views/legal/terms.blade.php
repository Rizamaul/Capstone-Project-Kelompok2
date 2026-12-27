<x-guest-layout>
    @section('title', 'Ketentuan Layanan')

    <div class="auth-header">
        <x-assistin-brand :size="40" />
        <h1>Ketentuan Layanan ASSISTIN</h1>
        <p>Pedoman penggunaan Portal Rekrutmen &amp; Manajemen Asisten Praktikum.</p>
    </div>

    <div style="font-size: .875rem; color: #374151; line-height: 1.65; display: grid; gap: 14px;">
        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">1. Akun &amp; Peran Pengguna</h2>
            <p>Pengguna wajib mendaftar sesuai peran sebenarnya (Mahasiswa atau Dosen) dengan identitas akademik yang sah. Pendaftaran akun Dosen memerlukan kode registrasi resmi dari administrator atau program studi.</p>
        </section>

        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">2. Keabsahan Data &amp; Berkas</h2>
            <p>Seluruh informasi pendaftaran asisten praktikum, termasuk NIM/NIP, IPK, nilai mata kuliah, CV, transkrip nilai, dan catatan jam kerja (timesheet), harus diisi secara jujur dan sesuai data akademik Universitas Pertamina.</p>
        </section>

        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">3. Batas Jam Kerja &amp; Pencairan Honor</h2>
            <p>Pengajuan timesheet mengikuti batas maksimal 10 jam per minggu dan 40 jam per bulan. Verifikasi aktivitas dan pengiriman bukti pembayaran honor dilakukan oleh dosen pengampu mata kuliah terkait.</p>
        </section>

        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">4. Keamanan Akun</h2>
            <p>Pengguna bertanggung jawab menjaga kerahasiaan kata sandi dan tidak meminjamkan akun kepada pihak lain. Pelanggaran atau pemalsuan data dapat berakibat pembatalan status asisten praktikum.</p>
        </section>
    </div>

    <p class="auth-footer" style="margin-top: 24px;">
        <a href="{{ route('register') }}">← Kembali ke Halaman Pendaftaran</a>
    </p>
</x-guest-layout>
