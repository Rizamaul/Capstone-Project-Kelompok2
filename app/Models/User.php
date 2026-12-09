<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'role', 'username', 'identity_number', 'nim_nip', 'program_studi', 'email', 'phone', 'no_hp', 'nama_bank', 'nomor_rekening', 'avatar', 'password'])]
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

    public function getNimNipAttribute(?string $value): ?string
    {
        return $value ?: ($this->attributes['identity_number'] ?? null);
    }

    public function getIdentityNumberAttribute(?string $value): ?string
    {
        return $value ?: ($this->attributes['nim_nip'] ?? null);
    }

    public function getNoHpAttribute(?string $value): ?string
    {
        return $value ?: ($this->attributes['phone'] ?? null);
    }

    public function getPhoneAttribute(?string $value): ?string
    {
        return $value ?: ($this->attributes['no_hp'] ?? null);
    }

    /**
     * URL foto profil pengguna (fallback ke avatar bawaan).
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            return asset('storage/' . $this->avatar);
        }

        return asset('images/foto-avatar.svg');
    }
}
