<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembayaranHonor extends Model
{
    protected $table = 'pembayaran_honor';

    protected $fillable = [
        'lowongan_id',
        'asisten_id',
        'uploaded_by',
        'kode_referensi',
        'periode',
        'total_jam',
        'total_honor',
        'tanggal_bayar',
        'transkrip_path',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'total_jam' => 'decimal:2',
            'total_honor' => 'integer',
        ];
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Pengumuman::class, 'lowongan_id');
    }

    public function asisten(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asisten_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function timesheets(): HasMany
    {
        return $this->hasMany(Timesheet::class, 'pembayaran_honor_id');
    }
}
