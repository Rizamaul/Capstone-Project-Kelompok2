<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Tests\TestCase;

class DosenDashboardControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'dosen']));
    }

    public function test_dashboard_renders_persisted_recruitment_announcements(): void
    {
        Pengumuman::query()->create([
            'dosen_id' => 1,
            'mata_kuliah' => 'Jaringan Komputer',
            'kode' => '2404',
            'sks' => 3,
            'kuota' => 2,
            'jadwal' => 'Rabu 10.00',
            'syarat' => 'Nilai minimum B.',
            'deskripsi' => 'Mendampingi praktikum jaringan.',
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ]);

        $response = $this->get('/dosen/dashboard');

        $response->assertOk()
            ->assertSee('Pengumuman terbaru')
            ->assertSee('Jaringan Komputer')
            ->assertSee('2404');
    }

    public function test_dashboard_only_shows_the_logged_in_dosens_applications_and_lowongan(): void
    {
        $owned = Pengumuman::query()->create([
            'dosen_id' => auth()->id(),
            'mata_kuliah' => 'Kelas Saya',
            'kode' => 'OWN01',
            'sks' => 3,
            'kuota' => 2,
            'jadwal' => 'Senin 08.00',
            'syarat' => 'Nilai minimum B.',
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ]);
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        Pengumuman::query()->create([
            'dosen_id' => $otherDosen->id,
            'mata_kuliah' => 'Kelas Orang Lain',
            'kode' => 'OTHER1',
            'sks' => 3,
            'kuota' => 2,
            'jadwal' => 'Selasa 08.00',
            'syarat' => 'Nilai minimum B.',
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ]);

        $response = $this->get('/dosen/dashboard');

        $response->assertOk()
            ->assertSee($owned->mata_kuliah)
            ->assertDontSee('Kelas Orang Lain');
    }
}
