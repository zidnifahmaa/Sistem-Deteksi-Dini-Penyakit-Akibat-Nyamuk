@extends('layouts.auth')

@section('content')
<h1 class="auth-title">Deteksi Dini Penyakit<br>Akibat Nyamuk</h1>

@if (session('error'))
    <div style="color: #dc2626; font-size: 11px; text-align: center; margin-bottom: 14px;">
        {{ session('error') }}
    </div>
@endif

<form action="{{ route('register.perform') }}" method="POST">
    @csrf
    @submissionToken

    <div class="field">
        <label for="nama">Nama Lengkap</label>
        <input id="nama" name="nama" type="text" placeholder="Masukkan nama lengkap" value="{{ old('nama') }}" class="@error('nama') is-invalid @enderror" required>
        @error('nama')
            <span class="text-danger" style="color: red; font-size: 12px;">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="nama@email.com" value="{{ old('email') }}" class="@error('email') is-invalid @enderror" required>
        @error('email')
            <span class="text-danger" style="color: red; font-size: 12px;">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="no_hp">Nomor HP</label>
        <input id="no_hp" name="no_hp" type="tel" placeholder="08xxxxxxxxxx" value="{{ old('no_hp') }}" class="@error('no_hp') is-invalid @enderror" required>
        @error('no_hp')
            <span class="text-danger" style="color: red; font-size: 12px;">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="alamat">Alamat</label>
        <input id="alamat" name="alamat" type="text" placeholder="Masukkan alamat lengkap" value="{{ old('alamat') }}" class="@error('alamat') is-invalid @enderror" required>
        @error('alamat')
            <span class="text-danger" style="color: red; font-size: 12px;">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" class="@error('password') is-invalid @enderror" required>
        @error('password')
            <span class="text-danger" style="color: red; font-size: 12px;">{{ $message }}</span>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary btn-block auth-submit">
        Daftar
    </button>
</form>

<p class="auth-footer">
    Sudah punya akun?
    <a href="{{ route('login') }}">Login</a>
</p>
@endsection