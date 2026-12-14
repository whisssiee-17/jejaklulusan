@extends('layouts.app')

@section('title', 'Edit Profil - JejakLulusan')
@section('breadcrumb', 'Edit Profil')

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Edit profil</h1>
        <p class="v-sub" style="margin-top:4px;">Perbarui data kontak, foto, dan password akun Anda.</p>
    </div>
</div>

@php
    $portalGuard = match ($user->role) {
        'admin' => 'admin',
        'dosen' => $user->isKaprodi() ? 'kaprodi' : 'dosen',
        default => 'alumni',
    };
@endphp

<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="v-card-stripped" style="max-width:720px;">
    @csrf @method('PUT')
    <input type="hidden" name="portal" value="{{ $portalGuard }}">
    <div class="v-card-strip"><span>Data akun</span><span class="font-mono" style="font-size:11px;">{{ $user->nomor_induk }}</span></div>
    <div class="v-card-body" style="display:flex;flex-direction:column;gap:16px;">
        <div class="v-field">
            <label class="v-label" for="nama_lengkap">Nama lengkap</label>
            <input id="nama_lengkap" name="nama_lengkap" class="v-input" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" required>
        </div>
        <div class="v-grid-2" style="gap:16px;">
            <div class="v-field">
                <label class="v-label" for="email">Email</label>
                <input id="email" type="email" name="email" class="v-input" value="{{ old('email', $alumni->email ?? $user->email) }}">
            </div>
            <div class="v-field">
                <label class="v-label" for="no_whatsapp">WhatsApp</label>
                <input id="no_whatsapp" name="no_whatsapp" class="v-input font-mono" value="{{ old('no_whatsapp', $alumni->no_whatsapp ?? $user->no_whatsapp) }}" placeholder="08xxxxxxxxxx">
            </div>
        </div>

        @if ($alumni)
            <div class="v-field">
                <label class="v-label" for="status_saat_ini">Status saat ini</label>
                <select id="status_saat_ini" name="status_saat_ini" class="v-select">
                    @foreach (\App\Models\Alumni::STATUS as $k => $label)
                        <option value="{{ $k }}" @selected(old('status_saat_ini', $alumni->status_saat_ini) === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="v-field">
            <label class="v-label" for="foto">Foto profil <span class="v-caption">(JPG/PNG, maks. 2 MB)</span></label>
            <input id="foto" type="file" name="foto" accept="image/*" class="v-input">
        </div>

        <div class="v-nav-divider"></div>
        <div class="v-h4">Ganti password <span class="v-caption">(kosongkan jika tidak diganti)</span></div>
        <div class="v-field">
            <label class="v-label" for="password_lama">Password lama</label>
            <input id="password_lama" type="password" name="password_lama" class="v-input" autocomplete="current-password">
        </div>
        <div class="v-grid-2" style="gap:16px;">
            <div class="v-field">
                <label class="v-label" for="password">Password baru</label>
                <input id="password" type="password" name="password" class="v-input" autocomplete="new-password">
            </div>
            <div class="v-field">
                <label class="v-label" for="password_confirmation">Ulangi password baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="v-input" autocomplete="new-password">
            </div>
        </div>

        <div><button type="submit" class="v-btn v-btn-primary">Simpan perubahan</button></div>
    </div>
</form>
@endsection
