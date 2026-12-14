@extends('layouts.app')

@section('title', 'Riwayat Jurnal | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Riwayat Jurnal')

@section('content')
<div class="page-header">
  <div>
    <h1>Riwayat Jurnal PKL</h1>
    <p class="page-subtitle">
      Pilih tanggal jurnal harian di bawah ini untuk melihat seluruh rincian kegiatan dan mengunduh foto dokumentasi.
    </p>
  </div>
  <div class="page-actions">
    <a href="{{ route('siswa.journals.print') }}" class="btn btn-outline hide-on-mobile">
      Cetak Rekap
    </a>
    <a href="{{ route('siswa.journals.create') }}" class="btn btn-primary">
      + Input Jurnal Baru
    </a>
  </div>
</div>

<nav class="tabs" role="tablist" aria-label="Kategori Riwayat Jurnal">
  <a
    href="{{ route('siswa.journals.history', ['tab' => 'aktif']) }}"
    class="tab-btn {{ $activeTab === 'aktif' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'aktif' ? 'true' : 'false' }}"
  >
    Jurnal Harian ({{ $counts['aktif'] }})
  </a>
  <a
    href="{{ route('siswa.journals.history', ['tab' => 'revisi']) }}"
    class="tab-btn {{ $activeTab === 'revisi' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'revisi' ? 'true' : 'false' }}"
  >
    Log Riwayat Edit ({{ $counts['revisi'] }})
  </a>
  <a
    href="{{ route('siswa.journals.history', ['tab' => 'terhapus']) }}"
    class="tab-btn {{ $activeTab === 'terhapus' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'terhapus' ? 'true' : 'false' }}"
  >
    Arsip Terhapus ({{ $counts['terhapus'] }})
  </a>
</nav>

@if ($activeTab === 'aktif')
  <section class="card" aria-labelledby="siswa-list-heading">
    <div class="card-header">
      <h2 id="siswa-list-heading">Daftar Jurnal Harian Saya</h2>
      <form method="GET" action="{{ route('siswa.journals.history', [], false) }}" class="toolbar-form">
        <input type="hidden" name="tab" value="aktif">
        <select name="status" aria-label="Filter status jurnal" onchange="this.form.submit()">
          <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
          <option value="Draft" {{ $statusFilter === 'Draft' ? 'selected' : '' }}>Draft (Belum Dikirim)</option>
          <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Guru</option>
          <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final</option>
          <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Revisi Guru</option>
        </select>
      </form>
    </div>

    <div class="daily-journal-list">
      @forelse ($activeJournals as $journal)
        @include('partials.daily-journal-row', ['journal' => $journal])
      @empty
        <div class="empty-state">Belum ada jurnal harian pada filter ini.</div>
      @endforelse
    </div>

    @include('partials.pagination', ['paginator' => $activeJournals])
  </section>
@elseif ($activeTab === 'revisi')
  <section class="card" aria-labelledby="siswa-rev-heading">
    <div class="card-header">
      <h2 id="siswa-rev-heading">Riwayat Perubahan (Edit) Jurnal Saya</h2>
    </div>
    <div class="audit-list">
      @forelse ($revisions as $revision)
        @include('partials.revision-card', ['revision' => $revision])
      @empty
        <div class="empty-state">Belum ada riwayat perubahan (edit) jurnal.</div>
      @endforelse
    </div>
  </section>
@else
  <section class="card" aria-labelledby="siswa-del-heading">
    <div class="card-header">
      <h2 id="siswa-del-heading">Arsip Jurnal Terhapus Saya</h2>
    </div>
    <div class="audit-list">
      @forelse ($deletedJournals as $journal)
        @include('partials.deleted-card', ['journal' => $journal, 'showDetailLink' => true])
      @empty
        <div class="empty-state">Tidak ada arsip jurnal terhapus.</div>
      @endforelse
    </div>
  </section>
@endif
@endsection
