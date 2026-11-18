@extends('layouts.app')

@section('content')
<div class="page-head">
    <div class="page-head-icon">
        <!-- Ikon opsional untuk header -->
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 20px; height: 20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
    </div>
    <div>
        <h1>Laporan Terverifikasi</h1>
        <p>Daftar laporan Anda yang telah diverifikasi oleh tenaga medis.</p>
    </div>
</div>

<div class="card">
    <!-- Toolbar Search & Filter yang Rapi -->
    <div class="toolbar">
        <div class="search-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
            <input type="text" placeholder="Cari laporan berdasarkan lokasi atau penyakit...">
        </div>
        <button type="button" class="btn btn-outline btn-sm">Filter</button>
    </div>

    <!-- Tabel Data -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Lokasi</th>
                    <th>Jenis Penyakit</th>
                    <th>Gejala</th>
                    <th>Status</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') }}</td>
                    <td>{{ $item->lokasi }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($item->deskripsi, 20) }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($item->gejala, 40) }}</td>
                    <td>
                        <span class="badge badge-success">
                            Terverifikasi
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <a href="#" style="color: var(--primary); font-weight: 600;">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--muted); padding: 24px;">
                        Belum ada laporan yang diverifikasi.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection