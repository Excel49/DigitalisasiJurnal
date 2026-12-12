@extends('layouts.app')

@php
  $isEdit = $managedUser !== null;
@endphp

@section('title', ($isEdit ? 'Edit Pengguna: ' . $managedUser->nama : 'Tambah Pengguna Baru') . ' | Portal Jurnal PKL SMK PI')
@section('breadcrumb', $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="page-header">
  <div>
    <div class="back-link-row">
      <a href="{{ route('admin.users.index') }}" class="back-link">&larr; Kembali ke Kelola Pengguna</a>
    </div>
    <h1>{{ $isEdit ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' }}</h1>
    <p class="page-subtitle">
      {{ $isEdit ? 'Perbarui profil, penempatan perusahaan PKL, penugasan Guru Pembimbing, atau reset kata sandi.' : 'Daftarkan akun Siswa PKL, Guru Pembimbing, atau Administrator baru.' }}
    </p>
  </div>
</div>

<section class="card" aria-labelledby="user-form-heading">
  <div class="card-header">
    <h2 id="user-form-heading">{{ $isEdit ? 'Formulir Pembaruan Akun (' . $managedUser->kode_user . ')' : 'Formulir Akun Baru' }}</h2>
  </div>

  <form
    method="POST"
    action="{{ $isEdit ? route('admin.users.update', $managedUser, false) : route('admin.users.store', [], false) }}"
  >
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <div class="form-grid-2">
      <div class="form-group">
        <label for="f-nomor-induk">NIS / NIP / ID Pengguna <span class="req">*</span></label>
        <input
          type="text"
          id="f-nomor-induk"
          name="nomor_induk"
          value="{{ old('nomor_induk', $managedUser?->nomor_induk ?? '') }}"
          placeholder="Contoh: 24251003 atau 19850101"
          required
        >
      </div>

      <div class="form-group">
        <label for="f-nama">Nama Lengkap <span class="req">*</span></label>
        <input
          type="text"
          id="f-nama"
          name="nama"
          value="{{ old('nama', $managedUser?->nama ?? '') }}"
          placeholder="Masukkan nama lengkap beserta gelar (jika guru)"
          required
        >
      </div>

      <div class="form-group">
        <label for="f-role">Peran Akun <span class="req">*</span></label>
        @php
          $selectedRole = old('role', $managedUser?->role ?? 'SISWA');
        @endphp
        <select id="f-role" name="role" required {{ ($isEdit && auth()->id() === $managedUser->id) ? 'disabled' : '' }}>
          <option value="SISWA" {{ $selectedRole === 'SISWA' ? 'selected' : '' }}>Siswa PKL</option>
          <option value="GURU" {{ $selectedRole === 'GURU' ? 'selected' : '' }}>Guru Pembimbing</option>
          <option value="ADMIN" {{ $selectedRole === 'ADMIN' ? 'selected' : '' }}>Administrator / Hubin</option>
        </select>
        @if ($isEdit && auth()->id() === $managedUser->id)
          <input type="hidden" name="role" value="ADMIN">
        @endif
      </div>

      <div class="form-group">
        <label for="f-kelas">Kelas &amp; Jurusan / Jabatan <span class="req">*</span></label>
        <input
          type="text"
          id="f-kelas"
          name="kelas"
          value="{{ old('kelas', $managedUser?->kelas ?? '') }}"
          placeholder="Contoh: XI TKJ 1 / Pembimbing PKL"
          required
        >
      </div>

      <div class="form-group">
        <label for="f-perusahaan">Perusahaan Tempat PKL / Instansi</label>
        <input
          type="text"
          id="f-perusahaan"
          name="perusahaan"
          value="{{ old('perusahaan', $managedUser?->perusahaan ?? '') }}"
          placeholder="Contoh: PT Telkom Akses Bandung"
        >
      </div>

      <div class="form-group">
        <label for="f-guru">Guru Pembimbing Sekolah (Khusus Siswa PKL)</label>
        @php
          $selectedGuru = (string) old('guru_pembimbing_id', $managedUser?->guru_pembimbing_id ?? '');
        @endphp
        <select id="f-guru" name="guru_pembimbing_id">
          <option value="">-- Pilih Guru Pembimbing --</option>
          @foreach ($guruList as $g)
            <option value="{{ $g->id }}" {{ $selectedGuru === (string) $g->id ? 'selected' : '' }}>
              {{ $g->nama }} (NIP: {{ $g->nomor_induk }})
            </option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="f-email">Alamat Email (Opsional)</label>
        <input
          type="email"
          id="f-email"
          name="email"
          value="{{ old('email', $managedUser?->email ?? '') }}"
          placeholder="nama@siswa.smk-pi.sch.id"
        >
      </div>

      <div class="form-group">
        <label for="f-telepon">Nomor Telepon / WhatsApp (Opsional)</label>
        <input
          type="text"
          id="f-telepon"
          name="no_telepon"
          value="{{ old('no_telepon', $managedUser?->no_telepon ?? '') }}"
          placeholder="0812xxxxxxxx"
        >
      </div>

      @if (!$isEdit)
        <div class="form-group">
          <label for="f-password">Kata Sandi Awal <span class="req">*</span></label>
          <input
            type="password"
            id="f-password"
            name="password"
            placeholder="Minimal 6 karakter"
            required
          >
        </div>
      @endif

      <div class="form-group">
        <label class="checkbox-inline-label">
          <input
            type="checkbox"
            name="is_active"
            value="1"
            {{ old('is_active', $isEdit ? $managedUser->is_active : true) ? 'checked' : '' }}
            {{ ($isEdit && auth()->id() === $managedUser->id) ? 'disabled' : '' }}
          >
          <span>Akun Aktif (dapat masuk ke sistem)</span>
        </label>
      </div>
    </div>

    <hr class="section-divider">

    <h3 style="margin: 0 0 0.65rem; font-size: 1rem;">Pengaturan Titik Koordinat Lokasi PKL &amp; Radius Absensi (Khusus Siswa PKL)</h3>
    <div class="form-grid-3">
      <div class="form-group">
        <label for="f-pkl-lat">Latitude Tempat PKL (Opsional)</label>
        <input
          type="text"
          id="f-pkl-lat"
          name="pkl_latitude"
          value="{{ old('pkl_latitude', $managedUser?->pkl_latitude ?? '') }}"
          placeholder="Contoh: -6.938920"
        >
      </div>

      <div class="form-group">
        <label for="f-pkl-lng">Longitude Tempat PKL (Opsional)</label>
        <input
          type="text"
          id="f-pkl-lng"
          name="pkl_longitude"
          value="{{ old('pkl_longitude', $managedUser?->pkl_longitude ?? '') }}"
          placeholder="Contoh: 107.605610"
        >
      </div>

      <div class="form-group">
        <label for="f-pkl-radius">Radius Area Absensi (Meter)</label>
        <input
          type="number"
          id="f-pkl-radius"
          name="pkl_radius_meters"
          min="20"
          max="5000"
          value="{{ old('pkl_radius_meters', $managedUser?->pkl_radius_meters ?? 150) }}"
        >
      </div>
    </div>

    @if ($isEdit && $managedUser->isPklLocationLocked())
      <div class="form-group" style="margin-top: 0.25rem;">
        <label class="checkbox-inline-label">
          <input type="checkbox" name="unlock_pkl_location" value="1">
          <span>Buka kunci koordinat tempat PKL (izinkan siswa memperbarui titik lokasi PKL satu kali lagi)</span>
        </label>
      </div>
    @endif

    <div class="form-actions">
      <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Batal</a>
      <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna Baru' }}</button>
    </div>
  </form>
</section>

@if ($isEdit)
  <section class="card" aria-labelledby="reset-pass-heading">
    <div class="card-header">
      <div>
        <h2 id="reset-pass-heading">Reset Kata Sandi Pengguna</h2>
        <p class="section-helper-text">Gunakan formulir ini apabila siswa atau guru lupa kata sandi akun mereka.</p>
      </div>
    </div>

    <form method="POST" action="{{ route('admin.users.reset-password', $managedUser, false) }}">
      @csrf
      @method('PATCH')
      <div class="form-grid-2">
        <div class="form-group">
          <label for="f-new-pass">Kata Sandi Baru <span class="req">*</span></label>
          <input type="password" id="f-new-pass" name="new_password" placeholder="Minimal 6 karakter" required>
        </div>
        <div class="form-group">
          <label for="f-new-pass-confirm">Ulangi Kata Sandi Baru <span class="req">*</span></label>
          <input type="password" id="f-new-pass-confirm" name="new_password_confirmation" placeholder="Ketik ulang kata sandi baru" required>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-warning">Reset Kata Sandi</button>
      </div>
    </form>
  </section>
@endif
@endsection
