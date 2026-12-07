<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Portal Jurnal PKL — SMK Prakarya Internasional Bandung')</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-smkpi.png') }}">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ @filemtime(public_path('css/portal.css')) ?: 1 }}">
</head>
<body>
  @auth
    @php
      /** @var \App\Models\User $authUser */
      $authUser = auth()->user();
      $avatarUrl = $authUser->profilePhotoUrl();
    @endphp

    <div id="app-shell" class="app-shell">
      <div id="sidebar-backdrop" class="sidebar-backdrop hidden no-print" aria-hidden="true"></div>

      <!-- SIDEBAR NAVIGASI KIRI -->
      <aside id="app-sidebar" class="app-sidebar no-print" aria-label="Navigasi Utama">
        <div class="sidebar-brand-bar">
          <a href="{{ route('home') }}" class="brand">
            <div class="brand-badge">
              <img src="{{ asset('images/logo-smkpi.png') }}" alt="Logo SMK Prakarya Internasional Bandung">
            </div>
            <div class="brand-text">
              <span class="brand-title">Jurnal PKL</span>
              <span class="brand-subtitle">SMK PI Bandung</span>
            </div>
          </a>
          <button type="button" id="sidebar-close-mobile" class="sidebar-close-btn" aria-label="Tutup menu navigasi">
            &times;
          </button>
        </div>

        <div class="sidebar-nav-scroll">
          @if ($authUser->isSiswa())
            <div class="sidebar-section-label">MENU SISWA PKL</div>
            <nav class="sidebar-nav">
              <a
                href="{{ route('siswa.dashboard') }}"
                class="sidebar-link {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                  <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                  <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                  <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span>Dashboard</span>
              </a>

              <a
                href="{{ route('siswa.journals.create') }}"
                class="sidebar-link {{ request()->routeIs('siswa.journals.create') ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M12 20h9"></path>
                  <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"></path>
                </svg>
                <span>Input Jurnal</span>
              </a>

              <a
                href="{{ route('siswa.journals.history') }}"
                class="sidebar-link {{ request()->routeIs('siswa.journals.history', 'siswa.journals.show') ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="8" y1="13" x2="16" y2="13"></line>
                  <line x1="8" y1="17" x2="13" y2="17"></line>
                </svg>
                <span>Riwayat Jurnal</span>
              </a>

              <a
                href="{{ route('siswa.journals.print') }}"
                class="sidebar-link {{ request()->routeIs('siswa.journals.print') ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="6 9 6 2 18 2 18 9"></polyline>
                  <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                  <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span>Cetak Rekap</span>
              </a>
            </nav>
          @elseif ($authUser->isGuru())
            <div class="sidebar-section-label">VALIDASI PEMBIMBING</div>
            <nav class="sidebar-nav">
              <a
                href="{{ route('guru.dashboard') }}"
                class="sidebar-link {{ request()->routeIs('guru.dashboard') && request('status', 'ALL') === 'ALL' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                  <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                  <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                  <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span>Dashboard &amp; Siswa</span>
              </a>

              <a
                href="{{ route('guru.dashboard') }}#daftar-siswa-bimbingan"
                class="sidebar-link {{ request()->routeIs('guru.students.*') ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Siswa Bimbingan</span>
              </a>

              <a
                href="{{ route('guru.dashboard', ['status' => 'Menunggu_Guru']) }}#daftar-jurnal-siswa"
                class="sidebar-link {{ request()->routeIs('guru.dashboard') && request('status') === 'Menunggu_Guru' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <circle cx="12" cy="12" r="9"></circle>
                  <polyline points="12 7 12 12 15 15"></polyline>
                </svg>
                <span>Menunggu Validasi</span>
              </a>

              <a
                href="{{ route('guru.dashboard', ['status' => 'Revisi_Guru']) }}#daftar-jurnal-siswa"
                class="sidebar-link {{ request()->routeIs('guru.dashboard') && request('status') === 'Revisi_Guru' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M12 9v4"></path>
                  <path d="M12 17h.01"></path>
                  <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                </svg>
                <span>Perlu Revisi</span>
              </a>

              <a
                href="{{ route('guru.dashboard', ['status' => 'Disetujui_Final']) }}#daftar-jurnal-siswa"
                class="sidebar-link {{ request()->routeIs('guru.dashboard') && request('status') === 'Disetujui_Final' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span>Disetujui Final</span>
              </a>
            </nav>

            <div class="sidebar-section-label">UNDUH REKAP KESELURUHAN</div>
            <nav class="sidebar-nav">
              <a href="{{ route('guru.export.pdf') }}" class="sidebar-link">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <path d="M12 18v-6"></path>
                  <polyline points="9 15 12 18 15 15"></polyline>
                </svg>
                <span>Rekap PDF Keseluruhan</span>
              </a>
              <a href="{{ route('guru.export.excel') }}" class="sidebar-link">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                  <path d="M3 9h18"></path>
                  <path d="M3 15h18"></path>
                  <path d="M9 3v18"></path>
                </svg>
                <span>Rekap Excel Keseluruhan</span>
              </a>
            </nav>
          @elseif ($authUser->isAdmin())
            <div class="sidebar-section-label">AUDIT ADMINISTRATOR</div>
            <nav class="sidebar-nav">
              <a
                href="{{ route('admin.dashboard', ['tab' => 'aktif']) }}"
                class="sidebar-link {{ request()->routeIs('admin.dashboard') && request('tab', 'aktif') === 'aktif' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                  <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                  <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                  <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span>Semua Jurnal Aktif</span>
              </a>

              <a
                href="{{ route('admin.dashboard', ['tab' => 'revisi']) }}"
                class="sidebar-link {{ request()->routeIs('admin.dashboard') && request('tab') === 'revisi' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="1 4 1 10 7 10"></polyline>
                  <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                </svg>
                <span>Log Riwayat Revisi</span>
              </a>

              <a
                href="{{ route('admin.dashboard', ['tab' => 'terhapus']) }}"
                class="sidebar-link {{ request()->routeIs('admin.dashboard') && request('tab') === 'terhapus' ? 'active' : '' }}"
              >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="3 6 5 6 21 6"></polyline>
                  <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                  <path d="M10 11v6"></path>
                  <path d="M14 11v6"></path>
                </svg>
                <span>Arsip Terhapus</span>
              </a>
            </nav>
          @endif

          <div class="sidebar-section-label">PENGATURAN AKUN</div>
          <nav class="sidebar-nav">
            <a
              href="{{ route('profile.edit') }}"
              class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"
            >
              <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M20 21a8 8 0 0 0-16 0"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              <span>Profil Saya</span>
            </a>
          </nav>
        </div>
      </aside>

      <!-- AREA UTAMA KANAN (TOPBAR + KONTEN + FOOTER) -->
      <div class="app-workspace">
        <header class="app-topbar no-print" role="banner">
          <div class="topbar-left">
            <button
              type="button"
              id="burger-toggle-btn"
              class="burger-btn"
              aria-label="Buka atau sembunyikan menu samping"
              aria-controls="app-sidebar"
              aria-expanded="true"
            >
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
              </svg>
            </button>

            <div class="topbar-context">
              <span class="topbar-school">SMK Prakarya Internasional Bandung</span>
              <span class="topbar-sep" aria-hidden="true">&bull;</span>
              <span class="topbar-section-name">@yield('breadcrumb', 'Portal Jurnal PKL')</span>
            </div>
          </div>

          <!-- PROFIL DI KANAN ATAS -->
          <div class="topbar-profile-wrap">
            <button
              type="button"
              id="profile-menu-btn"
              class="profile-trigger"
              aria-haspopup="true"
              aria-expanded="false"
              aria-controls="profile-dropdown"
            >
              <div class="profile-trigger-meta">
                <span class="profile-trigger-name">{{ $authUser->nama }}</span>
                <span class="profile-trigger-role">{{ $authUser->roleLabel() }} &bull; {{ $authUser->kelas }}</span>
              </div>

              <div class="avatar-circle">
                @if ($avatarUrl)
                  <img src="{{ $avatarUrl }}" alt="Foto profil {{ $authUser->nama }}">
                @else
                  <span>{{ $authUser->initials() }}</span>
                @endif
              </div>
            </button>

            <div id="profile-dropdown" class="profile-dropdown hidden" role="menu">
              <div class="profile-dropdown-header">
                <div class="profile-dropdown-name">{{ $authUser->nama }}</div>
                <div class="profile-dropdown-sub">{{ $authUser->nomor_induk }} &bull; {{ $authUser->roleLabel() }}</div>
                <div class="profile-dropdown-contact">
                  <div>{{ $authUser->email ?? 'Email belum diatur' }}</div>
                  <div>{{ $authUser->no_telepon ?? 'No. telepon belum diatur' }}</div>
                </div>
              </div>

              <div class="profile-dropdown-body">
                <a href="{{ route('profile.edit') }}" class="profile-dropdown-item" role="menuitem">
                  <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20 21a8 8 0 0 0-16 0"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                  <span>Edit Profil &amp; Kata Sandi</span>
                </a>

                <form method="POST" action="{{ route('logout', [], false) }}" class="profile-logout-form">
                  @csrf
                  <button type="submit" class="profile-dropdown-item is-danger" role="menuitem">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                      <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                      <polyline points="16 17 21 12 16 7"></polyline>
                      <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Keluar Sistem</span>
                  </button>
                </form>
              </div>
            </div>
          </div>
        </header>

        <main class="app-main" role="main">
          @if (session('status_message'))
            <div class="alert alert-success no-print" role="status">
              {{ session('status_message') }}
            </div>
          @endif

          @if (session('error_message'))
            <div class="alert alert-error no-print" role="alert">
              {{ session('error_message') }}
            </div>
          @endif

          @if ($errors->any())
            <div class="alert alert-error no-print" role="alert">
              <strong>Mohon periksa kembali isian Anda:</strong>
              <ul>
                @foreach ($errors->all() as $err)
                  <li>{{ $err }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          @yield('content')
        </main>

        <footer class="app-footer no-print">
          <span>&copy; {{ date('Y') }} <strong>Portal Jurnal PKL &mdash; SMK Prakarya Internasional Bandung</strong>. Seluruh hak cipta dilindungi.</span>
        </footer>
      </div>

      <!-- BOTTOM NAVIGATION BAR KHUSUS MOBILE -->
      <nav class="mobile-bottom-nav no-print" aria-label="Navigasi Cepat Mobile">
        @if ($authUser->isSiswa())
          <a href="{{ route('siswa.dashboard') }}" class="mobile-nav-item {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
            </svg>
            <span>Dashboard</span>
          </a>
          <a href="{{ route('siswa.journals.create') }}" class="mobile-nav-item {{ request()->routeIs('siswa.journals.create') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="9"></circle>
              <line x1="12" y1="8" x2="12" y2="16"></line>
              <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            <span>Input</span>
          </a>
          <a href="{{ route('siswa.journals.history') }}" class="mobile-nav-item {{ request()->routeIs('siswa.journals.history', 'siswa.journals.show') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="8" y1="13" x2="16" y2="13"></line>
              <line x1="8" y1="17" x2="13" y2="17"></line>
            </svg>
            <span>Riwayat</span>
          </a>
        @elseif ($authUser->isGuru())
          <a href="{{ route('guru.dashboard') }}" class="mobile-nav-item {{ request()->routeIs('guru.dashboard') && request('status', 'ALL') === 'ALL' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
            </svg>
            <span>Semua</span>
          </a>
          <a href="{{ route('guru.dashboard', ['status' => 'Menunggu_Guru']) }}" class="mobile-nav-item {{ request()->routeIs('guru.dashboard') && request('status') === 'Menunggu_Guru' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="9"></circle>
              <polyline points="12 7 12 12 15 15"></polyline>
            </svg>
            <span>Menunggu</span>
          </a>
          <a href="{{ route('guru.dashboard', ['status' => 'Revisi_Guru']) }}" class="mobile-nav-item {{ request()->routeIs('guru.dashboard') && request('status') === 'Revisi_Guru' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M12 9v4"></path>
              <path d="M12 17h.01"></path>
              <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
            </svg>
            <span>Revisi</span>
          </a>
        @elseif ($authUser->isAdmin())
          <a href="{{ route('admin.dashboard', ['tab' => 'aktif']) }}" class="mobile-nav-item {{ request()->routeIs('admin.dashboard') && request('tab', 'aktif') === 'aktif' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
            </svg>
            <span>Aktif</span>
          </a>
          <a href="{{ route('admin.dashboard', ['tab' => 'revisi']) }}" class="mobile-nav-item {{ request()->routeIs('admin.dashboard') && request('tab') === 'revisi' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <polyline points="1 4 1 10 7 10"></polyline>
              <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
            </svg>
            <span>Revisi</span>
          </a>
          <a href="{{ route('admin.dashboard', ['tab' => 'terhapus']) }}" class="mobile-nav-item {{ request()->routeIs('admin.dashboard') && request('tab') === 'terhapus' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <polyline points="3 6 5 6 21 6"></polyline>
              <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
            </svg>
            <span>Arsip</span>
          </a>
        @endif

        <a href="{{ route('profile.edit') }}" class="mobile-nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M20 21a8 8 0 0 0-16 0"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span>Profil</span>
        </a>
      </nav>
    </div>

    <!-- Modal Aksi Global -->
    <div id="app-modal" class="modal-backdrop hidden no-print" role="dialog" aria-modal="true" aria-labelledby="modal-title">
      <div class="modal-box">
        <div class="modal-header">
          <h3 id="modal-title">Konfirmasi</h3>
          <button type="button" id="modal-close-x" class="btn-icon" aria-label="Tutup dialog">&times;</button>
        </div>
        <form id="modal-action-form" method="POST" action="">
          @csrf
          <input type="hidden" name="_method" id="modal-method" value="PATCH">
          <div class="modal-body">
            <p id="modal-desc"></p>
            <div id="modal-error" class="alert alert-error hidden" role="alert"></div>
            <div id="modal-note-group" class="form-group">
              <label id="modal-note-label" for="modal-note-input">Catatan</label>
              <textarea id="modal-note-input" name="reason" rows="3"></textarea>
            </div>
            <div id="modal-sig-wrap" class="hidden">
              <img id="modal-sig-img" class="modal-sig-preview" src="" alt="Pratinjau Tanda Tangan Pemdis">
            </div>
          </div>
          <div id="modal-footer" class="modal-footer">
            <a id="modal-download-btn" href="#" class="btn btn-primary hidden">Unduh Foto</a>
            <button type="button" id="modal-cancel-btn" class="btn btn-outline">Tutup</button>
            <button type="submit" id="modal-confirm-btn" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  @else
    <main class="guest-main" role="main">
      @if (session('status_message'))
        <div class="guest-alert-wrap">
          <div class="alert alert-success" role="status">
            {{ session('status_message') }}
          </div>
        </div>
      @endif

      @if (session('error_message'))
        <div class="guest-alert-wrap">
          <div class="alert alert-error" role="alert">
            {{ session('error_message') }}
          </div>
        </div>
      @endif

      @if ($errors->any())
        <div class="guest-alert-wrap">
          <div class="alert alert-error" role="alert">
            <strong>Mohon periksa kembali isian Anda:</strong>
            <ul>
              @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @yield('content')
    </main>
  @endauth

  <script src="{{ asset('js/portal.js') }}?v={{ @filemtime(public_path('js/portal.js')) ?: 1 }}"></script>
</body>
</html>
