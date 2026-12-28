<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\User;
use Tests\TestCase;

class DosenLowonganControllerTest extends TestCase
{
    private User $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($this->dosen);
    }

    public function test_dosen_lowongan_index_returns_announcements(): void
    {
        $this->createLowongan();

        $response = $this->getJson('/dosen/lowongan');

        $response->assertOk()
            ->assertJsonStructure([
                ['id', 'nama', 'kode', 'status'],
            ]);
    }

    public function test_dosen_can_view_owned_lowongan_detail(): void
    {
        $lowongan = $this->createLowongan();

        $this->get('/dosen/lowongan/'.$lowongan->id)
            ->assertOk()
            ->assertSee($lowongan->mata_kuliah);

        $this->getJson('/dosen/lowongan/'.$lowongan->id)
            ->assertOk()
            ->assertJsonPath('id', $lowongan->id)
            ->assertJsonPath('nama', $lowongan->mata_kuliah);
    }

    public function test_dosen_lowongan_can_toggle_status(): void
    {
        $lowongan = $this->createLowongan();

        $response = $this->patchJson('/dosen/lowongan/'.$lowongan->id.'/status', [
            'status' => 'tutup',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'tutup');

        $this->patchJson('/dosen/lowongan/'.$lowongan->id.'/status', [
            'status' => 'aktif',
        ])->assertOk()
            ->assertJsonPath('data.status', 'aktif');
    }

    public function test_dosen_can_create_a_lowongan(): void
    {
        $response = $this->postJson('/dosen/lowongan', [
            'nama' => 'Jaringan Komputer',
            'kode' => '2404',
            'sks' => 3,
            'kuota' => 2,
            'honor' => 45000,
            'jadwal' => 'Rabu 10.00',
            'tenggat' => now()->addWeek()->toDateString(),
            'syarat' => 'Nilai minimum B.',
            'deskripsi' => 'Mendampingi praktikum jaringan.',
            'status' => 'aktif',
            'berkas_diminta' => ['CV'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nama', 'Jaringan Komputer');
        $this->assertDatabaseHas('pengumuman', [
            'mata_kuliah' => 'Jaringan Komputer',
            'kode' => '2404',
            'honor' => 45000,
            'status_aktif' => true,
            'dosen_id' => $this->dosen->id,
        ]);
    }

    public function test_dosen_cannot_view_or_change_another_dosens_lowongan(): void
    {
        $lowongan = $this->createLowongan();
        $otherDosen = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($otherDosen)
            ->get('/dosen/lowongan/'.$lowongan->id)
            ->assertNotFound();

        $this->actingAs($otherDosen)
            ->put('/dosen/lowongan/'.$lowongan->id, ['nama' => 'Hijacked'])
            ->assertNotFound();

        $this->assertDatabaseHas('pengumuman', [
            'id' => $lowongan->id,
            'mata_kuliah' => 'Algoritma Struktur Data',
            'dosen_id' => $this->dosen->id,
        ]);
    }

    public function test_dosen_lowongan_index_only_lists_their_own_records(): void
    {
        $owned = $this->createLowongan();
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        $other = $this->createLowongan(['dosen_id' => $otherDosen->id, 'kode' => 'OTHER']);

        $response = $this->getJson('/dosen/lowongan');

        $response->assertOk()
            ->assertJsonFragment(['id' => $owned->id])
            ->assertJsonMissing(['id' => $other->id]);
    }

    public function test_dosen_can_update_a_lowongan_and_clear_requested_documents(): void
    {
        $lowongan = $this->createLowongan();

        $response = $this->put('/dosen/lowongan/'.$lowongan->id, [
            'nama' => 'Algoritma dan Struktur Data',
            'status' => 'aktif',
            'berkas_diminta_present' => '1',
        ]);

        $response->assertRedirect('/dosen/lowongan');
        $this->assertDatabaseHas('pengumuman', [
            'id' => $lowongan->id,
            'mata_kuliah' => 'Algoritma dan Struktur Data',
            'berkas_diminta' => '[]',
        ]);
    }

    public function test_dosen_cannot_delete_a_lowongan_with_applicants(): void
    {
        $lowongan = $this->createLowongan();
        Pendaftaran::query()->create([
            'lowongan_id' => $lowongan->id,
            'nama' => 'Mahasiswa Penguji',
            'nim' => '202600001',
            'status' => 'menunggu',
        ]);

        $response = $this->deleteJson('/dosen/lowongan/'.$lowongan->id);

        $response->assertConflict();
        $this->assertModelExists($lowongan);
    }

    public function test_kelola_lowongan_page_renders_create_modal_and_removes_sidebar_create_link(): void
    {
        $response = $this->get('/dosen/lowongan');

        $response->assertOk()
            ->assertDontSee('Buat Lowongan baru')
            ->assertDontSee('Status pendaftaran')
            ->assertSee('Buat Lowongan Asisten Praktikum')
            ->assertSee(route('dosen.lowongan.store'));

        // Creating a lowongan without sending status defaults it to open (status_aktif = true)
        $this->post('/dosen/lowongan', [
            'nama' => 'Keamanan Jaringan',
            'kode' => 'KJ301',
            'sks' => 3,
            'kuota' => 2,
            'jadwal' => 'Kamis, 08.00 - 11.00 WIB',
            'tenggat' => now()->addWeek()->toDateString(),
            'syarat' => 'Nilai B.',
            'deskripsi' => 'Asistensi keamanan jaringan.',
        ])->assertRedirect('/dosen/lowongan');

        $this->assertDatabaseHas('pengumuman', [
            'mata_kuliah' => 'Keamanan Jaringan',
            'status_aktif' => true,
        ]);
    }

    private function createLowongan(array $overrides = []): Pengumuman
    {
        return Pengumuman::query()->create(array_merge([
            'dosen_id' => $this->dosen->id,
            'mata_kuliah' => 'Algoritma Struktur Data',
            'kode' => '2403',
            'sks' => 3,
            'kuota' => 2,
            'jadwal' => 'Senin 08.00',
            'syarat' => 'Nilai minimum B.',
            'berkas_diminta' => json_encode(['CV', 'Transkrip nilai']),
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ], $overrides));
    }
}
