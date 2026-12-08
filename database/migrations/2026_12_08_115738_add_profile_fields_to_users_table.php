<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 30)->default('mahasiswa')->after('avatar');
            }
            if (! Schema::hasColumn('users', 'nim_nip')) {
                $table->string('nim_nip', 30)->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'program_studi')) {
                $table->string('program_studi', 100)->nullable()->after('nim_nip');
            }
            if (! Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 25)->nullable()->after('program_studi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['avatar', 'role', 'nim_nip', 'program_studi', 'no_hp'],
                fn (string $column): bool => Schema::hasColumn('users', $column)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
