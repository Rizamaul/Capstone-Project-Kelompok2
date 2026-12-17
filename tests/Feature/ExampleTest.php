<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_homepage_redirects_to_login_instead_of_showing_the_development_role_picker(): void
    {
        $this->get('/')
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_guest_cannot_open_application_areas_or_create_a_placeholder_user(): void
    {
        $this->get('/mahasiswa/dashboard')->assertRedirect(route('login'));
        $this->get('/dosen/dashboard')->assertRedirect(route('login'));
        $this->get('/profile?portal=dosen')->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_authenticated_home_redirects_to_the_users_role_dashboard(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($mahasiswa)->get('/')->assertRedirect(route('mahasiswa.dashboard'));

        $dosen = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($dosen)->get('/')->assertRedirect(route('dosen.dashboard'));
    }

    public function test_users_cannot_open_the_other_role_portal(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($mahasiswa)->get('/dosen/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertSee('x-data="portalLayout"', false)
            ->assertSee('handleSidebarClick($event)', false)
            ->assertDontSee('Buka atau tutup sidebar', false);

        $dosen = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($dosen)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($dosen)->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('x-data="portalLayout"', false)
            ->assertSee('handleSidebarClick($event)', false)
            ->assertDontSee('Buka atau tutup sidebar', false);
    }

    public function test_role_notifications_popover_renders_for_dosen_and_mahasiswa(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $lowongan = Pengumuman::query()->create([
            'dosen_id' => $dosen->id,
            'mata_kuliah' => 'Basis Data',
            'kode' => 'IF202',
            'sks' => 3,
            'kuota' => 2,
            'jadwal' => 'Selasa 09.00',
            'syarat' => 'Nilai B',
            'tenggat' => now()->addWeek(),
            'status_aktif' => true,
        ]);

        Pendaftaran::query()->create([
            'user_id' => $mahasiswa->id,
            'lowongan_id' => $lowongan->id,
            'nama' => 'Budi Santoso',
            'nim' => '105223001',
            'status' => 'menunggu',
            'berkas_diverifikasi' => false,
            'status_berkas' => 'menunggu',
        ]);

        $dosenResponse = $this->actingAs($dosen)->get(route('dosen.dashboard', absolute: false));
        $dosenResponse->assertOk()
            ->assertSee('Pendaftar Baru Menunggu Verifikasi')
            ->assertSee('Budi Santoso melamar pada Basis Data.')
            ->assertSee('toggleNotif()', false)
            ->assertSee('asistin_notif_seen_dosen_', false);

        $mahasiswaResponse = $this->actingAs($mahasiswa)->get(route('mahasiswa.dashboard', absolute: false));
        $mahasiswaResponse->assertOk()
            ->assertSee('Pendaftaran Terkirim')
            ->assertSee('Lamaran Basis Data sedang menunggu peninjauan dosen.')
            ->assertSee('toggleNotif()', false)
            ->assertSee('asistin_notif_seen_mahasiswa_', false);

        $this->actingAs($dosen)->get(route('dosen.notifikasi', absolute: false))
            ->assertOk()
            ->assertSee('Pendaftar Baru Menunggu Verifikasi')
            ->assertSee('Budi Santoso melamar pada Basis Data.')
            ->assertDontSee('Khairul Hilmi');

        $this->actingAs($dosen)->get(route('dosen.kelola-kerja.index', absolute: false))
            ->assertOk()
            ->assertSee('action="'.route('dosen.kelola-kerja.index').'"', false);

        $this->actingAs($mahasiswa)->get(route('mahasiswa.kelola-kerja.index', absolute: false))
            ->assertOk()
            ->assertSee('action="'.route('mahasiswa.kelola-kerja.index').'"', false);
    }
}
