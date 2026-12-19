<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendaftaran extends Model
{
    protected $table = 'pendaftaran';

    protected $fillable = [
        'user_id',
        'lowongan_id',
        'nama',
        'nim',
        'nilai_matkul',
        'ipk',
        'motivasi',
        'portfolio',
        'cv_path',
        'transkrip_path',
        'berkas_diverifikasi',
        'status_berkas',
        'catatan_berkas',
        'waktu_verifikasi_berkas',
        'jadwal_wawancara',
        'lokasi_wawancara',
        'catatan_wawancara',
        'metode_wawancara',
        'waktu_wawancara',
        'hasil_wawancara',
        'catatan_hasil_wawancara',
        'status',
        'catatan_dosen',
        'status_seleksi',
        'is_published',
    ];

    protected $casts = [
        'ipk' => 'decimal:2',
        'is_published' => 'boolean',
        'berkas_diverifikasi' => 'boolean',
        'waktu_verifikasi_berkas' => 'datetime',
        'waktu_wawancara' => 'datetime',
    ];

    /**
     * Students may only change an application before the dosen starts reviewing it.
     */
    public function isEditableByMahasiswa(): bool
    {
        return $this->status === 'menunggu'
            && ($this->status_berkas ?? 'menunggu') === 'menunggu'
            && ! $this->berkas_diverifikasi
            && empty($this->jadwal_wawancara)
            && ! $this->is_published;
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Pengumuman::class, 'lowongan_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
