@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h1>Verifikasi Laporan</h1>
        <p>Tinjau dan verifikasi laporan atau kasus penyakit dari masyarakat.</p>
    </div>
</div>

@include('partials.alert')

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pelapor</th>
                    <th>Tanggal</th>
                    <th>Lokasi</th>
                    <th>Gejala & Deskripsi</th>
                    <th>Foto Pendukung</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $item)
                @php
                    $status = strtolower(trim((string) ($item->status ?? 'pending')));
                    $fotoSrc = null;

                    if (!empty($item->foto) && is_string($item->foto)) {
                        $rawFoto = trim($item->foto);

                        if (preg_match('/^https:\/\//i', $rawFoto)) {
                            $validUrl = filter_var($rawFoto, FILTER_VALIDATE_URL);
                            $scheme = $validUrl ? strtolower((string) parse_url($validUrl, PHP_URL_SCHEME)) : '';
                            if ($validUrl && $scheme === 'https') {
                                $fotoSrc = $validUrl;
                            }
                        } elseif (!preg_match('/^[a-z][a-z0-9+\-.]*:/i', $rawFoto) && !str_contains($rawFoto, '..')) {
                            $cleanPath = ltrim($rawFoto, '/');
                            $fotoSrc = asset('storage/' . $cleanPath);
                        }
                    }

                    // Sesuaikan urutan prioritas kolom dengan nama kolom di migration/model laporan
                    $catatan = $item->alasan_penolakan ?? $item->catatan ?? $item->alasan ?? null;
                @endphp
                <tr>
                    <td>{{ $item->user->nama ?? 'Masyarakat' }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}</td>
                    <td>{{ $item->lokasi }}</td>
                    <td>
                        <strong>Gejala:</strong> {{ $item->gejala }}<br>
                        <small class="text-muted">{{ $item->deskripsi }}</small>
                    </td>
                    <td>
                        @if($fotoSrc)
                            <a href="{{ $fotoSrc }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ $fotoSrc }}" alt="Foto Laporan" class="foto-thumb" loading="lazy">
                            </a>
                        @else
                            <span class="text-muted">Tidak ada foto</span>
                        @endif
                    </td>
                    <td>
                        @if($status === 'terverifikasi')
                            <span class="badge badge-success">Terverifikasi</span>
                        @elseif($status === 'ditolak')
                            <span class="badge badge-danger">Ditolak</span>
                        @else
                            <span class="badge badge-warn">Pending</span>
                        @endif
                    </td>
                    <td>
                        @if($status === 'pending')
                            <div class="action-group">
                                <form action="{{ route('admin.laporan.status', $item->id) }}" method="POST" data-submit-loading>
                                    @csrf
                                    @method('PUT')
                                    @submissionToken
                                    <input type="hidden" name="status" value="terverifikasi">
                                    <button type="submit" class="btn btn-sm btn-success">Terima</button>
                                </form>

                                <button type="button" class="btn btn-sm btn-danger"
                                        data-tolak-url="{{ route('admin.laporan.status', $item->id) }}">
                                    Tolak
                                </button>
                            </div>
                        @else
                            <small class="text-muted">Sudah diproses</small>
                            @if(!empty($catatan))
                                <p class="reason-note">
                                    <strong>{{ $status === 'ditolak' ? 'Alasan penolakan:' : 'Catatan penanganan:' }}</strong>
                                    {{ $catatan }}
                                </p>
                            @endif
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:20px;" class="text-muted">
                        Belum ada laporan masuk dari masyarakat.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($laporan instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="pagination-wrap">{{ $laporan->links() }}</div>
    @endif
</div>

{{-- Modal Alasan Penolakan --}}
<dialog id="modalTolak" class="modal">
    <h3 style="margin-bottom:8px;">Alasan Penolakan Laporan</h3>
    <p class="text-muted" style="margin-bottom:16px;">Masukkan alasan penolakan agar masyarakat dapat memperbaikinya.</p>

    <form method="POST" data-submit-loading>
        @csrf
        @method('PUT')
        @submissionToken
        <input type="hidden" name="status" value="ditolak">

        <textarea name="alasan" rows="3" maxlength="500" required
                  placeholder="Contoh: Foto buram atau lokasi tidak spesifik..."
                  style="width:100%; margin-bottom:16px;"></textarea>

        <div class="action-group" style="justify-content:flex-end;">
            <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
            <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
        </div>
    </form>
</dialog>

@endsection