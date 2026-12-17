<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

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

    /**
     * Simpan laporan baru beserta upload foto Cloudinary dan broadcast notifikasi ke admin.
     */
    public static function buatLaporanBaru(
        int $idUser,
        string $namaPelapor,
        array $data,
        ?UploadedFile $foto = null
    ): self {
        $fotoUrl = $foto ? self::uploadFotoCloudinary($foto) : null;

        $laporan = self::create([
            'id_user'   => $idUser,
            'tanggal'   => $data['tanggal'],
            'lokasi'    => $data['lokasi'],
            'gejala'    => $data['gejala'],
            'deskripsi' => $data['deskripsi'],
            'foto'      => $fotoUrl,
            'status'    => 'pending',
        ]);

        Notifikasi::kirimKeSemuaAdmin($laporan, $namaPelapor);

        return $laporan;
    }

    private static function uploadFotoCloudinary(UploadedFile $file): ?string
    {
        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $uploadPreset = env('CLOUDINARY_UPLOAD_PRESET');

        $response = Http::attach(
            'file',
            file_get_contents($file->getRealPath()),
            $file->getClientOriginalName()
        )->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
            'upload_preset' => $uploadPreset,
        ]);

        return $response->successful() ? $response->json('secure_url') : null;
    }

    /**
     * Hitung tren jumlah seluruh laporan per bulan untuk N bulan terakhir.
     */
    public static function trenBulanan(int $jumlahBulan = 6): Collection
    {
        $mulai = now()->subMonthsNoOverflow($jumlahBulan - 1)->startOfMonth();

        $perBulan = self::where('created_at', '>=', $mulai)
            ->get(['created_at'])
            ->filter(fn ($laporan) => $laporan->created_at !== null)
            ->groupBy(fn ($laporan) => $laporan->created_at->format('Y-m'));

        $tren = collect(range($jumlahBulan - 1, 0))->map(function (int $offset) use ($perBulan) {
            $bulan = now()->subMonthsNoOverflow($offset);
            $jumlah = $perBulan->get($bulan->format('Y-m'), collect())->count();

            return [
                'label' => $bulan->translatedFormat('M'),
                'jumlah' => $jumlah,
            ];
        });

        $maks = max((int) ($tren->max('jumlah') ?? 0), 1);

        return $tren->map(function (array $item) use ($maks) {
            // Tinggi minimal 3% agar bulan kosong tetap terlihat sejajar
            $item['tinggi'] = $item['jumlah'] > 0 ? max((int) round($item['jumlah'] / $maks * 100), 8) : 3;

            return $item;
        });
    }

    public static function statistikAdmin(): array
    {
        return [
            'total_pengguna' => Pengguna::count(),
            'total_laporan'  => self::count(),
            'pending'        => self::where('status', 'pending')->count(),
            'terverifikasi'  => self::where('status', 'terverifikasi')->count(),
        ];
    }

    public static function terbaruUntukAdmin(int $limit = 5): Collection
    {
        return self::with('user')
            ->latest()
            ->take($limit)
            ->get();
    }

    public static function statistikMasyarakat(int $idUser): array
    {
        $awalBulanIni   = now()->startOfMonth();
        $awalBulanLalu  = now()->subMonthNoOverflow()->startOfMonth();
        $akhirBulanLalu = now()->subMonthNoOverflow()->endOfMonth();

        $hitung = function (?string $status = null) use ($idUser, $awalBulanIni, $awalBulanLalu, $akhirBulanLalu) {
            $query = fn () => self::where('id_user', $idUser)
                ->when($status, fn ($q) => $q->where('status', $status));

            $bulanIni  = $query()->where('created_at', '>=', $awalBulanIni)->count();
            $bulanLalu = $query()->whereBetween('created_at', [$awalBulanLalu, $akhirBulanLalu])->count();
            $selisih   = $bulanIni - $bulanLalu;

            return [
                'total' => $query()->count(),
                'note'  => $selisih === 0
                    ? 'Sama seperti bulan lalu'
                    : ($selisih > 0 ? '+' : '') . $selisih . ' dari bulan lalu',
            ];
        };

        return [
            'total'         => $hitung(),
            'terverifikasi' => $hitung('terverifikasi'),
            'pending'       => $hitung('pending'),
            'notifikasi'    => Notifikasi::jumlahBelumDibaca($idUser),
        ];
    }

    public static function terbaruUntukMasyarakat(int $idUser, int $limit = 5): Collection
    {
        return self::where('id_user', $idUser)
            ->latest()
            ->take($limit)
            ->get();
    }

    public static function filterTerverifikasiMasyarakat(
        int $idUser,
        ?string $keyword = null,
        ?string $bulan = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = self::with('verifikator')
            ->where('id_user', $idUser)
            ->where('status', 'terverifikasi');

        $keyword = trim((string) $keyword);
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($q) use ($like) {
                $q->where('lokasi', 'like', $like)
                    ->orWhere('jenis_penyakit', 'like', $like)
                    ->orWhere('gejala', 'like', $like)
                    ->orWhere('tindak_lanjut', 'like', $like);
            });
        }

        if ($bulan !== null && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            [$tahun, $bln] = explode('-', $bulan);
            $query->whereYear('tanggal', (int) $tahun)->whereMonth('tanggal', (int) $bln);
        }

        return $query
            ->orderByDesc('verified_at')
            ->orderByDesc('tanggal')
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function hitungPerStatus(): array
    {
        $countsByStatus = self::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'semua'         => (int) $countsByStatus->sum(),
            'pending'       => (int) ($countsByStatus['pending'] ?? 0),
            'terverifikasi' => (int) ($countsByStatus['terverifikasi'] ?? 0),
            'ditolak'       => (int) ($countsByStatus['ditolak'] ?? 0),
        ];
    }

    public static function filterUntukAdmin(
        string $statusFilter = 'semua',
        string $keyword = '',
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = self::with(['user', 'verifikator']);

        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($q) use ($like) {
                $q->where('lokasi', 'like', $like)
                    ->orWhere('gejala', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like)
                    ->orWhere('jenis_penyakit', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', $like));
            });
        }

        return $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Memproses verifikasi/penolakan laporan secara atomik (transaksi + row lock).
     *
     * @return array{sudah_diproses: bool, diverifikasi: bool}
     */
    public static function prosesVerifikasi(int $id, int $adminId, array $validated): array
    {
        $diverifikasi = $validated['status'] === 'terverifikasi';
        $jenisPenyakit = null;
        $tingkatResiko = null;
        $tindakLanjut = null;
        $alasanPenolakan = null;

        if ($diverifikasi) {
            $jenisPenyakit = trim((string) $validated['jenis_penyakit']);
            if ($jenisPenyakit === 'Lainnya') {
                $jenisPenyakit = trim((string) ($validated['jenis_penyakit_lainnya'] ?? ''));
            }
            $tingkatResiko = $validated['tingkat_resiko'];
            $tindakLanjut = trim((string) $validated['tindak_lanjut']);
        } else {
            $alasanPenolakan = trim((string) $validated['alasan']);
        }

        $sudahDiproses = DB::transaction(function () use (
            $id,
            $adminId,
            $validated,
            $diverifikasi,
            $jenisPenyakit,
            $tingkatResiko,
            $tindakLanjut,
            $alasanPenolakan
        ) {
            $laporan = self::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($laporan->status !== 'pending') {
                return true;
            }

            $verifiedAt = now();

            $updateData = [
                'status'            => $validated['status'],
                'diverifikasi_oleh' => $adminId,
                'verified_at'       => $verifiedAt,
            ];

            if ($diverifikasi) {
                $updateData['jenis_penyakit']   = $jenisPenyakit;
                $updateData['tingkat_resiko']   = $tingkatResiko;
                $updateData['tindak_lanjut']    = $tindakLanjut;
                $updateData['alasan_penolakan'] = null;
            } else {
                $updateData['alasan_penolakan'] = $alasanPenolakan;
            }

            $laporan->update($updateData);

            $detail = $diverifikasi ? $tindakLanjut : $alasanPenolakan;

            RiwayatPenanganan::catatVerifikasi($laporan, $adminId, $diverifikasi, $detail, $verifiedAt);
            Notifikasi::kirimHasilVerifikasi($laporan, $diverifikasi, $detail, $verifiedAt);

            return false;
        });

        return [
            'sudah_diproses' => $sudahDiproses,
            'diverifikasi'   => $diverifikasi,
        ];
    }
}
