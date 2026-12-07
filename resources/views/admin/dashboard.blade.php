@extends('layouts.app')

@section('title', 'Dashboard Audit Admin — Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Audit Administrator')

@section('content')
<div class="page-header">
  <div>
    <h1>Dashboard Audit Administrator</h1>
    <p class="page-subtitle">Pemantauan penuh jurnal aktif, log riwayat revisi, dan arsip data terhapus (soft-delete).</p>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Jurnal Aktif</div>
    <div class="stat-value text-primary">{{ $stats['active'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Log Audit Revisi</div>
    <div class="stat-value text-warning">{{ $stats['revisions'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Arsip Terhapus (Soft-Delete)</div>
    <div class="stat-value text-danger">{{ $stats['deleted'] }}</div>
  </div>
</div>

<nav class="tabs" role="tablist" aria-label="Menu Dashboard Admin">
  <a
    href="{{ route('admin.dashboard', ['tab' => 'aktif', 'siswa_id' => $selectedSiswa]) }}"
    class="tab-btn {{ $activeTab === 'aktif' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'aktif' ? 'true' : 'false' }}"
  >
    Semua Jurnal Aktif
  </a>
  <a
    href="{{ route('admin.dashboard', ['tab' => 'revisi', 'siswa_id' => $selectedSiswa]) }}"
    class="tab-btn {{ $activeTab === 'revisi' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'revisi' ? 'true' : 'false' }}"
  >
    Log Riwayat Revisi
  </a>
  <a
    href="{{ route('admin.dashboard', ['tab' => 'terhapus', 'siswa_id' => $selectedSiswa]) }}"
    class="tab-btn {{ $activeTab === 'terhapus' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'terhapus' ? 'true' : 'false' }}"
  >
    Arsip Data Terhapus
  </a>
</nav>

@if ($activeTab === 'aktif')
  <section class="card">
    <div class="card-header">
      <h2>Semua Jurnal Aktif</h2>
      <form method="GET" action="{{ route('admin.dashboard', [], false) }}" class="toolbar-form">
        <input type="hidden" name="tab" value="aktif">
        <select name="siswa_id" aria-label="Filter siswa" onchange="this.form.submit()">
          <option value="ALL" {{ $selectedSiswa === 'ALL' ? 'selected' : '' }}>Semua Siswa</option>
          @foreach ($siswaList as $s)
            <option value="{{ $s->id }}" {{ $selectedSiswa === (string) $s->id ? 'selected' : '' }}>
              {{ $s->nama }} ({{ $s->nomor_induk }})
            </option>
          @endforeach
        </select>
        <select name="status" aria-label="Filter status" onchange="this.form.submit()">
          <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
          <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Guru</option>
          <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final</option>
          <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Revisi Guru</option>
        </select>
      </form>
    </div>
    <div class="journal-list">
      @forelse ($activeJournals as $journal)
        @include('partials.journal-card', ['journal' => $journal, 'viewerRole' => 'ADMIN'])
      @empty
        <div class="empty-state">Tidak ada jurnal aktif pada filter ini.</div>
      @endforelse
    </div>

    @if ($activeJournals)
      @include('partials.pagination', ['paginator' => $activeJournals])
    @endif
  </section>
@elseif ($activeTab === 'revisi')
  <section class="card">
    <div class="card-header">
      <h2>Log Riwayat Revisi (Audit Trail)</h2>
      <form method="GET" action="{{ route('admin.dashboard', [], false) }}" class="toolbar-form">
        <input type="hidden" name="tab" value="revisi">
        <select name="siswa_id" aria-label="Filter siswa log revisi" onchange="this.form.submit()">
          <option value="ALL" {{ $selectedSiswa === 'ALL' ? 'selected' : '' }}>Semua Siswa</option>
          @foreach ($siswaList as $s)
            <option value="{{ $s->id }}" {{ $selectedSiswa === (string) $s->id ? 'selected' : '' }}>
              {{ $s->nama }} ({{ $s->nomor_induk }})
            </option>
          @endforeach
        </select>
      </form>
    </div>
    <div class="audit-list">
      @forelse ($revisions as $revision)
        @include('partials.revision-card', ['revision' => $revision])
      @empty
        <div class="empty-state">Belum ada log perubahan revisi yang tercatat.</div>
      @endforelse
    </div>
  </section>
@else
  <section class="card">
    <div class="card-header">
      <h2>Arsip Data Terhapus (Soft-Delete)</h2>
      <form method="GET" action="{{ route('admin.dashboard', [], false) }}" class="toolbar-form">
        <input type="hidden" name="tab" value="terhapus">
        <select name="siswa_id" aria-label="Filter siswa arsip terhapus" onchange="this.form.submit()">
          <option value="ALL" {{ $selectedSiswa === 'ALL' ? 'selected' : '' }}>Semua Siswa</option>
          @foreach ($siswaList as $s)
            <option value="{{ $s->id }}" {{ $selectedSiswa === (string) $s->id ? 'selected' : '' }}>
              {{ $s->nama }} ({{ $s->nomor_induk }})
            </option>
          @endforeach
        </select>
      </form>
    </div>
    <div class="audit-list">
      @forelse ($deletedJournals as $journal)
        @include('partials.deleted-card', ['journal' => $journal])
      @empty
        <div class="empty-state">Tidak ada arsip jurnal terhapus.</div>
      @endforelse
    </div>
  </section>
@endif
@endsection
