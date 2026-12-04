<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Portal Jurnal PKL — SMK Prakarya Internasional Bandung')</title>
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
  @auth
    <header class="app-header no-print" role="banner">
      <div class="header-inner">
        <a href="{{ route('home') }}" class="brand">
          <div class="brand-badge" aria-hidden="true">PI</div>
          <div class="brand-text">
            <span class="brand-title">Portal Jurnal PKL</span>
            <span class="brand-subtitle">SMK Prakarya Internasional Bandung</span>
          </div>
        </a>
        <div class="header-user">
          <div class="user-meta">
            <span class="user-name">{{ auth()->user()->nama }}</span>
            <span class="user-role">{{ auth()->user()->role }} &bull; {{ auth()->user()->kelas }}</span>
          </div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
          </form>
        </div>
      </div>
    </header>
  @endauth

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

  @auth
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
            <button type="button" id="modal-cancel-btn" class="btn btn-outline">Batal</button>
            <button type="submit" id="modal-confirm-btn" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  @endauth

  <script src="{{ asset('js/portal.js') }}"></script>
</body>
</html>
