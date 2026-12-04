<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan', 'jenis_penyakit')) {
                $table->string('jenis_penyakit', 100)->nullable()->after('deskripsi');
            }

            if (!Schema::hasColumn('laporan', 'tingkat_resiko')) {
                $table->string('tingkat_resiko', 30)->nullable()->after('jenis_penyakit');
            }

            if (!Schema::hasColumn('laporan', 'tindak_lanjut')) {
                $table->text('tindak_lanjut')->nullable()->after('tingkat_resiko');
            }

            if (!Schema::hasColumn('laporan', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')->nullable()->after('tindak_lanjut');
            }

            if (!Schema::hasColumn('laporan', 'diverifikasi_oleh')) {
                $table->integer('diverifikasi_oleh')->nullable()->after('status');
                $table->foreign('diverifikasi_oleh')
                    ->references('id_user')
                    ->on('pengguna')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('laporan', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('diverifikasi_oleh');
            }
        });
    }

    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            if (Schema::hasColumn('laporan', 'diverifikasi_oleh')) {
                $table->dropForeign(['diverifikasi_oleh']);
            }

            $columns = array_filter([
                'jenis_penyakit',
                'tingkat_resiko',
                'tindak_lanjut',
                'alasan_penolakan',
                'diverifikasi_oleh',
                'verified_at',
            ], fn (string $column) => Schema::hasColumn('laporan', $column));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
