@extends('layouts.app')

@section('title', 'Kelola Pengguna & Penempatan | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Kelola Pengguna')

@section('content')
<div class="page-header">
  <div>
    <h1>Kelola Pengguna &amp; Penempatan PKL</h1>
    <p class="page-subtitle">Manajemen akun Siswa PKL, Guru Pembimbing, penugasan pembimbing, serta impor data massal per angkatan.</p>
  </div>

  <div class="page-actions export-actions-group">
    <a href="{{ route('admin.users.template-csv') }}" class="btn btn-outline btn-sm">
      Unduh Template CSV
    </a>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
      + Tambah Pengguna
    </a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Total Akun Terdaftar</div>
      <div class="stat-icon-box" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="9" cy="7" r="4"></circle>
        </svg>
      </div>
    </div>
    <div class="stat-value text-primary">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Siswa PKL</div>
      <div class="stat-icon-box" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
          <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
        </svg>
      </div>
    </div>
    <div class="stat-value text-primary">{{ $stats['siswa'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Guru Pembimbing</div>
      <div class="stat-icon-box is-status-success" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </div>
    </div>
    <div class="stat-value text-success">{{ $stats['guru'] }}</div>
  </div>
  <a href="{{ route('admin.users.index', ['role' => 'UNASSIGNED']) }}" class="stat-card stat-card-link {{ $stats['unassigned'] > 0 ? 'is-focal-danger' : '' }}">
    <div class="stat-card-top">
      <div class="stat-label">Siswa Belum Ada Pembimbing</div>
      <div class="stat-icon-box {{ $stats['unassigned'] > 0 ? 'is-status-danger' : 'is-status-success' }}" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
      </div>
    </div>
    <div class="stat-value {{ $stats['unassigned'] > 0 ? 'text-danger' : 'text-success' }}">{{ $stats['unassigned'] }}</div>
  </a>
</div>

<!-- PANEL IMPOR MASSAL CSV -->
<section class="card" aria-labelledby="csv-import-heading">
  <div class="card-header">
    <div>
      <h2 id="csv-import-heading">Impor Massal Siswa &amp; Guru (CSV Excel)</h2>
      <p class="section-helper-text">Unggah berkas CSV sesuai template untuk menambah atau memperbarui akun siswa beserta penempatan perusahaan dan NIP Guru Pembimbing sekaligus.</p>
    </div>
  </div>
  <form method="POST" action="{{ route('admin.users.import', [], false) }}" enctype="multipart/form-data" class="csv-import-form">
    @csrf
    <input type="file" name="csv_file" accept=".csv,.txt" required aria-label="Pilih berkas CSV pengguna">
    <button type="submit" class="btn btn-export-excel btn-sm">Impor Data CSV</button>
  </form>
</section>

<!-- TABEL DAFTAR PENGGUNA -->
<section class="card" aria-labelledby="users-table-heading">
  <div class="card-header">
    <h2 id="users-table-heading">Daftar Pengguna Sistem</h2>
    <form method="GET" action="{{ route('admin.users.index', [], false) }}" class="toolbar-form">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari NIS/NIP, nama, kelas, atau perusahaan..."
        aria-label="Cari pengguna"
      >
      <select name="role" aria-label="Filter peran pengguna" onchange="this.form.submit()">
        <option value="ALL" {{ $roleFilter === 'ALL' ? 'selected' : '' }}>Semua Peran</option>
        <option value="SISWA" {{ $roleFilter === 'SISWA' ? 'selected' : '' }}>Siswa PKL</option>
        <option value="GURU" {{ $roleFilter === 'GURU' ? 'selected' : '' }}>Guru Pembimbing</option>
        <option value="ADMIN" {{ $roleFilter === 'ADMIN' ? 'selected' : '' }}>Administrator</option>
        <option value="UNASSIGNED" {{ $roleFilter === 'UNASSIGNED' ? 'selected' : '' }}>Siswa Tanpa Pembimbing</option>
      </select>
      <select name="status" aria-label="Filter status akun" onchange="this.form.submit()">
        <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
        <option value="ACTIVE" {{ $statusFilter === 'ACTIVE' ? 'selected' : '' }}>Aktif</option>
        <option value="INACTIVE" {{ $statusFilter === 'INACTIVE' ? 'selected' : '' }}>Nonaktif</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
  </div>

  @if ($users->isEmpty())
    <div class="empty-state">Tidak ada pengguna yang cocok dengan filter pencarian.</div>
  @else
    <div class="student-table-wrap">
      <table class="student-rows-table">
        <thead>
          <tr>
            <th>ID / Nomor Induk</th>
            <th>Nama Pengguna</th>
            <th>Peran</th>
            <th>Kelas &amp; Tempat PKL</th>
            <th>Guru Pembimbing</th>
            <th>Status</th>
            <th style="text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($users as $u)
            <tr>
              <td data-label="Nomor Induk">
                <span class="student-id-code">{{ $u->nomor_induk }}</span>
              </td>
              <td data-label="Nama">
                <div class="student-row-name">{{ $u->nama }}</div>
                @if ($u->email || $u->no_telepon)
                  <div class="small-muted">{{ $u->email ?? '-' }} &bull; {{ $u->no_telepon ?? '-' }}</div>
                @endif
              </td>
              <td data-label="Peran">
                @if ($u->isAdmin())
                  <span class="badge badge-muted">ADMIN</span>
                @elseif ($u->isGuru())
                  <span class="badge badge-approved">GURU</span>
                @else
                  <span class="badge badge-info">SISWA</span>
                @endif
              </td>
              <td data-label="Kelas & Instansi">
                <div><strong>{{ $u->kelas }}</strong></div>
                <div class="small-muted">{{ $u->perusahaan ?: '-' }}</div>
              </td>
              <td data-label="Guru Pembimbing">
                @if ($u->isSiswa())
                  @if ($u->guruPembimbing)
                    <span>{{ $u->guruPembimbing->nama }}</span>
                  @else
                    <span class="badge badge-waiting">Belum Ditugaskan</span>
                  @endif
                @else
                  <span class="small-muted">-</span>
                @endif
              </td>
              <td data-label="Status">
                @if ($u->is_active)
                  <span class="badge badge-approved">Aktif</span>
                @else
                  <span class="badge badge-revision">Nonaktif</span>
                @endif
              </td>
              <td class="col-action" data-label="Aksi">
                <div class="row-export-btns">
                  <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-primary btn-sm">Edit</a>
                  @if (auth()->id() !== $u->id)
                    <form method="POST" action="{{ route('admin.users.toggle-status', array_merge(['managedUser' => $u->id], request()->only(['role', 'status', 'search'])), false) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn {{ $u->is_active ? 'btn-outline' : 'btn-success' }} btn-sm">
                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $users])
  @endif
</section>
@endsection
