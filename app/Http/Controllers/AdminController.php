<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Hash;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\RiwayatPenanganan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
{
    $stats = [
        'total_pengguna' => Pengguna::count(),
        'total_laporan'  => Laporan::count(),
        'pending'        => Laporan::where('status', 'pending')->count(),
        'terverifikasi'  => Laporan::where('status', 'terverifikasi')->count(),
    ];

    $laporanTerbaru = Laporan::with('user')
        ->latest()
        ->take(5)
        ->get();

    $tren = Laporan::trenBulanan();

    return view('admin.dashboard', [
        'pageTitle'      => 'Dashboard Admin — Deteksi Dini Nyamuk',
        'role'           => 'admin',
        'activePage'     => 'dashboard',
        'stats'          => $stats,
        'tren'           => $tren,
        'laporanTerbaru' => $laporanTerbaru,
    ]);
}
    public function kelolaPengguna()
    {
        $data_pengguna = Pengguna::all();

        return view('admin.pengguna.index', [
            'pageTitle' => 'Kelola Pengguna — Portal Admin',
            'role' => 'admin',
            'activePage' => 'kelola-pengguna', 
            'data_pengguna' => $data_pengguna
        ]);
    }



    public function prosesVerifikasi(Request $request, $id)
    {
        // Logika verifikasi laporan...
        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function notifikasiAdmin()
    {
        $idAdmin = Auth::user()->id_user;

    $notifikasi = Notifikasi::where('id_user', $idAdmin)
                            ->orderBy('created_at', 'desc')
                            ->get();

    $jumlahBelumDibaca = Notifikasi::where('id_user', $idAdmin)
                                   ->where('status', 'belum_dibaca')
                                   ->count();

    // Sesuaikan nama view ('admin.notifikasi' atau 'admin.notifikasi.index') dengan file Blade milikmu
    return view('admin.notifikasi', [
        'pageTitle'         => 'Notifikasi — Portal Admin',
        'role'              => 'admin',
        'activePage'        => 'notifikasi',
        'notifikasi'        => $notifikasi,
        'jumlahBelumDibaca' => $jumlahBelumDibaca,
    ]);
    }

    // 1. Menampilkan halaman form edit berdasarkan id_user
    // 1. Menampilkan halaman form edit berdasarkan id_user
    public function editPengguna(int $id)
    {
        $pengguna = Pengguna::where('id_user', $id)->firstOrFail();

        return view('admin.pengguna.edit', [
            'pageTitle'  => 'Edit Pengguna — Portal Admin',
            'role'       => 'admin',
            'activePage' => 'kelola-pengguna',
            'pengguna'   => $pengguna,
            'isSelf'     => (int) Auth::id() === (int) $pengguna->id_user,
        ]);
    }

    // 2. Menyimpan perubahan data ke database
    public function updatePengguna(Request $request, int $id)
    {
        $pengguna = Pengguna::where('id_user', $id)->firstOrFail();
        $isSelf = (int) Auth::id() === (int) $pengguna->id_user;

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'no_hp' => $this->normalisasiNoHp((string) $request->input('no_hp')),
        ]);

        $validated = $request->validate([
            'nama'     => 'required|string|max:100',
            'email'    => ['required', 'email', Rule::unique('pengguna', 'email')->ignore($pengguna->id_user, 'id_user')],
            'no_hp'    => ['required', 'string', 'digits_between:10,15', Rule::unique('pengguna', 'no_hp')->ignore($pengguna->id_user, 'id_user')],
            'alamat'   => 'nullable|string',
            'role'     => 'required|in:user,admin',
            'password' => 'nullable|string|min:8',
        ], [
            'email.unique'         => 'Email ini sudah digunakan oleh akun lain.',
            'no_hp.unique'         => 'Nomor HP ini sudah terdaftar pada akun lain.',
            'no_hp.digits_between' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka.',
        ]);

        if ($isSelf && $validated['role'] !== $pengguna->role) {
            return back()
                ->withInput($request->except(['password', '_token', '_submission_token']))
                ->withErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri menjadi masyarakat.'])
                ->with('error', 'Role akun Anda sendiri tidak dapat diubah.');
        }

        $dataUpdate = [
            'nama'   => trim($validated['nama']),
            'email'  => $validated['email'],
            'no_hp'  => $validated['no_hp'],
            'role'   => $isSelf ? $pengguna->role : $validated['role'],
        ];

        if ($request->filled('alamat')) {
            $dataUpdate['alamat'] = trim($validated['alamat']);
        }

        if (!empty($validated['password'])) {
            $dataUpdate['password'] = Hash::make($validated['password']);
        }

        $pengguna->update($dataUpdate);

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    // 3. Menghapus data pengguna
    public function hapusPengguna($id)
    {
        $pengguna = Pengguna::where('id_user', $id)->firstOrFail();
        $pengguna->delete();

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil dihapus!');
    }
    // 1. Menampilkan halaman form tambah pengguna
    public function tambahPengguna()
    {
        return view('admin.pengguna.create', [
            'pageTitle' => 'Tambah Pengguna Baru — Portal Admin',
            'role' => 'admin',
            'activePage' => 'kelola-pengguna',
        ]);
    }

    // 2. Menyimpan data pengguna baru ke database Aiven
    public function simpanPengguna(Request $request)
    {
        // Samakan format email dan nomor HP sebelum divalidasi
    $request->merge([
        'email' => mb_strtolower(trim((string) $request->input('email'))),
        'no_hp' => $this->normalisasiNoHp((string) $request->input('no_hp')),
    ]);

    $validated = $request->validate([
        'nama'     => 'required|string|max:100',
        'email'    => 'required|email|unique:pengguna,email',
        'password' => 'required|string|min:8',
        'no_hp'    => 'required|string|digits_between:10,15|unique:pengguna,no_hp',
        'alamat'   => 'required|string',
        'role'     => 'required|in:user,admin',
    ], [
        'email.unique'         => 'Email ini sudah digunakan oleh akun lain.',
        'no_hp.unique'         => 'Nomor HP ini sudah terdaftar pada akun lain.',
        'no_hp.digits_between' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka.',
    ]);

    Pengguna::create([
        'nama'     => trim($validated['nama']),
        'email'    => $validated['email'],
        'password' => Hash::make($validated['password']),
        'no_hp'    => $validated['no_hp'],
        'alamat'   => trim($validated['alamat']),
        'role'     => $validated['role'],
    ]);

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna baru berhasil ditambahkan!');
    }

    // 1. Menampilkan daftar laporan masuk di halaman verifikasi
    public function verifikasiLaporan(Request $request)
    {
        $statusFilter = strtolower(trim((string) $request->query('status', 'semua')));
        if (!in_array($statusFilter, ['semua', 'pending', 'terverifikasi', 'ditolak'], true)) {
            $statusFilter = 'semua';
        }

        $keyword = trim((string) $request->query('q', ''));

        $countsByStatus = Laporan::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'semua' => (int) $countsByStatus->sum(),
            'pending' => (int) ($countsByStatus['pending'] ?? 0),
            'terverifikasi' => (int) ($countsByStatus['terverifikasi'] ?? 0),
            'ditolak' => (int) ($countsByStatus['ditolak'] ?? 0),
        ];

        $query = Laporan::with(['user', 'verifikator']);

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

        $laporan = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.laporan.verifikasi', [
            'pageTitle' => 'Verifikasi Laporan — Portal Admin',
            'role' => 'admin',
            'activePage' => 'verifikasi-laporan',
            'laporan' => $laporan,
            'statusFilter' => $statusFilter,
            'keyword' => $keyword,
            'counts' => $counts,
        ]);
    }


    // 2. Memproses perubahan status (Verifikasi / Tolak)
    public function updateStatusLaporan(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:terverifikasi,ditolak',
            'jenis_penyakit' => 'required_if:status,terverifikasi|nullable|string|max:100',
            'jenis_penyakit_lainnya' => 'required_if:jenis_penyakit,Lainnya|nullable|string|max:100',
            'tingkat_resiko' => 'required_if:status,terverifikasi|nullable|in:rendah,sedang,tinggi,kritis',
            'tindak_lanjut' => 'required_if:status,terverifikasi|nullable|string|max:1000',
            'alasan' => 'required_if:status,ditolak|nullable|string|max:500',
        ], [
            'jenis_penyakit.required_if' => 'Jenis penyakit wajib dipilih saat memverifikasi laporan.',
            'jenis_penyakit_lainnya.required_if' => 'Sebutkan nama jenis penyakit lainnya.',
            'tingkat_resiko.required_if' => 'Tingkat resiko wajib dipilih.',
            'tingkat_resiko.in' => 'Tingkat resiko tidak valid.',
            'tindak_lanjut.required_if' => 'Tindak lanjut penanganan wajib diisi.',
            'alasan.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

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
            $validated,
            $diverifikasi,
            $jenisPenyakit,
            $tingkatResiko,
            $tindakLanjut,
            $alasanPenolakan
        ) {
            $laporan = Laporan::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($laporan->status !== 'pending') {
                return true;
            }

            $adminId = Auth::user()->id_user;
            $verifiedAt = now();

            $updateData = [
                'status' => $validated['status'],
                'diverifikasi_oleh' => $adminId,
                'verified_at' => $verifiedAt,
            ];

            if ($diverifikasi) {
                $updateData['jenis_penyakit'] = $jenisPenyakit;
                $updateData['tingkat_resiko'] = $tingkatResiko;
                $updateData['tindak_lanjut'] = $tindakLanjut;
                $updateData['alasan_penolakan'] = null;
            } else {
                $updateData['alasan_penolakan'] = $alasanPenolakan;
            }

            $laporan->update($updateData);

            $labelResiko = $tingkatResiko ? ucfirst($tingkatResiko) : '-';

            RiwayatPenanganan::create([
                'id_laporan' => $laporan->id,
                'id_admin' => $adminId,
                'tindakan' => $diverifikasi
                    ? "Laporan diverifikasi ({$jenisPenyakit} - Resiko {$labelResiko})"
                    : 'Laporan ditolak',
                'keterangan' => $diverifikasi ? $tindakLanjut : $alasanPenolakan,
                'tanggal' => $verifiedAt->toDateString(),
            ]);

            $pesanNotif = $diverifikasi
                ? Str::limit("Laporan Anda di {$laporan->lokasi} terverifikasi ({$jenisPenyakit}, resiko {$labelResiko}). Tindak lanjut: {$tindakLanjut}", 250)
                : Str::limit("Laporan Anda di {$laporan->lokasi} ditolak. Alasan: {$alasanPenolakan}", 250);

            Notifikasi::create([
                'id_user' => $laporan->id_user,
                'id_laporan' => $laporan->id,
                'pesan' => $pesanNotif,
                'tanggal' => $verifiedAt->toDateString(),
            ]);

            return false;
        });

        if ($sudahDiproses) {
            return back()->with('error', 'Laporan ini sudah diproses sebelumnya.');
        }

        return redirect()->back()->with('success', $diverifikasi
            ? 'Laporan berhasil diverifikasi beserta hasil klasifikasi & tindak lanjut.'
            : 'Laporan berhasil ditolak.');
    }
    public function tandaiSemuaDibaca()
    {
        $idAdmin = Auth::user()->id_user;

        Notifikasi::where('id_user', $idAdmin)
                ->where('status', 'belum_dibaca')
                ->update(['status' => 'sudah_dibaca']);

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
}

    private function normalisasiNoHp(string $noHp): string
    {
        $angka = preg_replace('/[^0-9]/', '', $noHp);

        if (str_starts_with($angka, '62')) {
            return '0' . substr($angka, 2);
        }

        return $angka;
    }
}