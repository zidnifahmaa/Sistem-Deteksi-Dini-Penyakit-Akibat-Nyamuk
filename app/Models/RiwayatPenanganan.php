<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatPenanganan extends Model
{
    use HasFactory;

    // Menentukan nama tabel secara spesifik
    protected $table = 'riwayat_penanganan';
    protected $primaryKey = 'id_penanganan';

    // Mengizinkan semua kolom diisi (mass assignment)
    protected $guarded = [];

    public static function catatVerifikasi(
        Laporan $laporan,
        int $adminId,
        bool $diverifikasi,
        ?string $keterangan,
        CarbonInterface $waktu
    ): self {
        $labelResiko = $laporan->labelTingkatResiko();

        return self::create([
            'id_laporan' => $laporan->id,
            'id_admin'   => $adminId,
            'tindakan'   => $diverifikasi
                ? "Laporan diverifikasi ({$laporan->jenis_penyakit} - Resiko {$labelResiko})"
                : 'Laporan ditolak',
            'keterangan' => $keterangan,
            'tanggal'    => $waktu->toDateString(),
        ]);
    }
}
