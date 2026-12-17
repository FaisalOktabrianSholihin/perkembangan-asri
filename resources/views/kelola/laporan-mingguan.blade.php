<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Laporan Mingguan ASRI</title>
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="stylesheet" href="{{ asset('css/kelola.css') }}">
</head>
<body>
@php
  $s = $timeline['summary'];
  $fmt = fn ($n) => number_format((float) $n, 1, ',', '.');
  $sign = fn ($n) => ($n > 0 ? '+' : '').number_format((float) $n, 1, ',', '.');
  $stCls = ['Sering Digunakan' => 'ok', 'Digunakan' => 'ok', 'Jarang Digunakan' => 'rare', 'Tidak Digunakan' => 'no', 'Butuh Update' => 'up', 'Dinonaktifkan' => 'off', 'Baru' => 'new', 'Dihapus' => 'del'];
@endphp
@include('partials.kelola-nav', ['active' => 'laporan', 'subtitle' => 'Laporan Mingguan & Audit Modul'])

<main class="shell">
  @if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif

  @if($errors->any())
    <div class="alert alert-error" role="alert">
      <strong>Periksa kembali input Anda:</strong>
      <ul style="margin:6px 0 0 18px">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <section class="kpi-strip" aria-label="Ringkasan progres">
    <div class="kpi-box">
      <small>Data Awal{{ $s['base_date'] ? ' · '.$s['base_date'] : '' }}</small>
      <strong>{{ $fmt($s['base_pct']) }}%</strong>
    </div>
    <div class="kpi-box ok">
      <small>Kondisi Terkini</small>
      <strong>{{ $fmt($s['now_pct']) }}% <span class="subpct">{{ $s['now_used'] }}/{{ $s['now_total'] }}</span></strong>
    </div>
    <div class="kpi-box {{ $s['delta'] >= 0 ? 'ok' : 'no' }}">
      <small>Kenaikan sejak Data Awal</small>
      <strong>{{ $sign($s['delta']) }} poin</strong>
    </div>
    <div class="kpi-box up">
      <small>Laporan Mingguan</small>
      <strong>{{ $s['report_count'] }} <span class="subpct" style="color:var(--mut)">{{ $s['updated_modules'] }} perubahan modul</span></strong>
    </div>
  </section>

  <nav class="ptabs" role="tablist">
    <button type="button" class="ptab is-active" data-tab="audit">① Audit &amp; Buat Laporan</button>
    <button type="button" class="ptab" data-tab="grafik">② Grafik &amp; Riwayat Laporan <span class="ptab-count">{{ $s['report_count'] }}</span></button>
    <button type="button" class="ptab" data-tab="log">③ Riwayat Perubahan Modul <span class="ptab-count">{{ count($logs) }}</span></button>
  </nav>

  {{-- ================= TAB 1: AUDIT & BUAT LAPORAN ================= --}}
  <form method="POST" action="{{ route('kelola.reports.store') }}" enctype="multipart/form-data" id="report-form" class="tabpane" data-pane="audit">
    @csrf

    <section class="content-panel step">
      <div class="step-head"><span class="step-no">1</span><div><h2>Informasi Rapat</h2><p class="panel-sub">Tanggal ini dipakai sebagai tanggal semua perubahan status di laporan ini.</p></div></div>
      <div class="info-grid">
        <div class="field">
          <label for="report_date">Tanggal Rapat / Audit</label>
          <input type="date" id="report_date" name="report_date" value="{{ old('report_date', now('Asia/Jakarta')->toDateString()) }}" required>
        </div>
        <div class="field">
          <label for="title">Judul Laporan</label>
          <input id="title" name="title" value="{{ old('title', 'Rapat Evaluasi ASRI Minggu ke-'.($s['report_count'] + 1)) }}" required maxlength="255">
        </div>
        <div class="field">
          <label for="minutes">File Risalah Rapat</label>
          <input type="file" id="minutes" name="minutes" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
          <small class="rp-hint">PDF / Word / foto, maks. 10 MB</small>
        </div>
        <div class="field info-span">
          <label for="summary">Ringkasan / Hasil Rapat (opsional)</label>
          <textarea id="summary" name="summary" rows="2" placeholder="Poin-poin penting dari risalah rapat">{{ old('summary') }}</textarea>
        </div>
      </div>
    </section>

    <section class="content-panel step">
      <div class="step-head">
        <span class="step-no">2</span>
        <div><h2>Audit Modul per Divisi</h2><p class="panel-sub">Pilih divisi, lalu ubah status modul langsung di tabel (baris kuning). Status <b>Dinonaktifkan</b> = modul tetap tercatat tapi tidak ikut dihitung; klik 🗑 untuk menghapus permanen (baris merah). Keduanya membuat persentase otomatis menyesuaikan. Bisa pindah divisi, perubahan tidak hilang.</p></div>
      </div>

      <div class="audit">
        <aside class="audit-divs" id="audit-divs" aria-label="Daftar divisi"></aside>

        <div class="audit-main">
          <div class="audit-head" id="audit-head"></div>

          <div class="audit-tools">
            <input type="search" id="audit-search" placeholder="Cari menu / nama modul…">
            <select id="audit-filter">
              <option value="">Semua status</option>
              @foreach($statuses as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach
              <option value="__changed">Hanya yang diubah</option>
              <option value="__deleted">Hanya yang akan dihapus</option>
            </select>
            <div class="bulk">
              <span>Ubah semua yang tampil ke</span>
              <select id="bulk-status">@foreach($statuses as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach</select>
              <button type="button" class="kbtn kbtn-outline kbtn-sm" id="bulk-apply">Terapkan</button>
            </div>
          </div>

          <div class="table-wrap audit-table">
            <table class="mod-table">
              <thead><tr><th style="width:16%">Menu</th><th>Modul</th><th style="width:130px">Status Saat Ini</th><th style="width:170px">Status Baru</th><th style="width:24%">Keterangan</th><th style="width:76px"></th></tr></thead>
              <tbody id="audit-rows"></tbody>
            </table>
          </div>

          <div class="newmod">
            <h3>+ Tambah Modul Baru di <span id="newmod-div">divisi ini</span></h3>
            <div class="newmod-grid">
              <div class="field"><label for="nm-menu">Menu</label><input id="nm-menu" list="menu-list" placeholder="Mis. Transaksi"></div>
              <div class="field"><label for="nm-name">Nama Modul</label><input id="nm-name" placeholder="Nama modul baru"></div>
              <div class="field"><label for="nm-status">Status</label><select id="nm-status">@foreach($statuses as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach</select></div>
              <div class="field"><label for="nm-notes">Keterangan</label><input id="nm-notes" placeholder="Opsional"></div>
              <button type="button" class="kbtn kbtn-accent" id="nm-add">Tambah</button>
            </div>
            <datalist id="menu-list"></datalist>
          </div>
        </div>
      </div>
    </section>

    <section class="content-panel step">
      <div class="step-head">
        <span class="step-no">3</span>
        <div><h2>Keterangan Umum per Divisi</h2><p class="panel-sub">Ditampilkan ke pimpinan di halaman paparan. Divisi yang ada perubahan otomatis "Sudah diaudit", sisanya "Menunggu jadwal" — silakan ubah bila perlu.</p></div>
      </div>
      <div class="table-wrap">
        <table class="mod-table divnote-table">
          <thead><tr><th>Divisi</th><th style="width:110px">Perubahan</th><th style="width:200px">Status Audit</th><th>Keterangan (opsional)</th></tr></thead>
          <tbody id="divnote-rows"></tbody>
        </table>
      </div>
    </section>

    <section class="content-panel step">
      <div class="step-head"><span class="step-no">4</span><div><h2>Ringkasan Perubahan</h2><p class="panel-sub">Periksa sebelum disimpan. Klik ✕ untuk membatalkan satu perubahan.</p></div></div>
      <div id="change-summary"></div>
    </section>

    <div class="savebar">
      <div id="savebar-info">Belum ada perubahan.</div>
      <button type="submit" class="kbtn kbtn-primary">Simpan Laporan</button>
    </div>
    <div id="hidden-inputs"></div>
  </form>

  {{-- ================= TAB 2: GRAFIK & RIWAYAT ================= --}}
  <section class="tabpane" data-pane="grafik" hidden>
    <div class="rp-grid">
      <section class="content-panel">
        <div class="panel-head"><div><h1>Grafik Progres</h1><p class="panel-sub">Persentase modul digunakan dari Data Awal hingga laporan terakhir.</p></div></div>
        <div class="rp-chart">@include('partials.progress-chart', ['chart' => $timeline['chart']])</div>
      </section>

      <section class="content-panel">
        <div class="panel-head"><div><h1>Riwayat Laporan</h1><p class="panel-sub">Klik laporan untuk melihat detail. Laporan lama tidak pernah tertimpa.</p></div></div>
        <div class="rp-history">
          @foreach($timeline['reports'] as $r)
            <details class="rp-item {{ $r['is_baseline'] ? 'is-base' : '' }}">
              <summary>
                <span class="rp-week">{{ $r['label'] }}</span>
                <span class="rp-main">
                  <b>{{ $r['title'] }}</b>
                  <small>{{ $r['date_label'] }} · {{ $r['used'] }}/{{ $r['total'] }} digunakan{{ $r['is_baseline'] ? '' : ' · '.$r['item_count'].' perubahan' }}</small>
                </span>
                <span class="rp-pct">{{ $fmt($r['pct']) }}%
                  @unless($r['is_baseline'])
                    <em class="{{ $r['delta'] > 0 ? 'up' : ($r['delta'] < 0 ? 'down' : 'flat') }}">{{ $sign($r['delta']) }}</em>
                  @endunless
                </span>
              </summary>
              <div class="rp-body">
                @if($r['summary'])
                  <p class="rp-summary">{!! nl2br(e($r['summary'])) !!}</p>
                @endif
                <div class="rp-actions">
                  @if($r['minutes_url'])
                    <a class="kbtn kbtn-outline kbtn-sm" href="{{ $r['minutes_url'] }}" target="_blank">📄 {{ \Illuminate\Support\Str::limit($r['minutes_name'] ?? 'Risalah', 40) }}</a>
                  @endif
                  <button type="button" class="kbtn kbtn-outline kbtn-sm" data-edit-report="{{ $r['id'] }}">Edit</button>
                  @unless($r['is_baseline'])
                    <form method="POST" action="{{ route('kelola.reports.destroy', $r['id']) }}" style="display:inline"
                          onsubmit="return confirm('Hapus laporan ini? Status modul yang sudah diubah TIDAK dikembalikan.');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="kbtn kbtn-danger kbtn-sm">Hapus</button>
                    </form>
                  @endunless
                </div>
                @if(count($r['division_notes']))
                  <div class="dn-grid">
                    @foreach($r['division_notes'] as $dn)
                      <span class="dn-chip {{ \Illuminate\Support\Str::slug($dn['status'] ?? 'lain') }}"><b>{{ $dn['name'] }}</b> {{ $dn['status'] ?? '' }}{{ $dn['note'] ? ' — '.$dn['note'] : '' }}</span>
                    @endforeach
                  </div>
                @endif
                @if(count($r['items']))
                  <div class="table-wrap">
                    <table class="mod-table">
                      <thead><tr><th>Divisi</th><th>Menu</th><th>Modul</th><th>Perubahan Status</th><th>Keterangan</th></tr></thead>
                      <tbody>
                        @foreach($r['items'] as $it)
                          <tr>
                            <td>{{ $it['division'] }}</td>
                            <td><span class="menu-pill">{{ $it['menu'] }}</span></td>
                            <td class="mod-name">{{ $it['module'] }}</td>
                            <td class="nowrap"><span class="st-pill {{ $stCls[$it['old']] ?? 'no' }}">{{ $it['old'] === 'Baru' ? 'Modul baru' : $it['old'] }}</span> → <span class="st-pill {{ $stCls[$it['new']] ?? 'no' }}">{{ $it['new'] }}</span></td>
                            <td class="mod-notes">{{ $it['notes'] }}</td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @elseif(!$r['is_baseline'])
                  <p class="rp-hint">Tidak ada modul yang diubah pada laporan ini.</p>
                @endif
              </div>
            </details>
          @endforeach
        </div>
      </section>
    </div>
  </section>

  {{-- ================= TAB 3: RIWAYAT PERUBAHAN MODUL ================= --}}
  <section class="tabpane content-panel" data-pane="log" hidden>
    <div class="panel-head">
      <div><h1>Riwayat Perubahan Modul</h1><p class="panel-sub">Setiap perubahan status — dari laporan mingguan maupun Kelola Modul — tercatat dengan tanggalnya. Catatan lama tetap ada.</p></div>
    </div>
    <div class="audit-tools">
      <select id="log-div"><option value="">Semua divisi</option>@foreach($divisions as $d)<option>{{ $d['name'] }}</option>@endforeach</select>
      <input type="search" id="log-search" placeholder="Cari modul…">
    </div>
    @if(count($logs))
      <div class="table-wrap">
        <table class="mod-table" id="log-table">
          <thead><tr><th>Tanggal</th><th>Divisi</th><th>Menu</th><th>Modul</th><th>Perubahan</th><th>Sumber</th><th>Keterangan</th></tr></thead>
          <tbody>
            @foreach($logs as $lg)
              <tr data-div="{{ $lg['division'] }}" data-q="{{ strtolower($lg['menu'].' '.$lg['module']) }}">
                <td class="nowrap">{{ $lg['date_label'] }}</td>
                <td>{{ $lg['division'] }}</td>
                <td><span class="menu-pill">{{ $lg['menu'] }}</span></td>
                <td class="mod-name">{{ $lg['module'] }}</td>
                <td class="nowrap">
                  @if($lg['old'] === 'Baru')<span class="st-pill new">Modul baru</span>
                  @else<span class="st-pill {{ $stCls[$lg['old']] ?? 'no' }}">{{ $lg['old'] }}</span>@endif
                  → <span class="st-pill {{ $stCls[$lg['new']] ?? 'no' }}">{{ $lg['new'] }}</span>
                </td>
                <td><span class="src {{ $lg['is_report'] ? 'rep' : '' }}">{{ $lg['source'] }}</span>@if($lg['user'])<small class="rp-hint">{{ $lg['user'] }}</small>@endif</td>
                <td class="mod-notes">{{ $lg['notes'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="rp-empty">Belum ada perubahan tercatat. Perubahan status berikutnya akan muncul di sini.</p>
    @endif
  </section>
</main>

<!-- Modal Edit Laporan -->
<div class="kmodal" id="modal-edit-report" hidden>
  <div class="kmodal-card">
    <div class="kmodal-head">
      <h3>Edit Laporan</h3>
      <button type="button" class="kmodal-close" data-close-modal>&times;</button>
    </div>
    <form method="POST" id="form-edit-report" action="#" enctype="multipart/form-data" class="kmodal-form">
      @csrf
      @method('PUT')
      <div class="field"><label for="edit-report-date">Tanggal</label><input type="date" id="edit-report-date" name="report_date" required></div>
      <div class="field"><label for="edit-report-title">Judul</label><input id="edit-report-title" name="title" required maxlength="255"></div>
      <div class="field"><label for="edit-report-summary">Ringkasan</label><textarea id="edit-report-summary" name="summary" rows="4"></textarea></div>
      <div class="field"><label for="edit-report-minutes">Ganti File Risalah (opsional)</label><input type="file" id="edit-report-minutes" name="minutes" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></div>
      <div class="field">
        <label>Keterangan Umum per Divisi</label>
        <div class="table-wrap edit-dn"><table class="mod-table"><tbody id="edit-divnote-rows"></tbody></table></div>
      </div>
      <label class="check" id="edit-remove-wrap"><input type="checkbox" name="remove_minutes" value="1"> Hapus file risalah saat ini</label>
      <p class="rp-hint">Persentase dan daftar modul yang diubah pada laporan ini tidak berubah.</p>
      <div class="kmodal-foot">
        <button type="button" class="kbtn kbtn-outline" data-close-modal>Batal</button>
        <button type="submit" class="kbtn kbtn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

@php
$reportPayload = [
    'modules' => $modules,
    'divisions' => $divisions->map(fn ($d) => ['id' => $d['id'], 'name' => $d['name']])->values(),
    'statuses' => $statuses,
    'total' => ['used' => $total['used'], 'total' => $total['total'], 'pct' => $total['pct']],
    'oldUpdates' => array_values(old('updates', [])),
    'oldNew' => array_values(old('new_modules', [])),
    'reports' => collect($timeline['reports'])->map(fn ($r) => [
        'id' => $r['id'],
        'date' => $r['date'],
        'title' => $r['title'],
        'summary' => $r['summary'],
        'has_minutes' => (bool) $r['minutes_url'],
        'division_notes' => $r['division_notes'],
        'is_baseline' => $r['is_baseline'],
    ])->values(),
    'auditStatuses' => $auditStatuses,
    'oldDeletes' => array_values(old('deletes', [])),
    'oldDivNotes' => array_values(old('division_notes', [])),
    'updateBaseUrl' => url('/kelola/laporan-mingguan'),
];
@endphp
<script>window.REPORTS = @json($reportPayload);</script>
<script src="{{ asset('js/laporan-mingguan.js') }}"></script>
</body>
</html>
