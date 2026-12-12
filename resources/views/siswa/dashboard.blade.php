@extends('layouts.app')

@section('title', 'Dashboard Siswa | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Dashboard Siswa')

@section('content')
@if (session('clear_draft'))
  <div id="draft-cleaner" data-user-id="{{ $user->id }}" class="hidden"></div>
@endif

<div class="page-header">
  <div>
    <h1>Dashboard Siswa PKL</h1>
    <p class="page-subtitle">
      Selamat datang, <strong>{{ $user->nama }}</strong> ({{ $user->nomor_induk }}) &bull; {{ $user->kelas }} &bull; {{ $user->perusahaan }}
    </p>
  </div>
  <div class="page-actions">
    <a href="{{ route('siswa.attendance.index') }}" class="btn btn-outline-primary">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
        <circle cx="12" cy="10" r="3"></circle>
      </svg>
      <span>Absensi PKL</span>
    </a>
    <a href="{{ route('siswa.journals.print') }}" class="btn btn-outline hide-on-mobile">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <polyline points="6 9 6 2 18 2 18 9"></polyline>
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
        <rect x="6" y="14" width="12" height="8"></rect>
      </svg>
      <span>Cetak Jurnal</span>
    </a>
    <a href="{{ route('siswa.journals.create') }}" class="btn btn-primary">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Input Jurnal Harian</span>
    </a>
  </div>
</div>

@php
  $attIn = isset($todayAttendance) && $todayAttendance && $todayAttendance->hasCheckedIn();
  $attOut = isset($todayAttendance) && $todayAttendance && $todayAttendance->hasCheckedOut();
@endphp
<div class="attendance-quick-banner {{ $attOut ? 'is-complete' : ($attIn ? 'is-in' : 'is-empty') }} no-print">
  <div class="attendance-quick-left">
    <div class="attendance-quick-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.1">
        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
        <circle cx="12" cy="13" r="4"></circle>
      </svg>
    </div>
    <div>
      <div class="attendance-quick-title">
        @if ($attOut)
          Presensi Hari Ini Lengkap (Masuk {{ $todayAttendance->check_in_at->format('H:i') }} &bull; Pulang {{ $todayAttendance->check_out_at->format('H:i') }})
        @elseif ($attIn)
          Sudah Absen Masuk ({{ $todayAttendance->check_in_at->format('H:i') }} WIB), Jangan Lupa Absen Pulang
        @else
          Anda Belum Melakukan Absen Masuk PKL Hari Ini ({{ now()->format('d/m/Y') }})
        @endif
      </div>
      <div class="attendance-quick-sub">
        Wajib berada di area koordinat tempat PKL dan mengambil selfie wajah.
      </div>
    </div>
  </div>
  <a href="{{ route('siswa.attendance.index') }}" class="btn {{ $attOut ? 'btn-outline' : 'btn-primary' }} btn-sm">
    @if ($attOut)
      Lihat Riwayat Absen
    @elseif ($attIn)
      Absen Pulang Sekarang
    @else
      Absen Masuk Sekarang
    @endif
  </a>
</div>

@if (!$user->email || !$user->no_telepon)
  <div class="alert alert-info-banner no-print">
    <div>
      <strong>Lengkapi Profil Kontak Anda:</strong>
      Data {{ !$user->email && !$user->no_telepon ? 'email dan nomor telepon' : (!$user->email ? 'email' : 'nomor telepon') }} Anda belum diisi.
    </div>
    <a href="{{ route('profile.edit') }}" class="btn btn-outline-primary btn-sm">Lengkapi Profil</a>
  </div>
@endif

@if ($revisionJournals->isNotEmpty())
  <div class="alert alert-warning no-print" role="status">
    <div class="revision-banner-row">
      <div>
        <strong>Perhatian: Terdapat {{ $revisionJournals->count() }} jurnal yang memerlukan perbaikan (Revisi Guru).</strong>
        <p class="small-text">Silakan perbaiki rincian jurnal sesuai catatan Guru Pembimbing dan mintakan tanda tangan ulang Pemdis.</p>
      </div>
      <a href="{{ route('siswa.journals.create', ['edit' => $revisionJournals->first()->id]) }}" class="btn btn-warning btn-sm">
        Perbaiki Sekarang
      </a>
    </div>
  </div>
@endif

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

<section class="card" aria-labelledby="recent-journals-heading">
  <div class="card-header">
    <h2 id="recent-journals-heading">Jurnal Terbaru Saya</h2>
    <a href="{{ route('siswa.journals.history') }}" class="btn btn-outline btn-sm">
      Lihat Semua Riwayat
    </a>
  </div>

  <div class="daily-journal-list">
    @forelse ($recentJournals as $journal)
      @include('partials.daily-journal-row', ['journal' => $journal])
    @empty
      <div class="empty-state">
        <p style="margin: 0 0 0.75rem;">Belum ada jurnal PKL yang dikirimkan.</p>
        <a href="{{ route('siswa.journals.create') }}" class="btn btn-primary btn-sm">+ Buat Jurnal Harian Pertama</a>
      </div>
    @endforelse
  </div>
</section>
@endsection
