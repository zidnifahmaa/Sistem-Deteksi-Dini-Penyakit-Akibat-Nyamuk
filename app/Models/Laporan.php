<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    use HasFactory;

    protected $table = 'laporan';

    protected $fillable = [
        'id_user',
        'tanggal',
        'lokasi',
        'gejala',
        'deskripsi',
        'jenis_penyakit',
        'tingkat_resiko',
        'tindak_lanjut',
        'alasan_penolakan',
        'foto',
        'status',
        'diverifikasi_oleh',
        'verified_at',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'verified_at' => 'datetime',
    ];

    public const JENIS_PENYAKIT_OPTIONS = [
        'DBD',
        'Malaria',
        'Chikungunya',
        'Zika',
        'Filariasis',
        'Suspek Infeksi Nyamuk',
        'Lainnya',
    ];

    public const TINGKAT_RESIKO_OPTIONS = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        'kritis' => 'Kritis',
    ];

    // Relasi dengan pelapor
    public function user()
    {
        return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
    }

    // Relasi dengan admin/tenaga medis yang memverifikasi
    public function verifikator()
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh', 'id_user');
    }

    public function riwayatPenanganan()
    {
        return $this->hasMany(RiwayatPenanganan::class, 'id_laporan', 'id');
    }

    public function labelTingkatResiko(): string
    {
        $key = strtolower(trim((string) $this->tingkat_resiko));

        return self::TINGKAT_RESIKO_OPTIONS[$key] ?? ($this->tingkat_resiko ? ucfirst($this->tingkat_resiko) : '-');
    }
}
