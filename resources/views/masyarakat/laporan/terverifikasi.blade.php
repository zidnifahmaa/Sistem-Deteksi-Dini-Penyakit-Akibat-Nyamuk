@extends('layouts.app')

@section('content')
<div class="page-head">
    <div class="page-head-icon">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 20px; height: 20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
    </div>
    <div>
        <h1>Laporan Terverifikasi</h1>
        <p>Daftar laporan Anda yang telah diverifikasi oleh tenaga medis.</p>
    </div>
</div>

@include('partials.alert')

<div class="card">
    <form method="GET" action="{{ url()->current() }}" class="toolbar">
        <div class="search-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari laporan berdasarkan lokasi atau penyakit...">
        </div>
        <input type="month" name="bulan" value="{{ request('bulan') }}" aria-label="Filter bulan">
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        @if (request()->filled('q') || request()->filled('bulan'))
            <a href="{{ url()->current() }}" class="btn btn-ghost btn-sm">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        @php
            $resikoBadgeMap = [
                'rendah' => 'badge-success',
                'sedang' => 'badge-warn',
                'tinggi' => 'badge-danger',
                'kritis' => 'badge-critical',
            ];
        @endphp
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Lokasi</th>
                    <th>Jenis Penyakit</th>
                    <th>Tingkat Resiko</th>
                    <th>Gejala</th>
                    <th>Status</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $item)
                @php
                    $rowId = $item->id_laporan ?? $item->id;
                    $resikoKey = strtolower(trim((string) ($item->tingkat_resiko ?? '')));
                    $resikoBadge = $resikoBadgeMap[$resikoKey] ?? 'badge-muted';
                @endphp
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') }}</td>
                    <td>{{ $item->lokasi }}</td>
                    <td>{{ $item->jenis_penyakit ?? \Illuminate\Support\Str::limit($item->deskripsi, 20) }}</td>
                    <td>
                        @if(!empty($item->tingkat_resiko))
                            <span class="badge {{ $resikoBadge }}">{{ $item->labelTingkatResiko() }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($item->gejala, 40) }}</td>
                    <td><span class="badge badge-success">Terverifikasi</span></td>
                    <td style="text-align: right;">
                        <button type="button" class="btn btn-ghost btn-sm" style="color: var(--primary); font-weight: 600;"
                                data-open-modal="detail-{{ $rowId }}">Detail</button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--muted); padding: 24px;">
                        @if (request()->filled('q') || request()->filled('bulan'))
                            Tidak ada laporan yang cocok dengan pencarian.
                        @else
                            Belum ada laporan yang diverifikasi.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($laporan instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="pagination-wrap">{{ $laporan->withQueryString()->links() }}</div>
    @endif
</div>

{{-- Modal detail, satu per laporan --}}
@foreach($laporan as $item)
@php
    $rowId = $item->id_laporan ?? $item->id;
    $fotoModalSrc = null;

    if (!empty($item->foto) && is_string($item->foto)) {
        $rawFoto = trim($item->foto);

        if (preg_match('/^https:\/\//i', $rawFoto)) {
            $validUrl = filter_var($rawFoto, FILTER_VALIDATE_URL);
            $scheme = $validUrl ? strtolower((string) parse_url($validUrl, PHP_URL_SCHEME)) : '';
            if ($validUrl && $scheme === 'https') {
                $fotoModalSrc = $validUrl;
            }
        } elseif (!preg_match('/^[a-z][a-z0-9+\-.]*:/i', $rawFoto) && !str_contains($rawFoto, '..')) {
            $fotoModalSrc = asset('storage/' . ltrim($rawFoto, '/'));
        }
    }
@endphp
<dialog id="detail-{{ $rowId }}" class="modal modal-wide">
    <h3 style="margin-bottom:12px;">Detail Laporan Terverifikasi</h3>
    <div class="modal-summary">
        <div class="modal-summary-row"><strong>Tanggal</strong><span>{{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}</span></div>
        <div class="modal-summary-row"><strong>Lokasi</strong><span>{{ $item->lokasi }}</span></div>
        <div class="modal-summary-row"><strong>Penyakit</strong><span>{{ $item->jenis_penyakit ?? '-' }}</span></div>
        <div class="modal-summary-row"><strong>Resiko</strong><span>{{ $item->labelTingkatResiko() }}</span></div>
        <div class="modal-summary-row"><strong>Gejala</strong><span>{{ $item->gejala }}</span></div>
        <div class="modal-summary-row"><strong>Deskripsi</strong><span>{{ $item->deskripsi }}</span></div>
        <div class="modal-summary-row"><strong>Tindak Lanjut</strong><span>{{ $item->tindak_lanjut ?? $item->catatan ?? '-' }}</span></div>
        <div class="modal-summary-row"><strong>Diverifikasi</strong><span>{{ $item->verifikator->nama ?? 'Admin' }}{{ $item->verified_at ? ' (' . $item->verified_at->format('d M Y, H:i') . ' WIB)' : '' }}</span></div>
    </div>

    @if ($fotoModalSrc)
        <img src="{{ $fotoModalSrc }}" alt="Foto laporan" loading="lazy" style="max-width:100%;border-radius:10px;margin:10px 0;">
    @endif

    <button type="button" class="btn btn-primary" data-close-modal>Tutup</button>
</dialog>
@endforeach
@endsection