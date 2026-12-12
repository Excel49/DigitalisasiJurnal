@extends('layouts.app')

@php
  $isSinglePrint = !empty($selectedJournalId) && $journals->count() === 1;
@endphp

@section('title', ($isSinglePrint ? 'Cetak Jurnal Harian ' . $journals->first()->tanggal->format('d/m/Y') : 'Cetak Rekap Jurnal PKL') . ' | ' . $user->nama)
@section('breadcrumb', $isSinglePrint ? 'Cetak 1 Jurnal Harian' : 'Cetak Jurnal PKL')

@section('content')
<div class="print-toolbar-card card no-print">
  <div class="print-toolbar-top">
    <a href="{{ route('siswa.dashboard') }}" class="btn btn-outline btn-sm">&larr; Kembali ke Dashboard</a>

    <div class="print-toolbar-actions">
      @if ($allJournals->isNotEmpty())
        <a
          href="{{ route('siswa.journals.print', ['journal_id' => $allJournals->first()->id]) }}"
          class="btn {{ $selectedJournalId === $allJournals->first()->id ? 'btn-primary' : 'btn-outline-primary' }} btn-sm"
        >
          Cetak 1 Jurnal Terbaru ({{ $allJournals->first()->tanggal->format('d/m/Y') }})
        </a>
        <a
          href="{{ route('siswa.journals.print') }}"
          class="btn {{ empty($selectedJournalId) && $tanggalDari === '' && $tanggalSampai === '' ? 'btn-primary' : 'btn-outline' }} btn-sm"
        >
          Rekap Semua ({{ $allJournals->count() }} Jurnal)
        </a>
      @endif

      <button type="button" class="btn btn-success btn-sm" onclick="window.print()">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <polyline points="6 9 6 2 18 2 18 9"></polyline>
          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
          <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak Sekarang ({{ $journals->count() }} Jurnal)</span>
      </button>
    </div>
  </div>

  <form method="GET" action="{{ route('siswa.journals.print', [], false) }}" class="print-filter-bar">
    <div class="print-filter-item">
      <label for="print-journal-id">Pilih 1 Jurnal Tertentu:</label>
      <select id="print-journal-id" name="journal_id" onchange="if(this.value){document.getElementById('print-dari').value='';document.getElementById('print-sampai').value='';} this.form.submit();">
        <option value="">-- Tampilkan Semua / Sesuai Rentang Tanggal --</option>
        @foreach ($allJournals as $jOpt)
          <option value="{{ $jOpt->id }}" {{ (int) $selectedJournalId === (int) $jOpt->id ? 'selected' : '' }}>
            {{ $jOpt->tanggal->format('d/m/Y') }} ({{ $jOpt->jam_mulai }}–{{ $jOpt->jam_selesai }}, {{ $jOpt->current_activities->count() }} kegiatan, {{ $jOpt->status_label }})
          </option>
        @endforeach
      </select>
    </div>

    <div class="print-filter-item">
      <label for="print-dari">Dari Tanggal:</label>
      <input type="date" id="print-dari" name="tanggal_dari" value="{{ $tanggalDari }}">
    </div>

    <div class="print-filter-item">
      <label for="print-sampai">Sampai Tanggal:</label>
      <input type="date" id="print-sampai" name="tanggal_sampai" value="{{ $tanggalSampai }}">
    </div>

    <div class="print-filter-btns">
      <button type="submit" class="btn btn-primary btn-sm" onclick="document.getElementById('print-journal-id').value='';">Terapkan Tanggal</button>
      @if (!empty($selectedJournalId) || $tanggalDari !== '' || $tanggalSampai !== '')
        <a href="{{ route('siswa.journals.print') }}" class="btn btn-outline btn-sm">Reset</a>
      @endif
    </div>
  </form>
</div>

<section class="print-sheet">
  <div class="print-letterhead">
    <img src="{{ asset('images/logo-smkpi.png') }}" alt="Logo SMK PI" width="64" height="64" class="print-school-logo">
    <div class="print-letterhead-text">
      <div class="print-school-name">SMK PRAKARYA INTERNASIONAL BANDUNG</div>
      <div class="print-doc-title">
        {{ $isSinglePrint ? 'LEMBAR JURNAL KEGIATAN HARIAN PRAKTIK KERJA LAPANGAN (PKL)' : 'REKAPITULASI JURNAL KEGIATAN PRAKTIK KERJA LAPANGAN (PKL)' }}
      </div>
      <div class="print-school-addr">Jl. Inhoftank No. 46-146, Pelindung Hewan, Kec. Astanaanyar, Kota Bandung</div>
    </div>
  </div>

  <div class="print-meta">
    <div><strong>Nama Siswa:</strong> {{ $user->nama }}</div>
    <div><strong>Nomor Induk:</strong> {{ $user->nomor_induk }}</div>
    <div><strong>Kelas:</strong> {{ $user->kelas }}</div>
    <div><strong>Perusahaan PKL:</strong> {{ $user->perusahaan }}</div>
  </div>

  <table class="print-table">
    <thead>
      <tr>
        <th style="width: 4%;">No</th>
        <th style="width: 11%;">Tanggal</th>
        <th style="width: 48%;">Rincian Kegiatan &amp; Foto Dokumentasi</th>
        <th style="width: 20%;">Pengesahan Pemdis</th>
        <th style="width: 17%;">Validasi Guru</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($journals as $idx => $journal)
        <tr>
          <td style="text-align: center;">{{ $idx + 1 }}</td>
          <td>
            <div><strong>{{ $journal->tanggal->format('d/m/Y') }}</strong></div>
            <div>{{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }}</div>
            <div style="font-size: 7.5pt;">({{ $journal->current_activities->count() }} kegiatan)</div>
          </td>
          <td>
            @foreach ($journal->current_activities as $act)
              <div class="print-act-item">
                <div>
                  <div>
                    <strong>#{{ $act->urutan }} [{{ $act->jam_mulai }}&ndash;{{ $act->jam_selesai }}] {{ $act->kategori }}</strong>
                  </div>
                  <div class="preserve-lines" style="margin-top: 2px;"><em>Uraian Kegiatan:</em> {{ $act->uraian }}</div>
                  @if ($act->kendala)
                    <div class="preserve-lines" style="margin-top: 2px;"><em>Kendala:</em> {{ $act->kendala }}</div>
                  @endif
                </div>
                <div class="print-act-photos">
                  @foreach ($act->photo_items as $pIdx => $p)
                    <img class="print-act-photo" src="{{ $p['url'] }}" alt="Foto #{{ $pIdx + 1 }} Kegiatan #{{ $act->urutan }}" width="120" height="80">
                  @endforeach
                </div>
              </div>
            @endforeach
          </td>
          <td class="print-sig-cell">
            <img class="print-sig-img" src="{{ $journal->signature_url }}" alt="TTD Pemdis" width="140" height="63">
            <div><strong>{{ $journal->pemdis_name }}</strong></div>
            <div style="font-size: 7.5pt;">{{ $journal->signed_at->format('d/m/Y H:i') }}</div>
          </td>
          <td>
            <div><strong>{{ $journal->status_label }}</strong></div>
            @if ($journal->status === 'Disetujui_Final')
              <div>{{ $journal->guru_approved_by }}</div>
              <div>{{ $journal->guru_approved_at ? $journal->guru_approved_at->format('d/m/Y H:i') : '' }}</div>
            @elseif ($journal->guru_note)
              <div>Catatan: {{ $journal->guru_note }}</div>
            @endif
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" style="text-align: center;">Belum ada data jurnal aktif yang cocok dengan pilihan cetak.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div class="print-footer-sign">
    <div class="print-sign-col">
      <div>Mengetahui,<br>Pembimbing Perusahaan (Pemdis)</div>
      <div class="print-sign-space"></div>
      <div>( ___________________________ )</div>
    </div>
    <div class="print-sign-col">
      <div>Bandung, {{ now()->format('d/m/Y') }}<br>Guru Pembimbing PKL</div>
      <div class="print-sign-space"></div>
      <div>( ___________________________ )</div>
    </div>
  </div>
</section>
@endsection
