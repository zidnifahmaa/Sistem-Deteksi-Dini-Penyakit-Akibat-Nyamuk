<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\RiwayatPenanganan;
use App\Models\Pengguna;
use Carbon\Carbon;

class LaporanController extends Controller
{
    public function create()
    {
        return view('masyarakat.laporan.create', [
            'pageTitle' => 'Buat Laporan Baru — Deteksi Dini Nyamuk',
            'role' => 'masyarakat',
            'activePage' => 'buat-laporan'
        ]);
    }

    public function store(Request $request)
    {
        // 1. Validasi sesuai kolom tabel
        $request->validate([
            'tanggal'   => 'required|date',
            'lokasi'    => 'required|string|max:255',
            'gejala'    => 'required|string',
            'deskripsi' => 'required|string',
            'foto'      => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // 2. Upload Foto
        $fotoUrl = null;
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $cloudName = env('CLOUDINARY_CLOUD_NAME');
            $uploadPreset = env('CLOUDINARY_UPLOAD_PRESET');

            $response = Http::attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            )->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                'upload_preset' => $uploadPreset,
            ]);

            if ($response->successful()) {
                $fotoUrl = $response->json('secure_url'); // Menghasilkan URL https://...
            }
        }

        // 3. Simpan ke database Aiven
        $laporan = Laporan::create([
            'id_user'   => Auth::id(),
            'tanggal'   => $request->tanggal,
            'lokasi'    => $request->lokasi,
            'gejala'    => $request->gejala,
            'deskripsi' => $request->deskripsi,
            'foto'      => $fotoUrl,
            'status'    => 'pending',
        ]);

        // 4. Kirim notifikasi ke semua akun Admin
        $pelapor = Auth::user()->nama ?? 'Masyarakat';
        $pesanAdmin = Str::limit("{$pelapor} melaporkan kasus ({$laporan->gejala}) di {$laporan->lokasi} — memerlukan verifikasi Anda.", 250);

        $daftarAdmin = Pengguna::whereRaw('LOWER(TRIM(role)) = ?', ['admin'])->get();
        foreach ($daftarAdmin as $admin) {
            Notifikasi::create([
                'id_user'    => $admin->id_user,
                'id_laporan' => $laporan->id,
                'pesan'      => $pesanAdmin,
                'status'     => 'belum_dibaca',
                'tanggal'    => now()->toDateString(),
            ]);
        }

        return redirect()->route('masyarakat.dashboard')->with('success', 'Laporan berhasil dikirim!');
    }

    public function terverifikasi()
    {
        return view('masyarakat.laporan.terverifikasi', [
            'pageTitle' => 'Laporan Terverifikasi — Masyarakat',
            'role' => 'masyarakat',
            'activePage' => 'laporan-terverifikasi'
        ]);
    }

    // --- TAMBAHAN UNTUK TIKET KF-4.2, KF-4.3, KF-5.3 ---
    public function updateStatus(Request $request, $id)
    {
        // Validasi input dari tombol HTML (terima / tolak)
        $request->validate([
            'status' => 'required|in:terverifikasi,ditolak',
        ]);

        $laporan = Laporan::findOrFail($id);

        // 1. Update Status Laporan (KF-4.2 / KF-4.3)
        $laporan->status = $request->status;
        $laporan->save();

        // 2. Simpan Riwayat Penanganan (KF-4.2)
        RiwayatPenanganan::create([
            'id_user' => Auth::id(), // Admin yang sedang login
            'id_laporan' => $laporan->id,
            'status' => $request->status,
            'catatan' => $request->status == 'terverifikasi' ? 'Laporan valid dan telah diverifikasi.' : 'Laporan ditolak oleh admin.',
        ]);

        // 3. Buat Notifikasi Otomatis untuk Pelapor (KF-5.3)
        $pesanNotif = $request->status == 'terverifikasi'
            ? "Laporan Anda di lokasi {$laporan->lokasi} telah DITERIMA dan DIVERIFIKASI."
            : "Mohon maaf, laporan Anda di lokasi {$laporan->lokasi} DITOLAK.";

        Notifikasi::create([
            'id_user' => $laporan->id_user, // Target notifikasi: Masyarakat pelapor
            'id_laporan' => $laporan->id,
            'pesan' => $pesanNotif,
            'status' => 'belum_dibaca',
            'tanggal' => Carbon::now()->toDateString()
        ]);

        return redirect()->back()->with('success', 'Status laporan berhasil diubah dan notifikasi telah dikirim ke pelapor.');
    }
}
