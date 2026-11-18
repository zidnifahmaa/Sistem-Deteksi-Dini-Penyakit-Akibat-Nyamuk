@extends('layouts.auth')

@section('content')
<h1 class="auth-title">Deteksi Dini Penyakit<br>Akibat Nyamuk</h1>

@if (session('cooldown'))
    {{-- Kotak cooldown: angka detik dihitung mundur oleh JavaScript --}}
    <div id="cooldown-box" style="color: red; background-color: #fee2e2; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align:center;">
        Terlalu banyak percobaan login. Coba lagi dalam
        <strong id="cooldown-detik">{{ (int) session('cooldown') }}</strong> detik.
    </div>
@elseif ($errors->any())
    <!-- Menampilkan semua error di bagian atas form -->
    <div style="color: red; background-color: #fee2e2; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
        <ul style="margin: 0; padding-left: 20px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger" style="color:red; margin-bottom:12px;">
        {{ session('error') }}
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success" style="color:green; margin-bottom:12px;">
        {{ session('success') }}
    </div>
@endif

<form action="{{ route('login.perform') }}" method="POST">
    @csrf

    <div class="field">
        <label for="identitas">Email Atau Nomor HP</label>
        <input id="identitas" name="identitas" type="text" placeholder="nama@email.com" value="{{ old('identitas') }}" required>
    </div>

    <div class="field" style="margin-bottom:6px;">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" placeholder="Masukkan password" required>
    </div>

    <div class="field-row">
        <label style="display:flex;align-items:center;gap:6px;margin:0;">
            <input type="checkbox" name="remember" style="width:auto;">
            Ingat saya
        </label>
        <a href="#">Lupa password?</a>
    </div>

    <button type="submit" id="btn-login" class="btn btn-primary btn-block auth-submit"
            @if (session('cooldown')) disabled @endif>
        @if (session('cooldown')) Mohon tunggu... @else Login @endif
    </button>
</form>

<p class="auth-footer">
    Belum punya akun?
    <a href="{{ route('register') }}">Daftar</a>
</p>

{{-- Hitung mundur cooldown (hanya tampilan; penguncian sebenarnya di server) --}}
@if (session('cooldown'))
<script>
    (function () {
        var selesai = Date.now() + {{ (int) session('cooldown') }} * 1000;
        var box     = document.getElementById('cooldown-box');
        var angka   = document.getElementById('cooldown-detik');
        var tombol  = document.getElementById('btn-login');

        var timer = setInterval(function () {
            // Dihitung dari waktu selesai, bukan dikurangi 1 per tick,
            // supaya tetap akurat walau tab sempat dibekukan browser.
            var sisa = Math.ceil((selesai - Date.now()) / 1000);

            if (sisa <= 0) {
                clearInterval(timer);
                box.style.color = '#166534';
                box.style.backgroundColor = '#dcfce7';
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
