<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $role = strtolower($request->string('role')->toString());
        $defaultRole = in_array($role, ['mahasiswa', 'dosen'], true) ? $role : 'mahasiswa';

        return view('auth.register', [
            'defaultRole' => $defaultRole,
        ]);
    }

    /**
     * Display the registration view defaulted to the Dosen tab.
     */
    public function createDosen(): View
    {
        return view('auth.register', [
            'defaultRole' => 'dosen',
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $hasPortalRole = $request->filled('role');
        $isDosenRole = $request->input('role') === 'dosen';

        $validated = $request->validate([
            'role' => ['nullable', 'in:mahasiswa,dosen'],
            'name' => ['required', 'string', 'max:255'],
            'username' => [$hasPortalRole ? 'required' : 'nullable', 'string', 'min:4', 'max:50', 'alpha_dash', 'unique:'.User::class],
            'identity_number' => [$hasPortalRole ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'dosen_code' => [$isDosenRole ? 'required' : 'nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => [$hasPortalRole ? 'required' : 'nullable', 'string', 'min:8', 'max:20', 'regex:/^(?=.*\d{8,})[0-9+\-\s()]{8,20}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => $hasPortalRole ? ['accepted'] : ['nullable'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'identity_number.required' => 'NIM/NIP wajib diisi.',
            'identity_number.max' => 'NIM/NIP maksimal 30 digit.',
            'identity_number.regex' => 'NIM/NIP hanya boleh berisi angka.',
            'dosen_code.required' => 'Kode registrasi dosen wajib diisi untuk mendaftar sebagai dosen.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.min' => 'Nomor telepon minimal 8 digit angka.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'phone.regex' => 'Nomor telepon harus berupa angka yang valid (minimal 8 digit, contoh: 081234567890).',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'terms.accepted' => 'Anda harus menyetujui Ketentuan Layanan dan Kebijakan Privasi ASSISTIN.',
        ]);

        if (($validated['role'] ?? null) === 'dosen') {
            $expectedCode = trim((string) config('auth.dosen_registration_code', ''));
            $submittedCode = trim((string) ($validated['dosen_code'] ?? ''));

            if ($expectedCode === '') {
                throw ValidationException::withMessages([
                    'dosen_code' => 'Pendaftaran akun dosen sedang dinonaktifkan karena kode registrasi dosen belum dikonfigurasi.',
                ]);
            }

            if (! hash_equals($expectedCode, $submittedCode)) {
                throw ValidationException::withMessages([
                    'dosen_code' => 'Kode registrasi dosen tidak valid. Hubungi administrator prodi untuk mendapatkan kode resmi.',
                ]);
            }
        }

        $user = User::create([
            'name' => $validated['name'],
            'role' => $validated['role'] ?? null,
            'username' => $validated['username'] ?? null,
            'identity_number' => $validated['identity_number'] ?? null,
            'nim_nip' => $validated['identity_number'] ?? null,
            'program_studi' => $hasPortalRole ? 'Ilmu Komputer' : null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'no_hp' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->portalHomeRoute(), absolute: false));
    }
}
