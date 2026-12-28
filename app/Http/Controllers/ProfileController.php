<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private function resolveUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function resolvePortal(User $user): string
    {
        return $user->isDosen() ? 'dosen' : 'mahasiswa';
    }

    /**
     * Tampilkan halaman Lihat Profil.
     */
    public function show(Request $request): View
    {
        $user = $this->resolveUser($request);
        $portal = $this->resolvePortal($user);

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
        $user = $this->resolveUser($request);
        $portal = $this->resolvePortal($user);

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
        $user = $this->resolveUser($request);
        $validated = $request->validated();

        $nomorRekening = $user->isDosen() ? null : ($validated['nomor_rekening'] ?? null);
        $namaBank = $user->isDosen() ? null : ($validated['nama_bank'] ?? ($nomorRekening ? 'BNI' : null));
        $nimNip = (! $user->isDosen() && filled($user->nim_nip))
            ? $user->nim_nip
            : ($validated['nim_nip'] ?? null);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nim_nip' => $nimNip,
            'identity_number' => $nimNip,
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

        return Redirect::route('profile.show')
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
            'password.required' => 'Kata sandi wajib diisi untuk konfirmasi penghapusan akun.',
            'password.current_password' => 'Kata sandi yang Anda masukkan tidak sesuai.',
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
