@extends('layouts.auth')

@section('content')
<h1 class="auth-title">Deteksi Dini Penyakit<br>Akibat Nyamuk</h1>

<form action="{{ route('login.perform') }}" method="POST">
    @csrf

    <div class="field">
        <label for="identitas">Email Atau Nomor HP</label>
        <input id="identitas" name="identitas" type="text" placeholder="nama@email.com" value="{{ old('identitas') }}" required>
    </div>

  <div class="field" style="margin-bottom: 12px;">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" placeholder="Masukkan password" required>
    </div>

    {{-- Tangkap pesan error dari RateLimiter / AuthController --}}
    @if ($errors->any())
        <div style="color: #dc2626; font-size: 11px; text-align: center; margin-bottom: 14px;">
            {{ $errors->first() }}
        </div>
    @endif

    <button type="submit" class="btn btn-primary btn-block auth-submit">
        Login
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
@endsection