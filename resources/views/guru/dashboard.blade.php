@extends('layouts.app')

@section('title', 'Dashboard Guru Pembimbing — Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Validasi Guru Pembimbing')

@section('content')
<div class="page-header">
  <div>
    <h1>Dashboard Validasi Guru Pembimbing</h1>
    <p class="page-subtitle">Verifikasi jurnal PKL aktif yang telah disahkan oleh Pembimbing Perusahaan.</p>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Jurnal Aktif</div>
    <div class="stat-value text-primary">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Menunggu Validasi</div>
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

<section class="card" aria-labelledby="guru-list-heading">
  <div class="card-header">
    <h2 id="guru-list-heading">Daftar Jurnal Aktif Siswa</h2>
    <form method="GET" action="{{ route('guru.dashboard') }}" class="toolbar-form">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari nama siswa, NIS, atau uraian..."
        aria-label="Cari jurnal siswa"
      >
      <select name="status" aria-label="Filter status jurnal" onchange="this.form.submit()">
        <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
        <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Validasi</option>
        <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final</option>
        <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Perlu Revisi</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
  </div>

  <div class="journal-list">
    @forelse ($journals as $journal)
      @include('partials.journal-card', ['journal' => $journal, 'viewerRole' => 'GURU'])
    @empty
      <div class="empty-state">Tidak ada jurnal aktif yang cocok dengan filter pencarian.</div>
    @endforelse
  </div>
</section>
@endsection
