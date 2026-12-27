<x-guest-layout>
    @section('title', 'Kebijakan Privasi')

    <div class="auth-header">
        <x-assistin-brand :size="40" />
        <h1>Kebijakan Privasi ASSISTIN</h1>
        <p>Bagaimana data pribadi dan akademik Anda dikelola di portal ini.</p>
    </div>

    <div style="font-size: .875rem; color: #374151; line-height: 1.65; display: grid; gap: 14px;">
        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">1. Data yang Dikumpulkan</h2>
            <p>Portal ASSISTIN menyimpan data identitas akun (nama lengkap, username, NIM/NIP, program studi, email, nomor telepon), berkas lamaran (CV dan transkrip nilai), log aktivitas timesheet, serta nomor rekening BNI khusus mahasiswa untuk keperluan transfer honor.</p>
        </section>

        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">2. Tujuan Penggunaan Data</h2>
            <p>Seluruh data hanya digunakan untuk proses seleksi asisten praktikum, penjadwalan wawancara, verifikasi jam kerja, serta administrasi pembayaran honor asisten oleh dosen pengampu terkait.</p>
        </section>

        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">3. Akses &amp; Perlindungan Berkas</h2>
            <p>Berkas PDF pendaftaran dan bukti transfer honor tidak dibuka untuk umum dan hanya dapat diakses oleh pemilik akun maupun dosen pengampu mata kuliah yang berwenang. Kata sandi disimpan dalam bentuk terenkripsi (hash).</p>
        </section>

        <section>
            <h2 style="font-size: .95rem; font-weight: 700; color: #111827; margin: 0 0 4px;">4. Pembaruan &amp; Penghapusan Data</h2>
            <p>Pengguna dapat memperbarui data profil, nomor rekening, dan kata sandi kapan saja melalui menu Profil setelah masuk ke portal.</p>
        </section>
    </div>

    <p class="auth-footer" style="margin-top: 24px;">
        <a href="{{ route('register') }}">← Kembali ke Halaman Pendaftaran</a>
    </p>
</x-guest-layout>
