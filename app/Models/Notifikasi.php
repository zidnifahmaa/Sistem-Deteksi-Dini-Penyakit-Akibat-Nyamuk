<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';

    protected $fillable = ['id_user', 'id_laporan', 'pesan', 'status', 'tanggal'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id');
    }

    public static function untukUser(int $idUser, bool $urutTanggalDulu = false): Collection
    {
        $query = self::where('id_user', $idUser);

        if ($urutTanggalDulu) {
            $query->orderBy('tanggal', 'desc');
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public static function jumlahBelumDibaca(int $idUser): int
    {
        return self::where('id_user', $idUser)
            ->where('status', 'belum_dibaca')
            ->count();
    }

    public static function tandaiSemuaDibaca(int $idUser): int
    {
        return self::where('id_user', $idUser)
            ->where('status', 'belum_dibaca')
            ->update(['status' => 'sudah_dibaca']);
    }

    public static function kirimKeSemuaAdmin(Laporan $laporan, string $namaPelapor): void
    {
        $pesanAdmin = Str::limit(
            "{$namaPelapor} melaporkan kasus ({$laporan->gejala}) di {$laporan->lokasi} — memerlukan verifikasi Anda.",
            250
        );

        foreach (Pengguna::daftarAdmin() as $admin) {
            self::create([
                'id_user'    => $admin->id_user,
                'id_laporan' => $laporan->id,
                'pesan'      => $pesanAdmin,
                'status'     => 'belum_dibaca',
                'tanggal'    => now()->toDateString(),
            ]);
        }
    }

    public static function kirimHasilVerifikasi(
        Laporan $laporan,
        bool $diverifikasi,
        ?string $detail,
        CarbonInterface $waktu
    ): self {
        $labelResiko = $laporan->labelTingkatResiko();

        $pesan = $diverifikasi
            ? Str::limit("Laporan Anda di {$laporan->lokasi} terverifikasi ({$laporan->jenis_penyakit}, resiko {$labelResiko}). Tindak lanjut: {$detail}", 250)
            : Str::limit("Laporan Anda di {$laporan->lokasi} ditolak. Alasan: {$detail}", 250);

        return self::create([
            'id_user'    => $laporan->id_user,
            'id_laporan' => $laporan->id,
            'pesan'      => $pesan,
            'tanggal'    => $waktu->toDateString(),
        ]);
    }
}
