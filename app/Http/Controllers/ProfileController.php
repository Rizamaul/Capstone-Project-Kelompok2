<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Ambil pengguna aktif (mendukung mode login maupun development role-picker).
     */
    private function resolveUser(Request $request): User
    {
        if ($request->user()) {
            return $request->user();
        }

        $portal = $this->resolvePortal($request);
        $user = User::query()->where('role', $portal)->first() ?? User::query()->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => $portal === 'dosen' ? 'Nama Dosen Pemangku' : 'Nama Mahasiswa Aktif',
                'email' => $portal === 'dosen' ? 'dosen@universitaspertamina.ac.id' : 'mahasiswa@student.universitaspertamina.ac.id',
                'password' => Hash::make(Str::random(24)),
                'role' => $portal,
                'program_studi' => 'Ilmu Komputer',
            ]);
        }

        return $user;
    }

    /**
     * Tentukan portal aktif ('dosen' atau 'mahasiswa').
     */
    private function resolvePortal(Request $request): string
    {
        $requested = strtolower((string) $request->query('portal', $request->input('portal', '')));

        if (in_array($requested, ['dosen', 'mahasiswa'], true)) {
            $request->session()->put('active_portal', $requested);

            return $requested;
        }

        $sessionPortal = strtolower((string) $request->session()->get('active_portal', ''));
        if (in_array($sessionPortal, ['dosen', 'mahasiswa'], true)) {
            return $sessionPortal;
        }

        $role = strtolower((string) ($request->user()?->role ?? 'mahasiswa'));

        return str_contains($role, 'dosen') ? 'dosen' : 'mahasiswa';
    }

    /**
     * Tampilkan halaman Lihat Profil.
     */
    public function show(Request $request): View
    {
        $portal = $this->resolvePortal($request);
        $user = $this->resolveUser($request);

        return view('profile.show', [
            'user' => $user,
            'portal' => $portal,
            'portalLayout' => $portal === 'dosen' ? 'layouts.dosen' : 'layouts.mahasiswa',
        ]);
    }

    /**
     * Tampilkan halaman Edit Profil.
     */
    public function edit(Request $request): View
    {
        $portal = $this->resolvePortal($request);
        $user = $this->resolveUser($request);

        return view('profile.edit', [
            'user' => $user,
            'portal' => $portal,
            'portalLayout' => $portal === 'dosen' ? 'layouts.dosen' : 'layouts.mahasiswa',
        ]);
    }

    /**
     * Simpan perubahan data diri & foto profil.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $portal = $this->resolvePortal($request);
        $user = $this->resolveUser($request);
        $validated = $request->validated();

        $nomorRekening = $validated['nomor_rekening'] ?? null;
        $namaBank = $validated['nama_bank'] ?? ($nomorRekening ? 'BNI' : null);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nim_nip' => $validated['nim_nip'] ?? null,
            'identity_number' => $validated['nim_nip'] ?? null,
            'program_studi' => $validated['program_studi'] ?? $user->program_studi,
            'no_hp' => $validated['no_hp'] ?? null,
            'phone' => $validated['no_hp'] ?? null,
            'nama_bank' => $namaBank,
            'nomor_rekening' => $nomorRekening,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->boolean('remove_avatar') && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        $routeParams = $request->filled('portal') ? ['portal' => $portal] : [];

        return Redirect::route('profile.show', $routeParams)
            ->with('status', 'Data profil berhasil disimpan.');
    }

    /**
     * Hapus akun pengguna secara permanen.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Password wajib diisi untuk konfirmasi penghapusan akun.',
            'password.current_password' => 'Password yang Anda masukkan tidak sesuai.',
        ]);

        $user = $this->resolveUser($request);

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        if (Auth::check()) {
            Auth::logout();
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('status', 'Akun Anda telah berhasil dihapus.');
    }
}
