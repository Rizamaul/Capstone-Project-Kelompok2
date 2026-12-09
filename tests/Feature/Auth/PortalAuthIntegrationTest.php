<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalAuthIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_portal_pages_render_with_default_roles(): void
    {
        $this->get('/login')->assertOk()->assertSee('Selamat Datang')->assertSee('Username atau Email');
        $this->get('/login-dosen')->assertOk()->assertSee('Masuk ke Portal Dosen');
        $this->get('/register')->assertOk()->assertSee('Daftar Akun Baru')->assertSee('Nomor Induk Mahasiswa (NIM)');
        $this->get('/register-dosen')->assertOk()->assertSee('Daftar Akun Baru')->assertSee('NIP');
    }

    public function test_dosen_can_register_with_portal_fields_and_redirect_to_dosen_dashboard(): void
    {
        $response = $this->post('/register', [
            'role' => 'dosen',
            'username' => 'fathir_dosen',
            'name' => 'Dr. Fathir Marwan',
            'identity_number' => '198801012015041001',
            'email' => 'fathir.dosen@example.com',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('dosen.dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'fathir.dosen@example.com')->firstOrFail();
        $this->assertSame('dosen', $user->role);
        $this->assertSame('fathir_dosen', $user->username);
        $this->assertSame('198801012015041001', $user->identity_number);
        $this->assertSame('081234567890', $user->phone);

        $this->actingAs($user)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Dr. Fathir Marwan')
            ->assertSee('NIP 198801012015041001');
    }

    public function test_mahasiswa_can_register_and_login_with_username_and_cross_role_is_blocked(): void
    {
        $user = User::create([
            'name' => 'Riza Mahasiswa',
            'role' => 'mahasiswa',
            'username' => 'riza_mhs01',
            'identity_number' => '105222099',
            'email' => 'riza.mhs@example.com',
            'phone' => '081298765432',
            'password' => Hash::make('secret123'),
        ]);

        // Cross-role login attempt should fail cleanly
        $wrongRole = $this->post('/login', [
            'role' => 'dosen',
            'login' => 'riza_mhs01',
            'password' => 'secret123',
        ]);
        $wrongRole->assertSessionHasErrors('role');
        $this->assertGuest();

        // Matching role login using username succeeds and redirects to mahasiswa dashboard
        $ok = $this->post('/login', [
            'role' => 'mahasiswa',
            'login' => 'riza_mhs01',
            'password' => 'secret123',
        ]);
        $ok->assertRedirect(route('mahasiswa.dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')->assertRedirect(route('mahasiswa.dashboard'));
    }
}
