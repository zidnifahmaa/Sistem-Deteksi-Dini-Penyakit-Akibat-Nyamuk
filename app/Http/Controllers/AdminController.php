<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'pageTitle'      => 'Dashboard Admin — Deteksi Dini Nyamuk',
            'role'           => 'admin',
            'activePage'     => 'dashboard',
            'stats'          => Laporan::statistikAdmin(),
            'tren'           => Laporan::trenBulanan(),
            'laporanTerbaru' => Laporan::terbaruUntukAdmin(),
        ]);
    }

    public function kelolaPengguna()
    {
        return view('admin.pengguna.index', [
            'pageTitle'     => 'Kelola Pengguna — Portal Admin',
            'role'          => 'admin',
            'activePage'    => 'kelola-pengguna',
            'data_pengguna' => Pengguna::all(),
        ]);
    }

    public function tambahPengguna()
    {
        return view('admin.pengguna.create', [
            'pageTitle'  => 'Tambah Pengguna Baru — Portal Admin',
            'role'       => 'admin',
            'activePage' => 'kelola-pengguna',
        ]);
    }

    public function simpanPengguna(Request $request)
    {
        $request->merge([
            'email' => Pengguna::normalisasiEmail((string) $request->input('email')),
            'no_hp' => Pengguna::normalisasiNoHp((string) $request->input('no_hp')),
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

        Pengguna::buatDariAdmin($validated);

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna baru berhasil ditambahkan!');
    }

    public function editPengguna(int $id)
    {
        $pengguna = Pengguna::where('id_user', $id)->firstOrFail();

        return view('admin.pengguna.edit', [
            'pageTitle'  => 'Edit Pengguna — Portal Admin',
            'role'       => 'admin',
            'activePage' => 'kelola-pengguna',
            'pengguna'   => $pengguna,
            'isSelf'     => $pengguna->isSelf((int) Auth::id()),
        ]);
    }

    public function updatePengguna(Request $request, int $id)
    {
        $pengguna = Pengguna::where('id_user', $id)->firstOrFail();
        $isSelf = $pengguna->isSelf((int) Auth::id());

        $request->merge([
            'email' => Pengguna::normalisasiEmail((string) $request->input('email')),
            'no_hp' => Pengguna::normalisasiNoHp((string) $request->input('no_hp')),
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

        $pengguna->perbaruiDariAdmin($validated, $isSelf);

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function hapusPengguna($id)
    {
        $pengguna = Pengguna::where('id_user', $id)->firstOrFail();
        $pengguna->delete();

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil dihapus!');
    }

    public function verifikasiLaporan(Request $request)
    {
        $statusFilter = strtolower(trim((string) $request->query('status', 'semua')));
        if (!in_array($statusFilter, ['semua', 'pending', 'terverifikasi', 'ditolak'], true)) {
            $statusFilter = 'semua';
        }

        $keyword = trim((string) $request->query('q', ''));

        return view('admin.laporan.verifikasi', [
            'pageTitle'    => 'Verifikasi Laporan — Portal Admin',
            'role'         => 'admin',
            'activePage'   => 'verifikasi-laporan',
            'laporan'      => Laporan::filterUntukAdmin($statusFilter, $keyword),
            'statusFilter' => $statusFilter,
            'keyword'      => $keyword,
            'counts'       => Laporan::hitungPerStatus(),
        ]);
    }

    public function prosesVerifikasi(Request $request, $id)
    {
        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function updateStatusLaporan(Request $request, $id)
    {
        $validated = $request->validate([
            'status'                 => 'required|in:terverifikasi,ditolak',
            'jenis_penyakit'         => 'required_if:status,terverifikasi|nullable|string|max:100',
            'jenis_penyakit_lainnya' => 'required_if:jenis_penyakit,Lainnya|nullable|string|max:100',
            'tingkat_resiko'         => 'required_if:status,terverifikasi|nullable|in:rendah,sedang,tinggi,kritis',
            'tindak_lanjut'          => 'required_if:status,terverifikasi|nullable|string|max:1000',
            'alasan'                 => 'required_if:status,ditolak|nullable|string|max:500',
        ], [
            'jenis_penyakit.required_if'         => 'Jenis penyakit wajib dipilih saat memverifikasi laporan.',
            'jenis_penyakit_lainnya.required_if' => 'Sebutkan nama jenis penyakit lainnya.',
            'tingkat_resiko.required_if'         => 'Tingkat resiko wajib dipilih.',
            'tingkat_resiko.in'                  => 'Tingkat resiko tidak valid.',
            'tindak_lanjut.required_if'          => 'Tindak lanjut penanganan wajib diisi.',
            'alasan.required_if'                 => 'Alasan penolakan wajib diisi.',
        ]);

        $hasil = Laporan::prosesVerifikasi((int) $id, (int) Auth::user()->id_user, $validated);

        if ($hasil['sudah_diproses']) {
            return back()->with('error', 'Laporan ini sudah diproses sebelumnya.');
        }

        return redirect()->back()->with('success', $hasil['diverifikasi']
            ? 'Laporan berhasil diverifikasi beserta hasil klasifikasi & tindak lanjut.'
            : 'Laporan berhasil ditolak.');
    }

    public function notifikasiAdmin()
    {
        $idAdmin = (int) Auth::user()->id_user;

        return view('admin.notifikasi', [
            'pageTitle'         => 'Notifikasi — Portal Admin',
            'role'              => 'admin',
            'activePage'        => 'notifikasi',
            'notifikasi'        => Notifikasi::untukUser($idAdmin),
            'jumlahBelumDibaca' => Notifikasi::jumlahBelumDibaca($idAdmin),
        ]);
    }

    public function tandaiSemuaDibaca()
    {
        Notifikasi::tandaiSemuaDibaca((int) Auth::user()->id_user);

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
