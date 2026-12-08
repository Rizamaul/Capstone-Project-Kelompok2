<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nama_bank')) {
                $table->string('nama_bank', 60)->nullable()->after('no_hp');
            }
            if (! Schema::hasColumn('users', 'nomor_rekening')) {
                $table->string('nomor_rekening', 50)->nullable()->after('nama_bank');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['nama_bank', 'nomor_rekening'],
                fn (string $column): bool => Schema::hasColumn('users', $column)
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
