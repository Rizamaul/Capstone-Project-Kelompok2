<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_uses_authenticated_role_and_syncs_auth_columns(): void
    {
        $user = User::factory()->create([
            'role' => 'dosen',
            'identity_number' => '198801012015041002',
            'phone' => '081211112222',
        ]);

        $this->actingAs($user)
            ->get('/profile?portal=mahasiswa')
            ->assertOk()
            ->assertSee('198801012015041002')
            ->assertSee('081211112222')
            ->assertSee('Edit Profil')
            ->assertSee('Akun Dosen')
            ->assertDontSee('Akun Mahasiswa');

        $this->actingAs($user)
            ->get('/profile/edit?portal=mahasiswa')
            ->assertOk()
            ->assertSee('Informasi Data Diri')
            ->assertDontSee('Nomor Rekening BNI');

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Dr. Dias Updated',
                'email' => $user->email,
                'nim_nip' => '198801012015049999',
                'program_studi' => 'Ilmu Komputer',
                'no_hp' => '081299990000',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Dr. Dias Updated', $user->name);
        $this->assertSame('198801012015049999', $user->nim_nip);
        $this->assertSame('198801012015049999', $user->identity_number);
        $this->assertSame('Ilmu Komputer', $user->program_studi);
        $this->assertSame('081299990000', $user->no_hp);
        $this->assertSame('081299990000', $user->phone);
        $this->assertNull($user->nama_bank);
        $this->assertNull($user->nomor_rekening);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('Nama Bank')
            ->assertDontSee('Nomor Rekening');

        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($mahasiswa)
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee('Nomor Rekening BNI');

        $this->actingAs($mahasiswa)
            ->patch('/profile', [
                'name' => $mahasiswa->name,
                'email' => $mahasiswa->email,
                'program_studi' => 'Ilmu Komputer',
                'nama_bank' => 'BNI',
                'nomor_rekening' => '1234567890',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->actingAs($mahasiswa)
            ->get('/profile')
            ->assertOk()
            ->assertSee('BNI')
            ->assertSee('1234567890');
    }

    public function test_invalid_bank_prodi_and_account_number_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile/edit')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'program_studi' => 'Teknik Sipil',
                'nama_bank' => 'BCA',
                'nomor_rekening' => 'ABC-INVALID!',
            ])
            ->assertSessionHasErrors(['program_studi', 'nama_bank', 'nomor_rekening'])
            ->assertRedirect('/profile/edit');
    }

    public function test_mahasiswa_cannot_modify_existing_nim_from_profile(): void
    {
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'nim_nip' => '105223045',
            'identity_number' => '105223045',
        ]);

        $this->actingAs($mahasiswa)
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee('readonly', false)
            ->assertSee('NIM dikunci sesuai data registrasi');

        $this->actingAs($mahasiswa)
            ->patch('/profile', [
                'name' => $mahasiswa->name,
                'email' => $mahasiswa->email,
                'nim_nip' => '999999999',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $mahasiswa->refresh();
        $this->assertSame('105223045', $mahasiswa->nim_nip);
        $this->assertSame('105223045', $mahasiswa->identity_number);
    }

    public function test_forbidden_route_renders_indonesian_403_page(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($mahasiswa)
            ->get('/dosen/dashboard')
            ->assertForbidden()
            ->assertSee('ERROR 403')
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Dashboard');
    }
}
