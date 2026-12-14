@extends('layouts.app')

@section('title', 'Dashboard Siswa | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Dashboard Siswa')

@section('content')
@if (session('clear_draft'))
  <div id="draft-cleaner" data-user-id="{{ $user->id }}" class="hidden"></div>
@endif

@php
  $attIn = isset($todayAttendance) && $todayAttendance && $todayAttendance->hasCheckedIn();
  $attOut = isset($todayAttendance) && $todayAttendance && $todayAttendance->hasCheckedOut();
  $hasTodayJournal = isset($todayJournal) && $todayJournal !== null;
  $isTodayDraft = $hasTodayJournal && $todayJournal->isDraft();
@endphp

<div class="page-header">
  <div>
    <h1>Dashboard Siswa</h1>
    <p class="page-subtitle">
      <strong>{{ $user->nama }}</strong> &bull; {{ $user->kelas }} &bull; {{ $user->perusahaan ?: 'Tempat PKL belum diatur' }}
    </p>
  </div>
  <div class="page-actions">
    <a href="{{ route('siswa.journals.history') }}" class="btn btn-outline">
      <span>Riwayat</span>
    </a>
    <a href="{{ route('siswa.journals.print') }}" class="btn btn-outline hide-on-mobile">
      <span>Cetak</span>
    </a>
  </div>
</div>

<!-- DUA KARTU UTAMA DASHBOARD: ABSEN PKL & INPUT JURNAL -->
<div class="dashboard-main-cards">
  <!-- MAIN CARD 1: ABSEN PKL -->
  <section class="card main-feature-card" aria-labelledby="main-card-absen-heading">
    <div class="main-feature-top">
      <div class="main-feature-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
          <circle cx="12" cy="10" r="3"></circle>
        </svg>
      </div>
      @if ($attOut)
        <span class="badge badge-approved">Selesai Absen</span>
      @elseif ($attIn)
        <span class="badge badge-info">Sudah Masuk {{ $todayAttendance->check_in_at->format('H:i') }}</span>
      @else
        <span class="badge badge-waiting">Belum Absen</span>
      @endif
    </div>

    <div class="main-feature-body">
      <h2 id="main-card-absen-heading">Absen PKL</h2>
      <p class="main-feature-desc">Absen masuk dan pulang di lokasi PKL dengan foto selfie.</p>
    </div>

    <div class="main-feature-actions">
      <a href="{{ route('siswa.attendance.index') }}" class="btn {{ $attOut ? 'btn-outline-primary' : 'btn-primary' }} btn-block">
        @if ($attOut)
          <span>Lihat Absen</span>
        @elseif ($attIn)
          <span>Absen Pulang</span>
        @else
          <span>Absen Masuk</span>
        @endif
      </a>
    </div>
  </section>

  <!-- MAIN CARD 2: INPUT JURNAL -->
  <section class="card main-feature-card" aria-labelledby="main-card-jurnal-heading">
    <div class="main-feature-top">
      <div class="main-feature-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 20h9"></path>
          <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"></path>
        </svg>
      </div>
      @if ($isTodayDraft)
        <span class="badge badge-info">Draft Tersimpan</span>
      @elseif ($hasTodayJournal)
        <span class="badge badge-approved">Sudah Diisi</span>
      @else
        <span class="badge badge-waiting">Belum Diisi</span>
      @endif
    </div>

    <div class="main-feature-body">
      <h2 id="main-card-jurnal-heading">Input Jurnal</h2>
      <p class="main-feature-desc">Catat kegiatan hari ini, simpan sebagai draft, lalu minta TTD pembimbing saat selesai.</p>
    </div>

    <div class="main-feature-actions">
      @if ($isTodayDraft)
        <a href="{{ route('siswa.journals.create', ['draft' => $todayJournal->id]) }}" class="btn btn-primary btn-block">
          <span>Lanjutkan Draft Hari Ini</span>
        </a>
      @else
        <a href="{{ route('siswa.journals.create') }}" class="btn btn-primary btn-block">
          <span>Isi Jurnal Hari Ini</span>
        </a>
      @endif
      @if (!empty($firstRevisionJournal))
        <a href="{{ route('siswa.journals.create', ['edit' => $firstRevisionJournal->id]) }}" class="btn btn-warning btn-block">
          <span>Perbaiki Revisi ({{ $stats['revision'] }})</span>
        </a>
      @endif
    </div>
  </section>
</div>

<!-- RINGKASAN METRIK JURNAL SISWA -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Total Jurnal Aktif</div>
      <div class="stat-icon-box" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
        </svg>
      </div>
    </div>
    <div class="stat-value text-primary">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card {{ $stats['waiting'] > 0 ? 'is-focal-warning' : '' }}">
    <div class="stat-card-top">
      <div class="stat-label">Menunggu Validasi Guru</div>
      <div class="stat-icon-box {{ $stats['waiting'] > 0 ? 'is-status-warning' : '' }}" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
      </div>
    </div>
    <div class="stat-value text-warning">{{ $stats['waiting'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Disetujui Final</div>
      <div class="stat-icon-box is-status-success" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
          <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
      </div>
    </div>
    <div class="stat-value text-success">{{ $stats['approved'] }}</div>
  </div>
  <div class="stat-card {{ $stats['revision'] > 0 ? 'is-focal-danger' : '' }}">
    <div class="stat-card-top">
      <div class="stat-label">Perlu Revisi</div>
      <div class="stat-icon-box {{ $stats['revision'] > 0 ? 'is-status-danger' : '' }}" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
          <line x1="12" y1="9" x2="12" y2="13"></line>
          <line x1="12" y1="17" x2="12.01" y2="17"></line>
        </svg>
      </div>
    </div>
    <div class="stat-value text-danger">{{ $stats['revision'] }}</div>
  </div>
</div>
@endsection
