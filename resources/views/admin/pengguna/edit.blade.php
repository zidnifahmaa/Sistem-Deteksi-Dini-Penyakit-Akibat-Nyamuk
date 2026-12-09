@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h1>Edit Data Pengguna</h1>
        <p>Perbarui informasi akun, kontak, atau hak akses pengguna.</p>
    </div>
</div>

@include('partials.alert')

@php
    $editingSelf = $isSelf ?? ((int) auth()->id() === (int) $pengguna->id_user);
@endphp

<div class="card" style="max-width: 600px; padding: 24px;">
    <form action="{{ route('admin.pengguna.update', $pengguna->id_user) }}" method="POST">
        @csrf
        @method('PUT')
        @submissionToken

        <div class="field" style="margin-bottom: 16px;">
            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Nama Lengkap *</label>
            <input type="text" name="nama" value="{{ old('nama', $pengguna->nama) }}" class="form-control @error('nama') is-invalid @enderror" style="width: 100%; padding: 8px; border: 1px solid {{ $errors->has('nama') ? '#dc2626' : '#cbd5e1' }}; border-radius: 6px;" required>
            @error('nama')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 16px;">
            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Email *</label>
            <input type="email" name="email" value="{{ old('email', $pengguna->email) }}" class="form-control @error('email') is-invalid @enderror" style="width: 100%; padding: 8px; border: 1px solid {{ $errors->has('email') ? '#dc2626' : '#cbd5e1' }}; border-radius: 6px;" required>
            @error('email')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 16px;">
            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Password Baru <span style="font-weight: 400; color: #64748b;">(Kosongkan jika tidak diubah)</span></label>
            <input type="password" name="password" placeholder="Minimal 8 karakter" class="form-control @error('password') is-invalid @enderror" style="width: 100%; padding: 8px; border: 1px solid {{ $errors->has('password') ? '#dc2626' : '#cbd5e1' }}; border-radius: 6px;">
            @error('password')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 16px;">
            <label style="font-weight: 600; display: block; margin-bottom: 6px;">No. HP *</label>
            <input type="tel" name="no_hp" value="{{ old('no_hp', $pengguna->no_hp) }}" placeholder="08xxxxxxxxxx" class="form-control @error('no_hp') is-invalid @enderror" style="width: 100%; padding: 8px; border: 1px solid {{ $errors->has('no_hp') ? '#dc2626' : '#cbd5e1' }}; border-radius: 6px;" required>
            @error('no_hp')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 16px;">
            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Alamat *</label>
            <textarea name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror" style="width: 100%; padding: 8px; border: 1px solid {{ $errors->has('alamat') ? '#dc2626' : '#cbd5e1' }}; border-radius: 6px;" required>{{ old('alamat', $pengguna->alamat) }}</textarea>
            @error('alamat')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div class="field" style="margin-bottom: 20px;">
            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Role *</label>
            @if ($editingSelf)
                <input type="hidden" name="role" value="{{ $pengguna->role }}">
                <select class="form-control" disabled style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f1f5f9; color: #64748b; cursor: not-allowed;">
                    <option value="{{ $pengguna->role }}" selected>{{ $pengguna->role }}</option>
                </select>
                <small style="color: #64748b; display: block; margin-top: 4px;">Anda tidak dapat mengubah role akun Anda sendiri menjadi masyarakat.</small>
            @else
                <select name="role" class="form-control @error('role') is-invalid @enderror" style="width: 100%; padding: 8px; border: 1px solid {{ $errors->has('role') ? '#dc2626' : '#cbd5e1' }}; border-radius: 6px;" required>
                    <option value="user" {{ old('role', $pengguna->role) === 'user' ? 'selected' : '' }}>user</option>
                    <option value="admin" {{ old('role', $pengguna->role) === 'admin' ? 'selected' : '' }}>admin</option>
                </select>
            @endif
            @error('role')
                <small style="color: #dc2626; display: block; margin-top: 4px;">{{ $message }}</small>
            @enderror
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.pengguna.index') }}" class="btn btn-ghost" style="text-decoration: none; padding: 8px 16px; background: #e2e8f0; border-radius: 6px; color: #334155;">Batal</a>
        </div>
    </form>
</div>

@endsection