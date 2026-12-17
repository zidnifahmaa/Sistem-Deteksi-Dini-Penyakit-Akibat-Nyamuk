<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LaporanController extends Controller
{
    public function create()
    {
        return view('masyarakat.laporan.create', [
            'pageTitle'  => 'Buat Laporan Baru — Deteksi Dini Nyamuk',
            'role'       => 'masyarakat',
            'activePage' => 'buat-laporan',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal'   => 'required|date',
            'lokasi'    => 'required|string|max:255',
            'gejala'    => 'required|string',
            'deskripsi' => 'required|string',
            'foto'      => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        Laporan::buatLaporanBaru(
            (int) Auth::id(),
            Auth::user()->nama ?? 'Masyarakat',
            $validated,
            $request->file('foto')
        );

        return redirect()->route('masyarakat.dashboard')->with('success', 'Laporan berhasil dikirim!');
    }

    public function terverifikasi()
    {
        return view('masyarakat.laporan.terverifikasi', [
            'pageTitle'  => 'Laporan Terverifikasi — Masyarakat',
            'role'       => 'masyarakat',
            'activePage' => 'laporan-terverifikasi',
        ]);
    }
}
