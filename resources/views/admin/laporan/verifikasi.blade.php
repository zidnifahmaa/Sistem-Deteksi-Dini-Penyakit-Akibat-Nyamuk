@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h1>Verifikasi Laporan</h1>
        <p>Tinjau dan verifikasi laporan atau kasus penyakit dari masyarakat.</p>
    </div>
</div>

{{-- Alert Pesan Sukses / Error --}}
@if(session('success'))
    <div style="background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div style="background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
        {{ $errors->first() }}
    </div>
@endif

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
                <tr>
                    <td>{{ $item->user->nama ?? 'Masyarakat' }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}</td>
                    <td>{{ $item->lokasi }}</td>
                    <td>
                        <strong>Gejala:</strong> {{ $item->gejala }}<br>
                        <small style="color: #64748b;">{{ $item->deskripsi }}</small>
                    </td>
                    <td>
                        @if($item->foto)
                            @php
                                $fotoSrc = str_starts_with($item->foto, 'http')
                                    ? $item->foto
                                    : asset('storage/' . $item->foto);
                            @endphp
                            <a href="{{ $fotoSrc }}" target="_blank">
                                <img src="{{ $fotoSrc }}" alt="Foto Laporan" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px;">
                            </a>
                        @else
                            <span style="color: #94a3b8; font-size: 0.85rem;">Tidak ada foto</span>
                        @endif
                    </td>
                    <td>
                        @if($item->status == 'terverifikasi')
                            <span class="badge" style="background: #dcfce7; color: #166534; padding: 4px 8px; border-radius: 4px; font-weight: 600;">Terverifikasi</span>
                        @elseif($item->status == 'ditolak')
                            <span class="badge" style="background: #fee2e2; color: #991b1b; padding: 4px 8px; border-radius: 4px; font-weight: 600;">Ditolak</span>
                        @else
                            <span class="badge" style="background: #fef9c3; color: #854d0e; padding: 4px 8px; border-radius: 4px; font-weight: 600;">Pending</span>
                        @endif
                    </td>
                    <td>
                        <div style="display: flex; gap: 6px;">
                            <!-- Tombol Terima -->
                            <form action="{{ route('admin.laporan.status', $item->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="terverifikasi">
                                <button type="submit" class="btn btn-sm" style="background: #16a34a; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Terima</button>
                            </form>

                            <!-- Tombol Tolak (Membuka Modal Alasan) -->
                            <button type="button"
                                onclick="bukaModalTolak('{{ route('admin.laporan.status', $item->id) }}')"
                                class="btn btn-sm"
                                style="background: #dc2626; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">
                                Tolak
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #64748b; padding: 20px;">
                        Belum ada laporan masuk dari masyarakat.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Alasan Penolakan -->
<div id="modalTolak" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 24px; border-radius: 12px; width: 100%; max-width: 420px; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
        <h3 style="margin-top: 0; margin-bottom: 8px;">Alasan Penolakan Laporan</h3>
        <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 16px;">Masukkan alasan mengapa laporan ini ditolak agar masyarakat dapat memperbaikinya.</p>

        <form id="formTolak" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="ditolak">

            <textarea name="alasan" rows="3" required placeholder="Contoh: Foto buram atau lokasi tidak spesifik..."
                style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 16px; font-family: inherit;"></textarea>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="tutupModalTolak()"
                    style="background: #e2e8f0; color: #334155; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer;">
                    Batal
                </button>
                <button type="submit"
                    style="background: #dc2626; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer;">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModalTolak(actionUrl) {
        document.getElementById('formTolak').action = actionUrl;
        document.getElementById('modalTolak').style.display = 'flex';
    }

    function tutupModalTolak() {
        document.getElementById('modalTolak').style.display = 'none';
    }
</script>

@endsection