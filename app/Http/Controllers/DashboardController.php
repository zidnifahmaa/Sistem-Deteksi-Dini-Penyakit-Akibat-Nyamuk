<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function masyarakat()
    {
        /** @var User $user */
        $user = Auth::user();
        $idUser = (int) $user->id_user;

        return view('masyarakat.dashboard', [
            'pageTitle'      => 'Dashboard Masyarakat — Deteksi Dini Nyamuk',
            'role'           => 'masyarakat',
            'activePage'     => 'dashboard',
            'user'           => $user,
            'inisial'        => $user->inisialNama(),
            'stats'          => Laporan::statistikMasyarakat($idUser),
            'tren'           => Laporan::trenBulanan(),
            'laporanTerbaru' => Laporan::terbaruUntukMasyarakat($idUser),
        ]);
    }

    public function notifikasiMasyarakat()
    {
        $idUser = (int) Auth::id();

        return view('masyarakat.laporan.notifikasi', [
            'pageTitle'         => 'Notifikasi — Portal Masyarakat',
            'role'              => 'masyarakat',
            'activePage'        => 'notifikasi',
            'notifikasi'        => Notifikasi::untukUser($idUser, true),
            'jumlahBelumDibaca' => Notifikasi::jumlahBelumDibaca($idUser),
        ]);
    }

    public function tandaiSemuaDibaca()
    {
        Notifikasi::tandaiSemuaDibaca((int) Auth::id());

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }

    public function laporanTerverifikasi(Request $request)
    {
        $laporanTerverifikasi = Laporan::filterTerverifikasiMasyarakat(
            (int) Auth::id(),
            $request->query('q'),
            $request->query('bulan')
        );

        return view('masyarakat.laporan.terverifikasi', [
            'pageTitle'  => 'Laporan Terverifikasi — Masyarakat',
            'role'       => 'masyarakat',
            'activePage' => 'laporan-terverifikasi',
            'laporan'    => $laporanTerverifikasi,
        ]);
    }
}
