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

        $validated = $request->validate([
            'role' => ['nullable', 'in:mahasiswa,dosen'],
            'name' => ['required', 'string', 'max:255'],
            'username' => [$hasPortalRole ? 'required' : 'nullable', 'string', 'min:4', 'max:50', 'alpha_dash', 'unique:'.User::class],
            'identity_number' => [$hasPortalRole ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => [$hasPortalRole ? 'required' : 'nullable', 'string', 'min:8', 'max:25'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => $hasPortalRole ? ['accepted'] : ['nullable'],
        ], [
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'identity_number.regex' => 'NIM/NIP hanya boleh berisi angka.',
            'terms.accepted' => 'Anda harus menyetujui Ketentuan Layanan dan Kebijakan Privasi ASSISTIN.',
        ]);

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
