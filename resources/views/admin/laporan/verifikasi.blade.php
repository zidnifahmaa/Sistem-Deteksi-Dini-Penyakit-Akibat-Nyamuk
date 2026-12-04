@extends('layouts.app')

@section('content')
@php
    $activeStatus = $statusFilter ?? 'semua';
    $searchQuery = $keyword ?? '';
    $tabCounts = $counts ?? [
        'semua' => count($laporan),
        'pending' => 0,
        'terverifikasi' => 0,
        'ditolak' => 0,
    ];
    $resikoBadgeMap = [
        'rendah' => 'badge-success',
        'sedang' => 'badge-warn',
        'tinggi' => 'badge-danger',
        'kritis' => 'badge-critical',
    ];
@endphp

<div class="page-head">
    <div>
        <h1>Verifikasi Laporan</h1>
        <p>Tinjau laporan, tentukan jenis penyakit, tingkat resiko, dan tindak lanjut penanganan.</p>
    </div>
</div>

@include('partials.alert')

<div class="tabs">
    <a href="{{ route('admin.laporan.verifikasi', array_filter(['status' => 'semua', 'q' => $searchQuery])) }}"
       class="tab {{ $activeStatus === 'semua' ? 'active' : '' }}">
        Semua ({{ $tabCounts['semua'] ?? 0 }})
    </a>
    <a href="{{ route('admin.laporan.verifikasi', array_filter(['status' => 'pending', 'q' => $searchQuery])) }}"
       class="tab {{ $activeStatus === 'pending' ? 'active' : '' }}">
        Menunggu Verifikasi ({{ $tabCounts['pending'] ?? 0 }})
    </a>
    <a href="{{ route('admin.laporan.verifikasi', array_filter(['status' => 'terverifikasi', 'q' => $searchQuery])) }}"
       class="tab {{ $activeStatus === 'terverifikasi' ? 'active' : '' }}">
        Terverifikasi ({{ $tabCounts['terverifikasi'] ?? 0 }})
    </a>
    <a href="{{ route('admin.laporan.verifikasi', array_filter(['status' => 'ditolak', 'q' => $searchQuery])) }}"
       class="tab {{ $activeStatus === 'ditolak' ? 'active' : '' }}">
        Ditolak ({{ $tabCounts['ditolak'] ?? 0 }})
    </a>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.laporan.verifikasi') }}" class="toolbar">
        @if ($activeStatus !== 'semua')
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        @endif
        <div class="search-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
            <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari pelapor, lokasi, gejala, atau jenis penyakit...">
        </div>
        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        @if ($searchQuery !== '')
            <a href="{{ route('admin.laporan.verifikasi', $activeStatus !== 'semua' ? ['status' => $activeStatus] : []) }}" class="btn btn-ghost btn-sm">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pelapor &amp; Tanggal</th>
                    <th>Lokasi</th>
                    <th>Gejala &amp; Deskripsi</th>
                    <th>Foto</th>
                    <th>Hasil Verifikasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $item)
                @php
                    $status = strtolower(trim((string) ($item->status ?? 'pending')));
                    $resikoKey = strtolower(trim((string) ($item->tingkat_resiko ?? '')));
                    $resikoBadge = $resikoBadgeMap[$resikoKey] ?? 'badge-muted';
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

                    $catatan = $item->alasan_penolakan ?? $item->tindak_lanjut ?? $item->catatan ?? $item->alasan ?? null;
                    $tanggalFormatted = \Carbon\Carbon::parse($item->tanggal)->format('d M Y');
                @endphp
                <tr>
                    <td>
                        <strong>{{ $item->user->nama ?? 'Masyarakat' }}</strong><br>
                        <small class="text-muted nowrap">{{ $tanggalFormatted }}</small>
                    </td>
                    <td>{{ $item->lokasi }}</td>
                    <td>
                        <strong>Gejala:</strong> {{ $item->gejala }}<br>
                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($item->deskripsi, 90) }}</small>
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
                            <div><strong>{{ $item->jenis_penyakit ?? '-' }}</strong></div>
                            @if(!empty($item->tingkat_resiko))
                                <span class="badge {{ $resikoBadge }}" style="margin: 4px 0;">
                                    Resiko {{ $item->labelTingkatResiko() }}
                                </span>
                            @endif
                            @if(!empty($item->tindak_lanjut))
                                <p class="reason-note">{{ \Illuminate\Support\Str::limit($item->tindak_lanjut, 80) }}</p>
                            @endif
                        @elseif($status === 'ditolak' && !empty($catatan))
                            <p class="reason-note">
                                <strong>Alasan:</strong> {{ \Illuminate\Support\Str::limit($catatan, 80) }}
                            </p>
                        @else
                            <span class="text-muted">Belum diverifikasi</span>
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

                        @if($status !== 'pending' && ($item->verifikator || $item->verified_at))
                            <div style="margin-top: 6px;">
                                @if($item->verifikator)
                                    <small class="text-muted" style="display:block;">Oleh: {{ $item->verifikator->nama }}</small>
                                @endif
                                @if($item->verified_at)
                                    <small class="text-muted nowrap" style="display:block;">{{ $item->verified_at->format('d M Y, H:i') }}</small>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($status === 'pending')
                            <div class="action-group">
                                <button type="button"
                                        class="btn btn-sm btn-success"
                                        data-verifikasi-url="{{ route('admin.laporan.status', $item->id) }}"
                                        data-pelapor="{{ $item->user->nama ?? 'Masyarakat' }}"
                                        data-tanggal="{{ $tanggalFormatted }}"
                                        data-lokasi="{{ $item->lokasi }}"
                                        data-gejala="{{ $item->gejala }}"
                                        data-deskripsi="{{ $item->deskripsi }}">
                                    Verifikasi
                                </button>

                                <button type="button"
                                        class="btn btn-sm btn-danger"
                                        data-tolak-url="{{ route('admin.laporan.status', $item->id) }}">
                                    Tolak
                                </button>
                            </div>
                        @else
                            <button type="button"
                                    class="btn btn-ghost btn-sm"
                                    data-open-modal="detail-verifikasi-{{ $item->id }}">
                                Detail
                            </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:24px;" class="text-muted">
                        @if($searchQuery !== '' || $activeStatus !== 'semua')
                            Tidak ada laporan yang cocok dengan filter saat ini.
                        @else
                            Belum ada laporan masuk dari masyarakat.
                        @endif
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

{{-- Modal Verifikasi Laporan --}}
<dialog id="modalVerifikasi" class="modal modal-wide">
    <h3 style="margin-bottom:6px;">Verifikasi &amp; Tindak Lanjut Laporan</h3>
    <p class="text-muted" style="margin-bottom:14px; font-size: 13px;">Tentukan klasifikasi penyakit, tingkat resiko, dan langkah tindak lanjut.</p>

    <div class="modal-summary">
        <div class="modal-summary-row"><strong>Pelapor</strong><span data-summary-pelapor>-</span></div>
        <div class="modal-summary-row"><strong>Tanggal</strong><span data-summary-tanggal>-</span></div>
        <div class="modal-summary-row"><strong>Lokasi</strong><span data-summary-lokasi>-</span></div>
        <div class="modal-summary-row"><strong>Gejala</strong><span data-summary-gejala>-</span></div>
        <div class="modal-summary-row"><strong>Deskripsi</strong><span data-summary-deskripsi>-</span></div>
    </div>

    <form method="POST" data-submit-loading>
        @csrf
        @method('PUT')
        @submissionToken
        <input type="hidden" name="status" value="terverifikasi">

        <div class="field">
            <label for="verifikasi_jenis_penyakit">Jenis Penyakit *</label>
            <select id="verifikasi_jenis_penyakit" name="jenis_penyakit" required>
                <option value="">-- Pilih Jenis Penyakit --</option>
                @foreach(\App\Models\Laporan::JENIS_PENYAKIT_OPTIONS as $opt)
                    <option value="{{ $opt }}">{{ $opt }}</option>
                @endforeach
            </select>
        </div>

        <div class="field" data-penyakit-lainnya-wrap style="display:none;">
            <label for="verifikasi_jenis_penyakit_lainnya">Sebutkan Jenis Penyakit *</label>
            <input id="verifikasi_jenis_penyakit_lainnya"
                   type="text"
                   name="jenis_penyakit_lainnya"
                   maxlength="100"
                   placeholder="Masukkan nama penyakit...">
        </div>

        <div class="field">
            <label for="verifikasi_tingkat_resiko">Tingkat Resiko *</label>
            <select id="verifikasi_tingkat_resiko" name="tingkat_resiko" required>
                <option value="">-- Pilih Tingkat Resiko --</option>
                @foreach(\App\Models\Laporan::TINGKAT_RESIKO_OPTIONS as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="verifikasi_tindak_lanjut">Tindak Lanjut Penanganan *</label>
            <textarea id="verifikasi_tindak_lanjut"
                      name="tindak_lanjut"
                      rows="3"
                      maxlength="1000"
                      required
                      placeholder="Contoh: Jadwalkan fogging fokus, PSN 3M Plus, dan koordinasi puskesmas setempat..."></textarea>
        </div>

        <div class="action-group" style="justify-content:flex-end; margin-top: 8px;">
            <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
            <button type="submit" class="btn btn-success">Simpan Verifikasi</button>
        </div>
    </form>
</dialog>

{{-- Modal Alasan Penolakan --}}
<dialog id="modalTolak" class="modal">
    <h3 style="margin-bottom:8px;">Alasan Penolakan Laporan</h3>
    <p class="text-muted" style="margin-bottom:16px; font-size: 13px;">Masukkan alasan penolakan agar masyarakat dapat memperbaikinya.</p>

    <form method="POST" data-submit-loading>
        @csrf
        @method('PUT')
        @submissionToken
        <input type="hidden" name="status" value="ditolak">

        <div class="field">
            <label for="tolak_alasan">Alasan Penolakan *</label>
            <textarea id="tolak_alasan" name="alasan" rows="3" maxlength="500" required
                      placeholder="Contoh: Foto buram atau lokasi tidak spesifik..."></textarea>
        </div>

        <div class="action-group" style="justify-content:flex-end;">
            <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
            <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
        </div>
    </form>
</dialog>

{{-- Modal Detail Laporan yang Sudah Diproses --}}
@foreach($laporan as $item)
    @php
        $status = strtolower(trim((string) ($item->status ?? 'pending')));
    @endphp
    @if($status !== 'pending')
        @php
            $resikoKey = strtolower(trim((string) ($item->tingkat_resiko ?? '')));
            $resikoBadge = $resikoBadgeMap[$resikoKey] ?? 'badge-muted';
            $fotoModalSrc = null;

            if (!empty($item->foto) && is_string($item->foto)) {
                $rawFoto = trim($item->foto);
                if (preg_match('/^https:\/\//i', $rawFoto)) {
                    $validUrl = filter_var($rawFoto, FILTER_VALIDATE_URL);
                    if ($validUrl && strtolower((string) parse_url($validUrl, PHP_URL_SCHEME)) === 'https') {
                        $fotoModalSrc = $validUrl;
                    }
                } elseif (!preg_match('/^[a-z][a-z0-9+\-.]*:/i', $rawFoto) && !str_contains($rawFoto, '..')) {
                    $fotoModalSrc = asset('storage/' . ltrim($rawFoto, '/'));
                }
            }
        @endphp
        <dialog id="detail-verifikasi-{{ $item->id }}" class="modal modal-wide">
            <h3 style="margin-bottom:12px;">Detail Hasil Verifikasi</h3>
            <div class="modal-summary">
                <div class="modal-summary-row"><strong>Pelapor</strong><span>{{ $item->user->nama ?? 'Masyarakat' }}</span></div>
                <div class="modal-summary-row"><strong>Tanggal</strong><span>{{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}</span></div>
                <div class="modal-summary-row"><strong>Lokasi</strong><span>{{ $item->lokasi }}</span></div>
                <div class="modal-summary-row"><strong>Gejala</strong><span>{{ $item->gejala }}</span></div>
                <div class="modal-summary-row"><strong>Deskripsi</strong><span>{{ $item->deskripsi }}</span></div>
                <div class="modal-summary-row"><strong>Status</strong><span>{{ ucfirst($status) }}</span></div>
                @if($status === 'terverifikasi')
                    <div class="modal-summary-row"><strong>Penyakit</strong><span>{{ $item->jenis_penyakit ?? '-' }}</span></div>
                    <div class="modal-summary-row">
                        <strong>Resiko</strong>
                        <span><span class="badge {{ $resikoBadge }}">{{ $item->labelTingkatResiko() }}</span></span>
                    </div>
                    <div class="modal-summary-row"><strong>Tindak Lanjut</strong><span>{{ $item->tindak_lanjut ?? '-' }}</span></div>
                @elseif(!empty($item->alasan_penolakan))
                    <div class="modal-summary-row"><strong>Alasan Tolak</strong><span>{{ $item->alasan_penolakan }}</span></div>
                @endif
                <div class="modal-summary-row"><strong>Verifikator</strong><span>{{ $item->verifikator->nama ?? '-' }}</span></div>
                <div class="modal-summary-row"><strong>Verified At</strong><span>{{ $item->verified_at ? $item->verified_at->format('d M Y, H:i') . ' WIB' : '-' }}</span></div>
            </div>

            @if($fotoModalSrc)
                <img src="{{ $fotoModalSrc }}" alt="Foto laporan" loading="lazy" style="max-width:100%; border-radius:10px; margin-bottom:14px;">
            @endif

            <div class="action-group" style="justify-content:flex-end;">
                <button type="button" class="btn btn-primary" data-close-modal>Tutup</button>
            </div>
        </dialog>
    @endif
@endforeach

@endsection
