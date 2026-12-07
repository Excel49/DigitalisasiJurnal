@extends('layouts.app')

@section('title', 'Dashboard Siswa — Portal Jurnal PKL SMK PI')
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
    <a href="{{ route('siswa.journals.print') }}" class="btn btn-outline hide-on-mobile">
      Cetak Rekap
    </a>
    <a href="{{ route('siswa.journals.create') }}" class="btn btn-primary">
      + Input Jurnal Harian
    </a>
  </div>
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
    <div class="stat-label">Total Jurnal Aktif</div>
    <div class="stat-value text-primary">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Menunggu Validasi Guru</div>
    <div class="stat-value text-warning">{{ $stats['waiting'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Disetujui Final</div>
    <div class="stat-value text-success">{{ $stats['approved'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Perlu Revisi</div>
    <div class="stat-value text-danger">{{ $stats['revision'] }}</div>
  </div>
</div>

<section class="card" aria-labelledby="recent-journals-heading">
  <div class="card-header">
    <h2 id="recent-journals-heading">Jurnal Terbaru Saya</h2>
    <a href="{{ route('siswa.journals.history') }}" class="btn btn-outline btn-sm">
      Lihat Semua Riwayat &rarr;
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
