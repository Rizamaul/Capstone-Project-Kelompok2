<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timesheet', function (Blueprint $table) {
            $table->foreignId('lowongan_id')->nullable()->after('asisten_id')->constrained('pengumuman')->nullOnDelete();
            $table->foreignId('pendaftaran_id')->nullable()->after('lowongan_id')->constrained('pendaftaran')->nullOnDelete();
            $table->time('jam_mulai')->nullable()->after('tanggal');
            $table->time('jam_selesai')->nullable()->after('jam_mulai');
            $table->string('semester', 60)->nullable()->after('mata_kuliah');
            $table->unsignedInteger('tarif_honor')->nullable()->after('jumlah_jam');
            $table->string('status_pembayaran', 30)->default('belum_dibayar')->after('status_approval')->index();
            $table->foreignId('pembayaran_honor_id')->nullable()->after('status_pembayaran')->constrained('pembayaran_honor')->nullOnDelete();
            $table->unsignedBigInteger('reviewed_by')->nullable()->after('catatan_revisi');
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('timesheet', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pembayaran_honor_id');
            $table->dropConstrainedForeignId('pendaftaran_id');
            $table->dropConstrainedForeignId('lowongan_id');
            $table->dropColumn([
                'jam_mulai',
                'jam_selesai',
                'semester',
                'tarif_honor',
                'status_pembayaran',
                'reviewed_by',
                'reviewed_at',
            ]);
        });
    }
};
