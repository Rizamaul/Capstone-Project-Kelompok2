<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $hasRole = match ($role) {
            'dosen' => $user->isDosen(),
            'mahasiswa' => $user->isMahasiswa(),
            default => false,
        };

        abort_unless($hasRole, 403);

        return $next($request);
    }
}
