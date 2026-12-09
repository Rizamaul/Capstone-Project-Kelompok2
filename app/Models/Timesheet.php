<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'asisten_id',
    'lowongan_id',
    'pendaftaran_id',
    'tanggal',
    'jam_mulai',
    'jam_selesai',
    'jumlah_jam',
    'tarif_honor',
    'mata_kuliah',
    'semester',
    'aktivitas',
    'uraian_pekerjaan',
    'status_approval',
    'status_pembayaran',
    'pembayaran_honor_id',
    'catatan_revisi',
    'reviewed_by',
    'reviewed_at',
])]
class Timesheet extends Model
{
    protected $table = 'timesheet';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_jam' => 'decimal:2',
            'tarif_honor' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function asisten(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asisten_id');
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Pengumuman::class, 'lowongan_id');
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    public function pembayaranHonor(): BelongsTo
    {
        return $this->belongsTo(PembayaranHonor::class, 'pembayaran_honor_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function effectiveHourlyRate(): int
    {
        return (int) ($this->tarif_honor ?? $this->lowongan?->honor ?: 35000);
    }

    public function estimasiHonor(): int
    {
        return (int) round((float) $this->jumlah_jam * $this->effectiveHourlyRate());
    }
}
