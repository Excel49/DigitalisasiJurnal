@extends('layouts.app')

@section('title', 'Validasi Jurnal Siswa — Portal Jurnal PKL SMK PI')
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
    <div class="stat-label">Siswa Bimbingan</div>
    <div class="stat-value text-primary">{{ $stats['students'] }}</div>
  </a>
  <div class="stat-card">
    <div class="stat-label">Total Jurnal Aktif</div>
    <div class="stat-value text-primary">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Menunggu Validasi</div>
    <div class="stat-value text-warning">{{ $stats['waiting'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Perlu Revisi</div>
    <div class="stat-value text-danger">{{ $stats['revision'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Disetujui Final</div>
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
