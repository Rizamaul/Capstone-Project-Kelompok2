<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        try {
            $status = Password::sendResetLink(
                $request->only('email')
            );
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim email reset kata sandi: '.$exception->getMessage());

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Gagal mengirim email reset kata sandi. Periksa konfigurasi SMTP server pada .env.',
                ]);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            $message = match ($status) {
                Password::INVALID_USER => 'Alamat email tersebut tidak terdaftar di sistem ASSISTIN.',
                Password::RESET_THROTTLED => 'Terlalu banyak permintaan reset kata sandi. Silakan tunggu sebentar lalu coba lagi.',
                default => 'Permintaan reset kata sandi tidak dapat diproses saat ini.',
            };

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        $redirect = back()->with(
            'status',
            'Tautan reset kata sandi telah dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.'
        );

        // When running locally with the log mail driver (no real SMTP server), surface a one-click reset URL.
        if (app()->isLocal() && config('mail.default') === 'log') {
            $user = User::query()->where('email', $request->string('email')->toString())->first();
            if ($user) {
                $token = Password::broker()->createToken($user);
                $redirect->with('local_reset_url', route('password.reset', [
                    'token' => $token,
                    'email' => $user->email,
                ]));
            }
        }

        return $redirect;
    }
}
