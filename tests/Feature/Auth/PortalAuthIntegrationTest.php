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
        $this->get('/register-dosen')->assertOk()->assertSee('Daftar Akun Baru')->assertSee('NIP')->assertSee('Kode Registrasi Dosen');
    }

    public function test_dosen_can_register_with_portal_fields_and_redirect_to_dosen_dashboard(): void
    {
        $response = $this->post('/register', [
            'role' => 'dosen',
            'username' => 'fathir_dosen',
            'name' => 'Dr. Fathir Marwan',
            'identity_number' => '198801012015041001',
            'dosen_code' => config('auth.dosen_registration_code'),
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

    public function test_dosen_registration_is_rejected_without_valid_dosen_code(): void
    {
        $missing = $this->post('/register', [
            'role' => 'dosen',
            'username' => 'calon_dosen_1',
            'name' => 'Mahasiswa Iseng',
            'identity_number' => '198801012015041002',
            'email' => 'iseng1@example.com',
            'phone' => '081234567891',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $missing->assertSessionHasErrors('dosen_code');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'iseng1@example.com']);

        $wrong = $this->post('/register', [
            'role' => 'dosen',
            'username' => 'calon_dosen_2',
            'name' => 'Mahasiswa Iseng 2',
            'identity_number' => '198801012015041003',
            'dosen_code' => 'KODE-SALAH',
            'email' => 'iseng2@example.com',
            'phone' => '081234567892',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $wrong->assertSessionHasErrors('dosen_code');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'iseng2@example.com']);
    }

    public function test_dosen_registration_is_blocked_when_dosen_code_is_not_configured(): void
    {
        config(['auth.dosen_registration_code' => '']);

        $response = $this->post('/register', [
            'role' => 'dosen',
            'username' => 'calon_dosen_3',
            'name' => 'Dosen Tanpa Config',
            'identity_number' => '198801012015041004',
            'dosen_code' => 'DOSEN-ASSISTIN-2026',
            'email' => 'iseng3@example.com',
            'phone' => '081234567893',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('dosen_code');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'iseng3@example.com']);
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

    public function test_legal_pages_custom_404_and_consistent_auth_ui_render_cleanly(): void
    {
        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Ketentuan Layanan ASSISTIN');

        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi ASSISTIN');

        $this->get('/register')
            ->assertOk()
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee('Ulangi Kata Sandi')
            ->assertSee('novalidate', false)
            ->assertDontSee('Ulang Password')
            ->assertDontSee('Email (Wajib)');

        $this->get('/halaman-yang-tidak-pernah-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Ke Halaman Masuk');
    }

    public function test_registration_rejects_non_numeric_phone_numbers(): void
    {
        $this->post('/register', [
            'role' => 'mahasiswa',
            'username' => 'mhs_telepon_1',
            'name' => 'Mahasiswa Telepon',
            'identity_number' => '105222111',
            'email' => 'telp1@example.com',
            'phone' => 'abcdefgh',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertSessionHasErrors('phone');

        $this->post('/register', [
            'role' => 'mahasiswa',
            'username' => 'mhs_telepon_2',
            'name' => 'Mahasiswa Telepon 2',
            'identity_number' => '105222112',
            'email' => 'telp2@example.com',
            'phone' => '--------',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'telp1@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'telp2@example.com']);
    }
}
