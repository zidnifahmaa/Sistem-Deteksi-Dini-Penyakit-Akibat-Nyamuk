@extends('layouts.app')

@section('content')
<div class="page-head" style="justify-content:space-between;">
    <div>
        <h1>Notifikasi</h1>
        <p>Pemberitahuan laporan baru dan aktivitas sistem.</p>
    </div>

    <form action="{{ route('admin.notifikasi.read_all') }}" method="POST">
        @csrf
        @submissionToken
        <button type="submit" class="btn btn-outline btn-sm">
            Tandai Semua Sudah Dibaca
        </button>
    </form>
</div>

@include('partials.alert')

<p style="font-size:12.5px;color:var(--muted);margin-bottom:14px;">
    {{ $jumlahBelumDibaca }} notifikasi belum dibaca
</p>

@forelse($notifikasi as $notif)
    <div class="notif-item {{ $notif->status == 'belum_dibaca' ? 'unread' : '' }}">
        <div class="notif-icon" style="background:var(--warning-soft, #fef9c3);color:var(--warning, #ca8a04);">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 3"/>
            </svg>
        </div>

        <div class="notif-body">
            <div class="notif-title-row">
                <span class="notif-title">
                    Laporan Baru Menunggu Verifikasi
                </span>

                @if($notif->status == 'belum_dibaca')
                    <span class="badge badge-danger">
                        Belum dibaca
                    </span>
                @else
                    <span class="badge badge-muted">
                        Sudah dibaca
                    </span>
                @endif
            </div>
            <p class="notif-text">
                {{ $notif->pesan }}
            </p>
            <p class="notif-time">
                {{ \Carbon\Carbon::parse($notif->created_at ?? $notif->tanggal)->format('d M Y, H:i') }} WIB
            </p>
        </div>
    </div>
@empty
    <div style="text-align: center; padding: 24px; color: var(--muted);">
        Belum ada notifikasi laporan masuk saat ini.
    </div>
@endforelse
@endsection