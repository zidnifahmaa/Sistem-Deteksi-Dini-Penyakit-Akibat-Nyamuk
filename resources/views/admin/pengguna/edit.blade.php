@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h1>Ubah Profil</h1>
        <p>Perbarui informasi akun dan kontak Anda.</p>
    </div>
</div>

@include('partials.alert')

<div class="card" style="max-width: 600px; padding: 24px;">
    <form action="#" method="POST" data-submit-loading>
        @csrf
        @method('PUT')

        <div class="field" style="margin-bottom: 16px;">
            <label for="nama" style="font-weight: 600; display: block; margin-bottom: 6px;">Nama Lengkap *</label>
            <input id="nama" type="text" name="nama" value="{{ old('nama', auth()->user()->nama ?? '') }}" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;" required>
            @error('nama')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 16px;">
            <label for="email" style="font-weight: 600; display: block; margin-bottom: 6px;">Email *</label>
            <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;" required>
            @error('email')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 16px;">
            <label for="no_hp" style="font-weight: 600; display: block; margin-bottom: 6px;">No. HP</label>
            <input id="no_hp" type="text" name="no_hp" value="{{ old('no_hp', auth()->user()->no_hp ?? '') }}" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;">
            @error('no_hp')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 20px;">
            <label for="alamat" style="font-weight: 600; display: block; margin-bottom: 6px;">Alamat</label>
            <textarea id="alamat" name="alamat" rows="2" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;">{{ old('alamat', auth()->user()->alamat ?? '') }}</textarea>
            @error('alamat')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>

@endsection