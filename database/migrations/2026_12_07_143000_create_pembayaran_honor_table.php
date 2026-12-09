<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_honor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lowongan_id')->constrained('pengumuman')->cascadeOnDelete();
            $table->unsignedBigInteger('asisten_id')->index();
            $table->unsignedBigInteger('uploaded_by')->nullable()->index();
            $table->string('kode_referensi', 80)->nullable();
            $table->string('periode', 80);
            $table->decimal('total_jam', 6, 2);
            $table->unsignedBigInteger('total_honor');
            $table->date('tanggal_bayar');
            $table->string('transkrip_path', 255);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_honor');
    }
};
