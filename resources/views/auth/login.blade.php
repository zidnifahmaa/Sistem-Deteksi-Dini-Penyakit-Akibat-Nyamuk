
@extends('layouts.auth')

@section('content')
<h1 class="auth-title">Deteksi Dini Penyakit<br>Akibat Nyamuk</h1>

{{-- Pesan cooldown dan error login --}}
@if (session('cooldown'))
    <div id="cooldown-box" style="color: #dc2626; font-size: 11px; text-align: center; margin-bottom: 14px;">
        Terlalu banyak percobaan login. Coba lagi dalam
        <strong id="cooldown-detik">{{ (int) session('cooldown') }}</strong> detik.
    </div>
@elseif (session('error'))
    <div style="color: #dc2626; font-size: 11px; text-align: center; margin-bottom: 14px;">
        {{ session('error') }}
    </div>
@elseif ($errors->any())
    <div style="color: #dc2626; font-size: 11px; text-align: center; margin-bottom: 14px;">
        {{ $errors->first() }}
    </div>
@endif

<form action="{{ route('login.perform') }}" method="POST">
    @csrf
    @submissionToken

    <div class="field">
        <label for="identitas">Email Atau Nomor HP</label>
        <input
            id="identitas"
            name="identitas"
            type="text"
            placeholder="nama@email.com"
            value="{{ old('identitas') }}"
            required
        >
    </div>

    <div class="field" style="margin-bottom: 12px;">
        <label for="password">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            placeholder="Masukkan password"
            required
        >
    </div>

    <button
        type="submit"
        id="btn-login"
        class="btn btn-primary btn-block auth-submit"
        @if (session('cooldown')) disabled @endif
    >
        @if (session('cooldown'))
            Mohon tunggu...
        @else
            Login
        @endif
    </button>
</form>

@if (session('success'))
    <div style="color: #dc2626; font-size: 13px; text-align: center; margin-top: 14px; margin-bottom: 4px;">
        {{ session('success') }}
    </div>
@endif

<p class="auth-footer">
    Belum punya akun?
    <a href="{{ route('register') }}">Daftar</a>
</p>

{{-- Hitung mundur cooldown --}}
@if (session('cooldown'))
<script>
    (function () {
        var selesai = Date.now() + {{ (int) session('cooldown') }} * 1000;
        var box = document.getElementById('cooldown-box');
        var angka = document.getElementById('cooldown-detik');
        var tombol = document.getElementById('btn-login');

        var timer = setInterval(function () {
            var sisa = Math.ceil((selesai - Date.now()) / 1000);

            if (sisa <= 0) {
                box.style.color = '#b45309';              // teks amber tua
                box.style.backgroundColor = '#fffbeb';    // latar amber sangat muda
                box.style.border = '1px solid #fde68a';   // garis tepi halus
                box.style.borderRadius = '10px';
                box.style.padding = '10px 14px';
                box.style.fontSize = '14px';
                box.style.textAlign = 'center';
                box.textContent = 'Silahkan coba login lagi.';

                tombol.disabled = false;
                tombol.textContent = 'Login';

                return;
            }

            angka.textContent = sisa;
        }, 250);
    })();
</script>
@endif

@endsection
