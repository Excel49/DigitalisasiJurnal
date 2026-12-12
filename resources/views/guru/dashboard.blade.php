@extends('layouts.app')

@section('title', 'Validasi Jurnal Siswa | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Validasi Jurnal')

@section('content')
<div class="page-header">
  <div>
    <h1>Validasi Jurnal PKL Siswa</h1>
    <p class="page-subtitle">Periksa jurnal harian siswa bimbingan yang menunggu validasi, perlu revisi, maupun telah disetujui final.</p>
  </div>
</div>

<div class="stats-grid stats-grid-5">
  <a href="{{ route('guru.students.index') }}" class="stat-card stat-card-link">
    <div class="stat-card-top">
      <div class="stat-label">Siswa Bimbingan</div>
      <div class="stat-icon-box" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="9" cy="7" r="4"></circle>
        </svg>
      </div>
    </div>
    <div class="stat-value text-primary">{{ $stats['students'] }}</div>
  </a>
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
      <div class="stat-label">Menunggu Validasi</div>
      <div class="stat-icon-box {{ $stats['waiting'] > 0 ? 'is-status-warning' : '' }}" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
      </div>
    </div>
    <div class="stat-value text-warning">{{ $stats['waiting'] }}</div>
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
</div>

<section class="card" aria-labelledby="guru-list-heading">
  @php
    $baseFilterParams = array_filter([
        'search' => $search !== '' ? $search : null,
        'student_id' => $selectedStudentId !== 'ALL' ? $selectedStudentId : null,
    ]);
  @endphp

  <div class="status-tabs-bar" role="tablist" aria-label="Filter status validasi jurnal">
    <a
      href="{{ route('guru.dashboard', array_merge($baseFilterParams, ['status' => 'ALL'])) }}"
      class="status-tab-pill {{ $statusFilter === 'ALL' ? 'active' : '' }}"
    >
      <span>Semua</span>
      <span class="status-tab-count">{{ $stats['total'] }}</span>
    </a>
    <a
      href="{{ route('guru.dashboard', array_merge($baseFilterParams, ['status' => 'Menunggu_Guru'])) }}"
      class="status-tab-pill is-waiting {{ $statusFilter === 'Menunggu_Guru' ? 'active' : '' }}"
    >
      <span>Menunggu Validasi</span>
      <span class="status-tab-count">{{ $stats['waiting'] }}</span>
    </a>
    <a
      href="{{ route('guru.dashboard', array_merge($baseFilterParams, ['status' => 'Revisi_Guru'])) }}"
      class="status-tab-pill is-revision {{ $statusFilter === 'Revisi_Guru' ? 'active' : '' }}"
    >
      <span>Perlu Revisi</span>
      <span class="status-tab-count">{{ $stats['revision'] }}</span>
    </a>
    <a
      href="{{ route('guru.dashboard', array_merge($baseFilterParams, ['status' => 'Disetujui_Final'])) }}"
      class="status-tab-pill is-approved {{ $statusFilter === 'Disetujui_Final' ? 'active' : '' }}"
    >
      <span>Disetujui Final</span>
      <span class="status-tab-count">{{ $stats['approved'] }}</span>
    </a>
  </div>

  <div class="card-header">
    <h2 id="guru-list-heading">Daftar Jurnal Aktif Siswa</h2>
    <form method="GET" action="{{ route('guru.dashboard', [], false) }}" class="toolbar-form">
      <input type="hidden" name="status" value="{{ $statusFilter }}">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari nama siswa, NIS, atau uraian..."
        aria-label="Cari jurnal siswa"
      >
      <select name="student_id" aria-label="Filter berdasarkan siswa" onchange="this.form.submit()">
        <option value="ALL" {{ $selectedStudentId === 'ALL' ? 'selected' : '' }}>Semua Siswa Bimbingan</option>
        @foreach ($students as $stOption)
          <option value="{{ $stOption->id }}" {{ $selectedStudentId === (string) $stOption->id ? 'selected' : '' }}>
            {{ $stOption->nama }} ({{ $stOption->nomor_induk }})
          </option>
        @endforeach
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
  </div>

  <div class="journal-list">
    @forelse ($journals as $journal)
      @include('partials.journal-card', ['journal' => $journal, 'viewerRole' => 'GURU'])
    @empty
      <div class="empty-state">Tidak ada jurnal aktif yang cocok dengan filter status atau pencarian.</div>
    @endforelse
  </div>

  @include('partials.pagination', ['paginator' => $journals])
</section>
@endsection
