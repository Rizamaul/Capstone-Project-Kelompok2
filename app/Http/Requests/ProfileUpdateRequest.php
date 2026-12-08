<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id ?? User::query()->value('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($userId),
            ],
            'nim_nip' => ['nullable', 'string', 'max:30'],
            'program_studi' => ['nullable', 'string', Rule::in(['Ilmu Komputer'])],
            'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]*$/'],
            'nama_bank' => ['nullable', 'string', Rule::in(['BNI'])],
            'nomor_rekening' => ['nullable', 'string', 'max:50', 'regex:/^[0-9\-\s]*$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah digunakan oleh akun lain.',
            'nim_nip.max' => 'NIM / NIP maksimal 30 karakter.',
            'program_studi.in' => 'Saat ini program studi yang tersedia hanya Ilmu Komputer.',
            'no_hp.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda +, -, atau spasi.',
            'nama_bank.in' => 'Saat ini bank yang didukung untuk pembayaran hanya BNI.',
            'nomor_rekening.max' => 'Nomor rekening maksimal 50 karakter.',
            'nomor_rekening.regex' => 'Nomor rekening hanya boleh berisi angka, spasi, atau tanda hubung.',
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}
