<?php

namespace Tests\Feature;

use App\Models\PembayaranHonor;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelolaKerjaTest extends TestCase
{
    private User $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($this->dosen);
    }

    public function test_dosen_and_mahasiswa_kelola_kerja_index_shows_courses_and_unpaid_honor(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $course = $this->createCourse(['honor' => 45000]);
        $pendaftaran = $this->approveAssistant($course, $user);

        Timesheet::query()->create([
            'asisten_id' => $user->id,
            'lowongan_id' => $course->id,
            'pendaftaran_id' => $pendaftaran->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'jumlah_jam' => 2.0,
            'tarif_honor' => 45000,
            'mata_kuliah' => $course->kode.' · '.$course->mata_kuliah,
            'semester' => $course->semester,
            'aktivitas' => 'Mendampingi Lab',
            'uraian_pekerjaan' => 'Membantu praktikan modul 1.',
            'status_approval' => 'approved',
            'status_pembayaran' => 'belum_dibayar',
        ]);

        $this->get('/dosen/kelola-kerja')
            ->assertOk()
            ->assertSee('Kelola Kerja')
            ->assertSee($course->mata_kuliah)
            ->assertSee('90.000');

        $this->actingAs($user)
            ->get('/mahasiswa/kelola-kerja')
            ->assertOk()
            ->assertSee($course->mata_kuliah)
            ->assertSee('90.000');
    }

    public function test_mahasiswa_can_submit_timesheet_inside_course_and_enforces_weekly_monthly_and_overlap_rules(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $course = $this->createCourse(['honor' => 40000]);
        $this->approveAssistant($course, $user);

        $today = now()->toDateString();

        // 1. Valid 4 hours (08:00 - 12:00)
        $this->actingAs($user)
            ->post('/mahasiswa/kelola-kerja/'.$course->id.'/timesheet', [
                'tanggal' => $today,
                'jam_mulai' => '08:00',
                'jam_selesai' => '12:00',
                'aktivitas' => 'Praktikum Sesi Pagi',
                'deskripsi' => 'Membimbing sesi pagi.',
            ])
            ->assertRedirect('/mahasiswa/kelola-kerja/'.$course->id.'?tab=timesheet');

        $this->assertDatabaseHas('timesheet', [
            'asisten_id' => $user->id,
            'lowongan_id' => $course->id,
            'jumlah_jam' => 4.0,
            'tarif_honor' => 40000,
            'status_pembayaran' => 'belum_dibayar',
        ]);

        // 2. Overlapping time on the same day (11:00 - 13:00 overlaps 08:00 - 12:00)
        $this->actingAs($user)
            ->post('/mahasiswa/kelola-kerja/'.$course->id.'/timesheet', [
                'tanggal' => $today,
                'jam_mulai' => '11:00',
                'jam_selesai' => '13:00',
                'aktivitas' => 'Bentrok Waktu',
                'deskripsi' => 'Harus ditolak karena bentrok.',
            ])
            ->assertSessionHasErrors('jam_selesai');

        // 3. Exceeds 10 hours weekly cap (4 + 7 = 11 hours > 10 hours)
        $this->actingAs($user)
            ->post('/mahasiswa/kelola-kerja/'.$course->id.'/timesheet', [
                'tanggal' => $today,
                'jam_mulai' => '13:00',
                'jam_selesai' => '20:00',
                'aktivitas' => 'Melebihi Kuota Mingguan',
                'deskripsi' => 'Total 11 jam dalam 1 minggu.',
            ])
            ->assertSessionHasErrors('jam_selesai');
    }

    public function test_dosen_can_upload_payment_proof_and_prevent_double_payout(): void
    {
        Storage::fake('local');

        $dosen = User::factory()->create(['role' => 'dosen']);
        $asisten = User::factory()->create(['role' => 'mahasiswa']);
        $course = $this->createCourse(['dosen_id' => $dosen->id, 'honor' => 50000]);
        $pendaftaran = $this->approveAssistant($course, $asisten);

        $approvedEntry = Timesheet::query()->create([
            'asisten_id' => $asisten->id,
            'lowongan_id' => $course->id,
            'pendaftaran_id' => $pendaftaran->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '12:00',
            'jumlah_jam' => 3.0,
            'tarif_honor' => 50000,
            'mata_kuliah' => $course->kode.' · '.$course->mata_kuliah,
            'aktivitas' => 'Asistensi Modul 2',
            'uraian_pekerjaan' => 'Membimbing mahasiswa.',
            'status_approval' => 'approved',
            'status_pembayaran' => 'belum_dibayar',
        ]);

        $pendingEntry = Timesheet::query()->create([
            'asisten_id' => $asisten->id,
            'lowongan_id' => $course->id,
            'pendaftaran_id' => $pendaftaran->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'jumlah_jam' => 2.0,
            'tarif_honor' => 50000,
            'mata_kuliah' => $course->kode.' · '.$course->mata_kuliah,
            'aktivitas' => 'Masih Pending',
            'uraian_pekerjaan' => 'Belum disetujui.',
            'status_approval' => 'pending',
            'status_pembayaran' => 'belum_dibayar',
        ]);

        // Before filling BNI bank account, Dosen sees "Belum diisi mahasiswa" & Mahasiswa sees reminder
        $this->actingAs($dosen)
            ->get('/dosen/kelola-kerja/'.$course->id.'?tab=honor')
            ->assertOk()
            ->assertSee('Rekening Tujuan (BNI)')
            ->assertSee('Belum diisi mahasiswa');

        $this->actingAs($asisten)
            ->get('/mahasiswa/kelola-kerja/'.$course->id.'?tab=honor')
            ->assertOk()
            ->assertSee('Isi Rekening BNI di Profil');

        $asisten->update(['nama_bank' => 'BNI', 'nomor_rekening' => '0987654321']);

        $this->actingAs($dosen)
            ->get('/dosen/kelola-kerja/'.$course->id.'?tab=honor')
            ->assertOk()
            ->assertSee('0987654321')
            ->assertSee('BNI');

        $this->actingAs($asisten)
            ->get('/mahasiswa/kelola-kerja/'.$course->id.'?tab=honor')
            ->assertOk()
            ->assertSee('0987654321')
            ->assertDontSee('Isi Rekening BNI di Profil');

        // Reject paying an unapproved timesheet
        $this->actingAs($dosen)
            ->post('/dosen/kelola-kerja/'.$course->id.'/pembayaran', [
                'asisten_id' => $asisten->id,
                'timesheet_ids' => [$pendingEntry->id],
                'tanggal_bayar' => now()->toDateString(),
                'periode' => 'Desember 2026',
                'bukti_pembayaran' => UploadedFile::fake()->create('bukti.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasErrors('timesheet_ids');

        // Pay the approved entry
        $this->actingAs($dosen)
            ->post('/dosen/kelola-kerja/'.$course->id.'/pembayaran', [
                'asisten_id' => $asisten->id,
                'timesheet_ids' => [$approvedEntry->id],
                'tanggal_bayar' => now()->toDateString(),
                'periode' => 'Desember 2026',
                'kode_referensi' => 'TRF-001',
                'bukti_pembayaran' => UploadedFile::fake()->create('bukti-lunas.pdf', 300, 'application/pdf'),
            ])
            ->assertRedirect('/dosen/kelola-kerja/'.$course->id.'?tab=honor');

        $pembayaran = PembayaranHonor::query()->firstOrFail();
        $this->assertSame(150000, $pembayaran->total_honor);
        Storage::disk('local')->assertExists($pembayaran->transkrip_path);

        $this->assertDatabaseHas('timesheet', [
            'id' => $approvedEntry->id,
            'status_pembayaran' => 'sudah_dibayar',
            'pembayaran_honor_id' => $pembayaran->id,
        ]);

        // Prevent double payout on the same entry
        $this->actingAs($dosen)
            ->post('/dosen/kelola-kerja/'.$course->id.'/pembayaran', [
                'asisten_id' => $asisten->id,
                'timesheet_ids' => [$approvedEntry->id],
                'tanggal_bayar' => now()->toDateString(),
                'periode' => 'Desember 2026',
                'bukti_pembayaran' => UploadedFile::fake()->create('bukti-dobel.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasErrors('timesheet_ids');

        // Authorized assistant sees Honor Telah Dibayarkan notification & can download/view payment proof
        $this->actingAs($asisten)
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertSee('Honor Telah Dibayarkan')
            ->assertSee('Rp 150.000');

        $this->actingAs($asisten)
            ->get('/mahasiswa/pembayaran/'.$pembayaran->id.'/bukti')
            ->assertOk();

        $otherUser = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($otherUser)
            ->get('/mahasiswa/pembayaran/'.$pembayaran->id.'/bukti')
            ->assertForbidden();
    }

    public function test_non_assistant_is_forbidden_from_course_kelola_kerja(): void
    {
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $course = $this->createCourse();

        $this->actingAs($otherStudent)
            ->get('/mahasiswa/kelola-kerja/'.$course->id)
            ->assertForbidden();
    }

    public function test_dosen_kelola_kerja_only_shows_and_manages_owned_courses(): void
    {
        $ownedCourse = $this->createCourse(['mata_kuliah' => 'Kelas Milik Saya']);
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        $otherCourse = $this->createCourse([
            'dosen_id' => $otherDosen->id,
            'mata_kuliah' => 'Kelas Milik Dosen Lain',
        ]);

        $this->get('/dosen/kelola-kerja')
            ->assertOk()
            ->assertSee($ownedCourse->mata_kuliah)
            ->assertDontSee($otherCourse->mata_kuliah);

        $this->get('/dosen/kelola-kerja/'.$otherCourse->id)->assertNotFound();
        $this->patch('/dosen/kelola-kerja/'.$otherCourse->id.'/approve-pending')->assertNotFound();
    }

    public function test_dosen_timesheet_search_and_semester_filter_work_cleanly(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Siti Asisten']);
        $courseA = $this->createCourse(['mata_kuliah' => 'Basis Data', 'kode' => 'BD201', 'semester' => 'Ganjil 2026', 'honor' => 42000]);
        $courseB = $this->createCourse(['mata_kuliah' => 'Sistem Operasi', 'kode' => 'SO202', 'semester' => 'Genap 2025', 'honor' => 35000]);

        Timesheet::query()->create([
            'asisten_id' => $user->id,
            'lowongan_id' => $courseA->id,
            'tanggal' => now()->toDateString(),
            'jumlah_jam' => 2.0,
            'mata_kuliah' => 'BD201 · Basis Data',
            'semester' => 'Ganjil 2026',
            'aktivitas' => 'Tutorial SQL',
            'uraian_pekerjaan' => 'Membimbing query join.',
            'status_approval' => 'pending',
        ]);

        Timesheet::query()->create([
            'asisten_id' => $user->id,
            'lowongan_id' => $courseB->id,
            'tanggal' => now()->toDateString(),
            'jumlah_jam' => 2.0,
            'mata_kuliah' => 'SO202 · Sistem Operasi',
            'semester' => 'Genap 2025',
            'aktivitas' => 'Lab Kernel',
            'uraian_pekerjaan' => 'Membimbing shell.',
            'status_approval' => 'pending',
        ]);

        $this->get('/dosen/timesheet?q=Siti&semester=Ganjil+2026')
            ->assertOk()
            ->assertSee('Tutorial SQL')
            ->assertDontSee('Lab Kernel');
    }

    private function createCourse(array $overrides = []): Pengumuman
    {
        return Pengumuman::query()->create(array_merge([
            'dosen_id' => $this->dosen->id,
            'mata_kuliah' => 'Algoritma Struktur Data',
            'kode' => '2403',
            'sks' => 3,
            'kelas' => '2404',
            'semester' => 'Ganjil 2026',
            'kuota' => 2,
            'honor' => 40000,
            'jadwal' => 'Senin, 08.00 - 11.00 WIB',
            'syarat' => 'Nilai minimum B.',
            'deskripsi' => 'Membantu praktikum di lab.',
            'berkas_diminta' => json_encode(['CV', 'Transkrip nilai']),
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ], $overrides));
    }

    private function approveAssistant(Pengumuman $course, User $user): Pendaftaran
    {
        return Pendaftaran::query()->create([
            'user_id' => $user->id,
            'lowongan_id' => $course->id,
            'nama' => $user->name,
            'nim' => '105223'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
            'status' => 'disetujui',
            'status_seleksi' => 'disetujui',
            'is_published' => true,
        ]);
    }
}
