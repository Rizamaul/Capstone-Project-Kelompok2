<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression tests for bugs found while testing the app (December 2026).
 */
class TemuanPengujianTest extends TestCase
{
    private User $dosen;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::factory()->create(['role' => 'dosen']);
        $this->mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
    }

    // --- Bug 1: timesheet edit can move an entry to a course the student does not assist ---

    public function test_mahasiswa_cannot_move_a_timesheet_to_a_course_they_are_not_assisting(): void
    {
        $ownCourse = $this->createCourse(['honor' => 40000]);
        $registration = $this->approveAssistant($ownCourse, $this->mahasiswa);
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        $foreignCourse = $this->createCourse([
            'dosen_id' => $otherDosen->id,
            'mata_kuliah' => 'Jaringan Komputer',
            'kode' => '3101',
            'honor' => 90000,
        ]);

        $timesheet = Timesheet::query()->create([
            'asisten_id' => $this->mahasiswa->id,
            'lowongan_id' => $ownCourse->id,
            'pendaftaran_id' => $registration->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jumlah_jam' => 2.0,
            'tarif_honor' => 40000,
            'mata_kuliah' => $this->label($ownCourse),
            'aktivitas' => 'Mendampingi praktikum',
            'uraian_pekerjaan' => 'Membantu mahasiswa di laboratorium.',
            'status_approval' => 'pending',
        ]);

        $this->actingAs($this->mahasiswa)
            ->put('/mahasiswa/timesheet/'.$timesheet->id, [
                'matakuliah' => $this->label($foreignCourse),
                'tanggal' => now()->subDay()->toDateString(),
                'jam' => '2.0',
                'aktivitas' => 'Mendampingi praktikum',
                'deskripsi' => 'Membantu mahasiswa di laboratorium.',
            ])
            ->assertSessionHasErrors('matakuliah');

        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'lowongan_id' => $ownCourse->id,
            'mata_kuliah' => $this->label($ownCourse),
            'tarif_honor' => 40000,
        ]);

        $this->actingAs($otherDosen)
            ->get('/dosen/timesheet/'.$timesheet->id)
            ->assertNotFound();
    }

    // --- Bug 2: "Y-m" month parsing overflows on the 29th-31st ---

    public function test_month_filter_shows_the_requested_month_on_the_last_day_of_a_long_month(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00'));

        $course = $this->createCourse();
        $registration = $this->approveAssistant($course, $this->mahasiswa);
        $this->createApprovedTimesheet($course, $registration, '2026-11-18', 'Aktivitas Bulan November');
        $this->createApprovedTimesheet($course, $registration, '2026-12-18', 'Aktivitas Bulan Desember');

        $this->actingAs($this->dosen)
            ->get('/dosen/kelola-kerja/'.$course->id.'?tab=timesheet&bulan=2026-11')
            ->assertOk()
            ->assertSee('Aktivitas Bulan November')
            ->assertDontSee('Aktivitas Bulan Desember');

        $this->actingAs($this->dosen)
            ->get('/dosen/timesheet?bulan=2026-11')
            ->assertOk()
            ->assertSee('Aktivitas Bulan November')
            ->assertDontSee('Aktivitas Bulan Desember');
    }

    public function test_timesheet_pdf_names_the_requested_month_on_the_last_day_of_a_long_month(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00'));

        $html = view('dosen.timesheet.pdf', [
            'entries' => collect(),
            'statistik' => [
                'total' => 0,
                'disetujui' => 0,
                'menunggu' => 0,
                'ditolak' => 0,
                'total_jam' => 0,
                'estimasi_honor' => 0,
            ],
            'filters' => ['bulan' => '2026-11'],
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Bulan: November 2026', $html);
    }

    public function test_paying_a_monthly_bill_on_the_31st_only_pays_that_month(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00'));

        $course = $this->createCourse(['honor' => 50000]);
        $registration = $this->approveAssistant($course, $this->mahasiswa);
        $november = $this->createApprovedTimesheet($course, $registration, '2026-11-05', 'Pertemuan November');
        $december = $this->createApprovedTimesheet($course, $registration, '2026-12-03', 'Pertemuan Desember');

        $this->actingAs($this->dosen)
            ->post('/dosen/kelola-kerja/'.$course->id.'/pembayaran', [
                'asisten_id' => $this->mahasiswa->id,
                'bulan' => '2026-11',
                'tanggal_bayar' => now()->toDateString(),
                'periode' => 'November 2026',
                'bukti_pembayaran' => UploadedFile::fake()->create('bukti-nov.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/dosen/kelola-kerja/'.$course->id.'?tab=honor');

        $this->assertDatabaseHas('timesheet', ['id' => $november->id, 'status_pembayaran' => 'sudah_dibayar']);
        $this->assertDatabaseHas('timesheet', ['id' => $december->id, 'status_pembayaran' => 'belum_dibayar', 'pembayaran_honor_id' => null]);
    }

    // --- Bug 3: application edit is only blocked in the UI, not on the server ---

    public function test_mahasiswa_can_update_an_application_that_is_still_waiting_for_review(): void
    {
        $pendaftaran = $this->createPendaftaran();

        $this->actingAs($this->mahasiswa)
            ->put('/mahasiswa/pendaftaran/'.$pendaftaran->id, $this->applicationUpdateData(['ipk' => '3.90']))
            ->assertRedirect('/mahasiswa/status/'.$pendaftaran->id);

        $this->assertEquals(3.90, (float) $pendaftaran->refresh()->ipk);
    }

    public function test_mahasiswa_cannot_edit_an_application_after_documents_are_verified(): void
    {
        $pendaftaran = $this->createPendaftaran([
            'status_berkas' => 'diverifikasi',
            'berkas_diverifikasi' => true,
        ]);

        $this->actingAs($this->mahasiswa)
            ->get('/mahasiswa/pendaftaran/'.$pendaftaran->id.'/edit')
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->put('/mahasiswa/pendaftaran/'.$pendaftaran->id, $this->applicationUpdateData(['ipk' => '4.00']))
            ->assertForbidden();

        $this->assertEquals(3.10, (float) $pendaftaran->refresh()->ipk);
    }

    public function test_mahasiswa_cannot_edit_an_application_after_the_final_decision(): void
    {
        $pendaftaran = $this->createPendaftaran([
            'status_berkas' => 'diverifikasi',
            'berkas_diverifikasi' => true,
            'hasil_wawancara' => 'lulus',
            'status' => 'disetujui',
            'status_seleksi' => 'disetujui',
            'is_published' => true,
        ]);

        $this->actingAs($this->mahasiswa)
            ->put('/mahasiswa/status/'.$pendaftaran->id, $this->applicationUpdateData(['nim' => '209999999']))
            ->assertForbidden();

        $this->assertSame('202600001', $pendaftaran->refresh()->nim);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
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

    private function createApprovedTimesheet(Pengumuman $course, Pendaftaran $registration, string $tanggal, string $aktivitas): Timesheet
    {
        return Timesheet::query()->create([
            'asisten_id' => $registration->user_id,
            'lowongan_id' => $course->id,
            'pendaftaran_id' => $registration->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'jumlah_jam' => 2.0,
            'tarif_honor' => $course->honor,
            'mata_kuliah' => $this->label($course),
            'aktivitas' => $aktivitas,
            'uraian_pekerjaan' => 'Membantu modul praktikum.',
            'status_approval' => 'approved',
            'status_pembayaran' => 'belum_dibayar',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPendaftaran(array $attributes = []): Pendaftaran
    {
        $course = $this->createCourse();

        return Pendaftaran::query()->create(array_merge([
            'user_id' => $this->mahasiswa->id,
            'lowongan_id' => $course->id,
            'nama' => 'Mahasiswa Penguji',
            'nim' => '202600001',
            'nilai_matkul' => 'A',
            'ipk' => 3.10,
            'motivasi' => 'Saya tertarik membantu pelaksanaan praktikum di laboratorium komputer.',
            'status' => 'menunggu',
            'status_seleksi' => 'menunggu',
            'status_berkas' => 'menunggu',
            'is_published' => false,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function applicationUpdateData(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Mahasiswa Penguji',
            'nim' => '202600001',
            'nilai_matkul' => 'A',
            'ipk' => '3.10',
            'motivasi' => 'Saya tertarik membantu pelaksanaan praktikum di laboratorium komputer.',
        ], $overrides);
    }

    private function label(Pengumuman $course): string
    {
        return $course->kode.' · '.$course->mata_kuliah;
    }
}
