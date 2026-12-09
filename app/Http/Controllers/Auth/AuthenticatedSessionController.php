<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        $role = strtolower($request->string('role')->toString());
        $defaultRole = in_array($role, ['mahasiswa', 'dosen'], true) ? $role : 'mahasiswa';

        return view('auth.login', [
            'defaultRole' => $defaultRole,
        ]);
    }

    /**
     * Display the login view defaulted to the Dosen tab.
     */
    public function createDosen(): View
    {
        return view('auth.login', [
            'defaultRole' => 'dosen',
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        $targetRoute = $user?->portalHomeRoute() ?? 'dashboard';

        if ($targetRoute === 'dashboard' && in_array($request->input('role'), ['dosen', 'mahasiswa'], true)) {
            $targetRoute = $request->input('role').'.dashboard';
        }

        return redirect()->intended(route($targetRoute, absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
