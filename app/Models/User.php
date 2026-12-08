<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'role', 'username', 'identity_number', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function isDosen(): bool
    {
        return strtolower((string) $this->role) === 'dosen';
    }

    public function isMahasiswa(): bool
    {
        return strtolower((string) $this->role) === 'mahasiswa';
    }

    public function portalHomeRoute(): string
    {
        if ($this->isDosen()) {
            return 'dosen.dashboard';
        }

        if ($this->isMahasiswa()) {
            return 'mahasiswa.dashboard';
        }

        return 'dashboard';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
