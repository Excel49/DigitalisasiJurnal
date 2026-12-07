@extends('layouts.app')

@section('title', 'Masuk — Portal Jurnal PKL SMK Prakarya Internasional Bandung')

@section('content')
<section class="login-section" aria-labelledby="login-heading">
  <div class="login-card">
    <div class="login-header">
      <div class="login-logo-box">
        <img src="{{ asset('images/logo-smkpi.png') }}" alt="Logo SMK Prakarya Internasional Bandung">
      </div>
      <h1 id="login-heading">Portal Jurnal PKL</h1>
      <p class="login-school">SMK Prakarya Internasional Bandung</p>
    </div>

    <form method="POST" action="{{ route('login.submit', [], false) }}" class="login-form" novalidate>
      @csrf

      <div class="form-group">
        <label for="login-id">Nomor Siswa / NIP / ID Admin</label>
        <input
          type="text"
          id="login-id"
          name="nomor_induk"
          value="{{ old('nomor_induk') }}"
          autocomplete="username"
          placeholder="Masukkan Nomor Siswa / NIP / ID Admin"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label for="login-password">Kata Sandi</label>
        <div class="password-wrapper">
          <input
            type="password"
            id="login-password"
            name="password"
            autocomplete="current-password"
            placeholder="Masukkan kata sandi"
            required
          >
          <button
            type="button"
            id="toggle-password"
            class="btn-toggle-pass"
            aria-label="Tampilkan kata sandi"
            aria-pressed="false"
          >
            Tampilkan
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block">
        Masuk
      </button>
    </form>

    <footer class="login-footer">
      <p>Sistem Pencatatan &amp; Verifikasi Praktik Kerja Lapangan</p>
    </footer>
  </div>
</section>
@endsection
