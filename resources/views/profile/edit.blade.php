@extends('layouts.app')

@section('title', 'Profil Saya | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Profil Pengguna')

@section('content')
@php
  $avatarUrl = $user->profilePhotoUrl();
@endphp

<div class="page-header">
  <div>
    <h1>Pengaturan Profil &amp; Keamanan</h1>
    <p class="page-subtitle">Kelola foto profil, alamat email, nomor telepon, dan kata sandi akun Anda.</p>
  </div>
</div>

<div class="profile-grid">
  <!-- KARTU 1: DATA PROFIL & FOTO PROFIL -->
  <section class="card" aria-labelledby="profile-info-heading">
    <div class="card-header">
      <h2 id="profile-info-heading">Informasi Profil &amp; Kontak</h2>
    </div>

    <form method="POST" action="{{ route('profile.update', [], false) }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')

      <div class="profile-avatar-editor">
        <div class="profile-avatar-large" id="profile-avatar-box">
          <img
            id="profile-avatar-preview"
            src="{{ $avatarUrl ?? '' }}"
            alt="Pratinjau foto profil {{ $user->nama }}"
            width="84"
            height="84"
            class="{{ $avatarUrl ? '' : 'hidden' }}"
          >
          <span id="profile-avatar-initials" class="{{ $avatarUrl ? 'hidden' : '' }}">
            {{ $user->initials() }}
          </span>
        </div>

        <div class="profile-avatar-controls">
          <label for="profile-photo-input" class="profile-upload-label">Foto Profil</label>
          <input
            type="file"
            id="profile-photo-input"
            name="profile_photo"
            accept="image/jpeg,image/png,image/webp"
          >
          <span class="photo-hint">Format JPG, PNG, atau WEBP (maksimal 5 MB).</span>

          @if ($avatarUrl)
            <label class="checkbox-inline">
              <input type="checkbox" name="remove_photo" value="1">
              <span>Hapus foto profil saat ini</span>
            </label>
          @endif
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="ro-nama">Nama Lengkap</label>
          <input type="text" id="ro-nama" value="{{ $user->nama }}" disabled aria-readonly="true" class="input-readonly">
        </div>

        <div class="form-group">
          <label for="ro-nomor-induk">Nomor Induk / ID</label>
          <input type="text" id="ro-nomor-induk" value="{{ $user->nomor_induk }}" disabled aria-readonly="true" class="input-readonly">
        </div>

        <div class="form-group">
          <label for="ro-peran">Peran &amp; Kelas / Jabatan</label>
          <input type="text" id="ro-peran" value="{{ $user->roleLabel() }} ({{ $user->kelas }})" disabled aria-readonly="true" class="input-readonly">
        </div>

        <div class="form-group">
          <label for="ro-perusahaan">Perusahaan / Instansi</label>
          <input type="text" id="ro-perusahaan" value="{{ $user->perusahaan ?? '-' }}" disabled aria-readonly="true" class="input-readonly">
        </div>
      </div>

      <hr class="section-divider">

      <div class="form-grid">
        <div class="form-group">
          <label for="field-email">Alamat Email</label>
          <input
            type="email"
            id="field-email"
            name="email"
            value="{{ old('email', $user->email ?? '') }}"
            placeholder="contoh: nama@email.com"
            autocomplete="email"
          >
        </div>

        <div class="form-group">
          <label for="field-phone">Nomor Telepon / WhatsApp</label>
          <input
            type="tel"
            id="field-phone"
            name="no_telepon"
            value="{{ old('no_telepon', $user->no_telepon ?? '') }}"
            placeholder="contoh: 0812-3456-7890"
            autocomplete="tel"
          >
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
      </div>
    </form>
  </section>

  <!-- KARTU 2: GANTI PASSWORD -->
  <section class="card" aria-labelledby="profile-pass-heading">
    <div class="card-header">
      <h2 id="profile-pass-heading">Ganti Kata Sandi</h2>
    </div>

    <p class="small-text" style="color: var(--text-muted); margin: 0 0 1rem;">
      Gunakan kata sandi minimal 6 karakter yang kuat dan tidak mudah ditebak untuk menjaga keamanan akun Anda.
    </p>

    <form method="POST" action="{{ route('profile.password', [], false) }}">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label for="current-password">Kata Sandi Saat Ini <span class="req">*</span></label>
        <div class="password-wrapper">
          <input
            type="password"
            id="current-password"
            name="current_password"
            placeholder="Masukkan kata sandi saat ini"
            autocomplete="current-password"
            required
          >
          <button type="button" class="btn-toggle-pass" data-toggle-password="current-password">Tampilkan</button>
        </div>
      </div>

      <div class="form-group">
        <label for="new-password">Kata Sandi Baru <span class="req">*</span></label>
        <div class="password-wrapper">
          <input
            type="password"
            id="new-password"
            name="password"
            placeholder="Minimal 6 karakter"
            autocomplete="new-password"
            required
          >
          <button type="button" class="btn-toggle-pass" data-toggle-password="new-password">Tampilkan</button>
        </div>
      </div>

      <div class="form-group">
        <label for="confirm-password">Konfirmasi Kata Sandi Baru <span class="req">*</span></label>
        <div class="password-wrapper">
          <input
            type="password"
            id="confirm-password"
            name="password_confirmation"
            placeholder="Ketik ulang kata sandi baru"
            autocomplete="new-password"
            required
          >
          <button type="button" class="btn-toggle-pass" data-toggle-password="confirm-password">Tampilkan</button>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Perbarui Kata Sandi</button>
      </div>
    </form>
  </section>
</div>
@endsection
