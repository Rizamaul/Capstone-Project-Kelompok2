<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Models\User;
use Tests\TestCase;

class TimesheetWorkflowTest extends TestCase
{
    private User $dosen;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::factory()->create(['role' => 'dosen']);
        $this->mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($this->mahasiswa);
    }

    public function test_mahasiswa_can_submit_timesheet(): void
    {
        $lowongan = $this->createApprovedAssistantLowongan();

        $response = $this->post('/mahasiswa/timesheet', [
            'matakuliah' => $lowongan->kode.' · '.$lowongan->mata_kuliah,
            'tanggal' => now()->subDay()->toDateString(),
            'jam' => '3.5',
            'aktivitas' => 'Mendampingi praktikum',
            'deskripsi' => 'Membantu mahasiswa menyelesaikan tugas di laboratorium.',
        ]);

        $response->assertRedirect('/mahasiswa/timesheet');

        $this->assertDatabaseHas('timesheet', [
            'asisten_id' => $this->mahasiswa->id,
            'mata_kuliah' => $lowongan->kode.' · '.$lowongan->mata_kuliah,
            'aktivitas' => 'Mendampingi praktikum',
            'jumlah_jam' => 3.5,
            'status_approval' => 'pending',
        ]);
    }

    public function test_dosen_can_view_timesheet_detail(): void
    {
        $timesheet = Timesheet::query()->create([
            'asisten_id' => $this->mahasiswa->id,
            'lowongan_id' => $this->createActiveLowongan()->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jumlah_jam' => 4.5,
            'mata_kuliah' => '2403 · Algoritma Struktur Data',
            'aktivitas' => 'Mendampingi praktikum',
            'uraian_pekerjaan' => 'Membantu persiapan modul praktikum.',
            'status_approval' => 'pending',
            'catatan_revisi' => null,
        ]);

        $response = $this->actingAs($this->dosen)->get('/dosen/timesheet/'.$timesheet->id);

        $response->assertOk();
        $response->assertSee('Detail Timesheet')
            ->assertSee('Membantu persiapan modul praktikum.');
    }

    public function test_student_timesheet_page_renders_active_courses_and_empty_history(): void
    {
        $lowongan = $this->createApprovedAssistantLowongan();

        $response = $this->get('/mahasiswa/timesheet');

        $response->assertOk()
            ->assertSee('Riwayat TimeSheet')
            ->assertSee($lowongan->kode.' · '.$lowongan->mata_kuliah)
            ->assertSee('Belum ada timesheet.');
    }

    public function test_mahasiswa_who_is_not_approved_assistant_cannot_submit_timesheet(): void
    {
        $lowongan = $this->createActiveLowongan();

        $this->get('/mahasiswa/timesheet')
            ->assertOk()
            ->assertSee('Pengisian timesheet hanya tersedia untuk mahasiswa yang sudah berstatus');

        $response = $this->post('/mahasiswa/timesheet', [
            'matakuliah' => $lowongan->kode.' · '.$lowongan->mata_kuliah,
            'tanggal' => now()->subDay()->toDateString(),
            'jam' => '2',
            'aktivitas' => 'Mendampingi praktikum',
            'deskripsi' => 'Mencoba mengisi sebelum diterima sebagai asisten.',
        ]);

        $response->assertSessionHasErrors('matakuliah');
        $this->assertDatabaseCount('timesheet', 0);
    }

    public function test_dosen_timesheet_page_renders_persisted_entries(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->actingAs($this->dosen)->get('/dosen/timesheet');

        $response->assertOk()
            ->assertSee('Review Timesheet')
            ->assertSee($timesheet->aktivitas)
            ->assertSee('Menunggu');
    }

    public function test_dosen_can_approve_pending_timesheet(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->actingAs($this->dosen)->patch('/dosen/timesheet/'.$timesheet->id.'/status', [
            'status' => 'approved',
        ]);

        $response->assertRedirect('/dosen/timesheet/'.$timesheet->id);
        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'status_approval' => 'approved',
            'catatan_revisi' => null,
        ]);
    }

    public function test_dosen_must_add_a_note_when_rejecting_timesheet(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->actingAs($this->dosen)->patch('/dosen/timesheet/'.$timesheet->id.'/status', [
            'status' => 'rejected',
        ]);

        $response->assertSessionHasErrors('catatan_revisi');
        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'status_approval' => 'pending',
        ]);
    }

    public function test_dosen_can_reject_timesheet_with_a_note(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->actingAs($this->dosen)->patch('/dosen/timesheet/'.$timesheet->id.'/status', [
            'status' => 'rejected',
            'catatan_revisi' => 'Mohon lengkapi rincian aktivitas.',
        ]);

        $response->assertRedirect('/dosen/timesheet/'.$timesheet->id);
        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'status_approval' => 'rejected',
            'catatan_revisi' => 'Mohon lengkapi rincian aktivitas.',
        ]);
    }

    public function test_student_cannot_submit_a_timesheet_for_an_unavailable_course(): void
    {
        $response = $this->post('/mahasiswa/timesheet', [
            'matakuliah' => 'Course that is not open',
            'tanggal' => now()->subDay()->toDateString(),
            'jam' => '2',
            'aktivitas' => 'Mendampingi praktikum',
            'deskripsi' => 'Membantu mahasiswa menyelesaikan tugas.',
        ]);

        $response->assertSessionHasErrors('matakuliah');
        $this->assertDatabaseCount('timesheet', 0);
    }

    public function test_dosen_cannot_review_a_timesheet_twice(): void
    {
        $timesheet = $this->createPendingTimesheet();
        $this->actingAs($this->dosen)->patch('/dosen/timesheet/'.$timesheet->id.'/status', ['status' => 'approved']);

        $response = $this->actingAs($this->dosen)->patch('/dosen/timesheet/'.$timesheet->id.'/status', [
            'status' => 'rejected',
            'catatan_revisi' => 'Sudah ditinjau.',
        ]);

        $response->assertConflict();
        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'status_approval' => 'approved',
            'catatan_revisi' => null,
        ]);
    }

    public function test_dosen_can_bulk_approve_pending_timesheets(): void
    {
        $first = $this->createPendingTimesheet();
        $second = $this->createPendingTimesheet();

        $response = $this->actingAs($this->dosen)->from('/dosen/timesheet')->patch('/dosen/timesheet/approve-pending');

        $response->assertRedirect('/dosen/timesheet');
        $this->assertDatabaseHas('timesheet', [
            'id' => $first->id,
            'status_approval' => 'approved',
        ]);
        $this->assertDatabaseHas('timesheet', [
            'id' => $second->id,
            'status_approval' => 'approved',
        ]);
    }

    public function test_mahasiswa_can_view_timesheet_detail_with_edit_button(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->get('/mahasiswa/timesheet/'.$timesheet->id);

        $response->assertOk()
            ->assertSee('Detail Timesheet')
            ->assertSee('Edit Timesheet')
            ->assertSee(route('mahasiswa.timesheet.edit', $timesheet->id));
    }

    public function test_mahasiswa_can_view_timesheet_edit_form(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->get('/mahasiswa/timesheet/'.$timesheet->id.'/edit');

        $response->assertOk()
            ->assertSee('Edit Data Jam Kerja Asistensi')
            ->assertSee($timesheet->aktivitas);
    }

    public function test_mahasiswa_can_update_timesheet(): void
    {
        $timesheet = $this->createPendingTimesheet();

        $response = $this->put('/mahasiswa/timesheet/'.$timesheet->id, [
            'matakuliah' => $timesheet->mata_kuliah,
            'tanggal' => now()->subDay()->toDateString(),
            'jam' => '4.0',
            'aktivitas' => 'Mendampingi Praktikum Revisi',
            'deskripsi' => 'Uraian pekerjaan diperbaiki sesuai catatan dosen.',
        ]);

        $response->assertRedirect('/mahasiswa/timesheet/'.$timesheet->id);
        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'jumlah_jam' => 4.0,
            'aktivitas' => 'Mendampingi Praktikum Revisi',
            'status_approval' => 'pending',
        ]);
    }

    public function test_dosen_can_export_timesheet_pdf(): void
    {
        $approved = $this->createPendingTimesheet();
        $approved->update(['status_approval' => 'approved']);

        $response = $this->actingAs($this->dosen)->get('/dosen/timesheet/export/pdf?status=approved');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_approved_timesheet_cannot_be_edited_or_updated(): void
    {
        $timesheet = $this->createPendingTimesheet();
        $timesheet->update(['status_approval' => 'approved']);

        $this->get('/mahasiswa/timesheet/'.$timesheet->id)
            ->assertOk()
            ->assertDontSee('Edit Timesheet');

        $this->get('/mahasiswa/timesheet/'.$timesheet->id.'/edit')
            ->assertForbidden();

        $this->put('/mahasiswa/timesheet/'.$timesheet->id, [
            'matakuliah' => $timesheet->mata_kuliah,
            'tanggal' => now()->subDay()->toDateString(),
            'jam' => '8.0',
            'aktivitas' => 'Manipulasi Jam',
            'deskripsi' => 'Mencoba ubah setelah disetujui.',
        ])->assertForbidden();

        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'jumlah_jam' => 2.5,
            'status_approval' => 'approved',
        ]);
    }

    public function test_dosen_cannot_view_or_review_another_dosens_timesheet(): void
    {
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        $lowongan = $this->createActiveLowongan(['dosen_id' => $otherDosen->id]);
        $timesheet = Timesheet::query()->create([
            'asisten_id' => $this->mahasiswa->id,
            'lowongan_id' => $lowongan->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jumlah_jam' => 2.5,
            'mata_kuliah' => $lowongan->kode.' · '.$lowongan->mata_kuliah,
            'aktivitas' => 'Milik dosen lain',
            'uraian_pekerjaan' => 'Data private milik dosen lain.',
            'status_approval' => 'pending',
        ]);

        $this->actingAs($this->dosen)
            ->get('/dosen/timesheet/'.$timesheet->id)
            ->assertNotFound();

        $this->actingAs($this->dosen)
            ->patch('/dosen/timesheet/'.$timesheet->id.'/status', ['status' => 'approved'])
            ->assertNotFound();

        $this->assertDatabaseHas('timesheet', [
            'id' => $timesheet->id,
            'status_approval' => 'pending',
        ]);
    }

    private function createApprovedAssistantLowongan(): Pengumuman
    {
        $lowongan = $this->createActiveLowongan();

        Pendaftaran::query()->create([
            'user_id' => auth()->id(),
            'lowongan_id' => $lowongan->id,
            'nama' => 'Mahasiswa Asisten',
            'nim' => '105223045',
            'status' => 'disetujui',
            'status_seleksi' => 'disetujui',
            'is_published' => true,
        ]);

        return $lowongan;
    }

    private function createActiveLowongan(array $attributes = []): Pengumuman
    {
        return Pengumuman::query()->create(array_merge([
            'dosen_id' => $this->dosen->id,
            'mata_kuliah' => 'Algoritma Struktur Data',
            'kode' => '2403',
            'kuota' => 2,
            'syarat' => 'Nilai minimum B.',
            'berkas_diminta' => json_encode(['CV', 'Transkrip nilai']),
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ], $attributes));
    }

    private function createPendingTimesheet(): Timesheet
    {
        return Timesheet::query()->create([
            'asisten_id' => $this->mahasiswa->id,
            'lowongan_id' => $this->createActiveLowongan()->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jumlah_jam' => 2.5,
            'mata_kuliah' => '2403 · Algoritma Struktur Data',
            'aktivitas' => 'Mendampingi praktikum',
            'uraian_pekerjaan' => 'Membantu mahasiswa di laboratorium.',
            'status_approval' => 'pending',
        ]);
    }
}
