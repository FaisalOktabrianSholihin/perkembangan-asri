<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Kelola Modul ASRI</title>
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="stylesheet" href="{{ asset('css/kelola.css') }}">
</head>
<body>
<header class="topbar">
  <a class="topbar-brand" href="{{ route('kelola.index') }}">
    <img src="{{ asset('img/logo.png') }}" alt="Mitratani Dua Tujuh">
    <b>ASRI</b>
    <span>Kelola Divisi &amp; Status Modul</span>
  </a>
  <div class="topbar-actions">
    <a class="kbtn kbtn-outline kbtn-sm" href="{{ route('asri') }}">↗ Paparan Slide</a>
    <a class="kbtn kbtn-outline kbtn-sm" href="{{ route('laporan') }}" target="_blank">⎙ Laporan PDF</a>
    <span class="user-pill">{{ auth()->user()->name }}</span>
    <form method="POST" action="{{ route('logout') }}" style="display:inline">
      @csrf
      <button type="submit" class="kbtn kbtn-danger kbtn-sm">Keluar</button>
    </form>
  </div>
</header>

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

  <section class="kpi-strip" aria-label="Ringkasan keseluruhan">
    <div class="kpi-box">
      <small>Total Modul</small>
      <strong id="kpi-total">{{ $total['total'] }}</strong>
    </div>
    <div class="kpi-box ok">
      <small>Digunakan</small>
      <strong>
        <span id="kpi-used">{{ $total['used'] }}</span>
        <span class="subpct" id="kpi-pct">{{ number_format($total['pct'], 1, ',', '.') }}%</span>
      </strong>
    </div>
    <div class="kpi-box no">
      <small>Tidak Digunakan</small>
      <strong id="kpi-unused">{{ $total['unused'] }}</strong>
    </div>
    <div class="kpi-box up">
      <small>Butuh Update</small>
      <strong id="kpi-update">{{ $total['update'] }}</strong>
    </div>
  </section>

  <div class="workspace">
    <aside class="sidebar">
      <div class="sidebar-head">
        <h2>Divisi ({{ $divisi->count() }})</h2>
        <button type="button" class="kbtn kbtn-accent kbtn-sm" data-open-modal="modal-add-division">+ Divisi</button>
      </div>
      <nav class="div-list" id="division-list">
        <a href="{{ route('kelola.index', ['divisi' => 'all']) }}" class="div-item {{ $activeDivision === null ? 'active' : '' }}">
          <span class="div-name">Semua Divisi</span>
          <span class="div-meta">
            <span class="div-cnt" id="sidebar-all-total">{{ $total['total'] }}</span>
          </span>
        </a>
        @foreach($divisi as $d)
          @php $badgeClass = $d['pct'] >= 75 ? 'pct-g' : ($d['pct'] >= 50 ? 'pct-a' : 'pct-r'); @endphp
          <a href="{{ route('kelola.index', ['divisi' => $d['id']]) }}"
             class="div-item {{ $activeDivision !== null && $activeDivision['id'] === $d['id'] ? 'active' : '' }}"
             data-division-link="{{ $d['id'] }}">
            <span class="div-name">{{ $d['name'] }}</span>
            <span class="div-meta">
              <span class="div-cnt" data-div-count="{{ $d['id'] }}">{{ $d['used'] }}/{{ $d['total'] }}</span>
              <span class="pct-badge {{ $badgeClass }}" data-div-pct="{{ $d['id'] }}">{{ number_format($d['pct'], 1, ',', '.') }}%</span>
            </span>
          </a>
        @endforeach
      </nav>
    </aside>

    <section class="content-panel">
      <div class="panel-head">
        <div>
          <h1>{{ $activeDivision !== null ? 'Divisi '.$activeDivision['name'] : 'Semua Divisi' }}</h1>
          @if($activeDivision !== null)
            @php
              $divTotal = max($activeDivision['total'], 1);
              $okW = $activeDivision['total'] > 0 ? ($activeDivision['used'] / $divTotal) * 100 : 0;
              $upW = $activeDivision['total'] > 0 ? ($activeDivision['update'] / $divTotal) * 100 : 0;
              $noW = $activeDivision['total'] > 0 ? ($activeDivision['unused'] / $divTotal) * 100 : 0;
            @endphp
            <p class="panel-sub" id="active-div-summary">
              {{ $activeDivision['total'] }} modul ·
              <b>{{ $activeDivision['used'] }} digunakan</b> ({{ number_format($activeDivision['pct'], 1, ',', '.') }}%) ·
              {{ $activeDivision['unused'] }} tidak digunakan ·
              {{ $activeDivision['update'] }} butuh update
            </p>
            <div class="progress-track" id="active-div-bar">
              <i class="p-ok" style="width:{{ $okW }}%"></i>
              <i class="p-up" style="width:{{ $upW }}%"></i>
              <i class="p-no" style="width:{{ $noW }}%"></i>
            </div>
          @else
            <p class="panel-sub">Menampilkan {{ $modules->count() }} modul dari seluruh divisi.</p>
          @endif
        </div>

        <div class="panel-actions">
          @if($divisi->isNotEmpty())
            <button type="button" class="kbtn kbtn-primary" id="btn-open-add-module">+ Tambah Modul</button>
          @endif
          @if($activeDivision !== null)
            <a class="kbtn kbtn-outline kbtn-sm" href="{{ route('laporan', ['divisi' => $activeDivision['name'], 'lengkap' => 1]) }}" target="_blank">⎙ Cetak Divisi</a>
            <button type="button" class="kbtn kbtn-outline kbtn-sm"
                    data-edit-division
                    data-id="{{ $activeDivision['id'] }}"
                    data-name="{{ $activeDivision['name'] }}">Ubah Nama</button>
            <form method="POST" action="{{ route('kelola.divisions.destroy', $activeDivision['id']) }}"
                  onsubmit="return confirm('Hapus divisi {{ addslashes($activeDivision['name']) }} beserta seluruh modul di dalamnya?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="kbtn kbtn-danger kbtn-sm">Hapus Divisi</button>
            </form>
          @endif
        </div>
      </div>

      <form method="GET" action="{{ route('kelola.index') }}" class="filters">
        <input type="hidden" name="divisi" value="{{ $filters['divisi'] }}">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama modul, menu, atau keterangan...">
        <select name="menu" onchange="this.form.submit()">
          <option value="">Semua Menu / Sistem</option>
          @foreach($availableMenus as $menuName)
            <option value="{{ $menuName }}" {{ $filters['menu'] === $menuName ? 'selected' : '' }}>{{ $menuName }}</option>
          @endforeach
        </select>
        <select name="status" onchange="this.form.submit()">
          <option value="">Semua Status</option>
          @foreach($statuses as $st)
            <option value="{{ $st }}" {{ $filters['status'] === $st ? 'selected' : '' }}>{{ $st }}</option>
          @endforeach
        </select>
        <div style="display:flex;gap:6px">
          <button type="submit" class="kbtn kbtn-primary kbtn-sm">Filter</button>
          @if($filters['q'] !== '' || $filters['menu'] !== '' || $filters['status'] !== '')
            <a class="kbtn kbtn-outline kbtn-sm" href="{{ route('kelola.index', ['divisi' => $filters['divisi']]) }}">Reset</a>
          @endif
        </div>
      </form>

      <div class="table-wrap">
        <table class="mod-table">
          <thead>
            <tr>
              <th style="width:46px">#</th>
              @if($activeDivision === null)
                <th>Divisi</th>
              @endif
              <th style="width:170px">Menu / Sistem</th>
              <th>Nama Modul &amp; Keterangan</th>
              <th style="width:185px">Status</th>
              <th style="width:140px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse($modules as $mod)
              @php
                $stVal = $mod->status instanceof \App\Enums\ModuleStatus ? $mod->status->value : (string) $mod->status;
                $stCls = $stVal === 'Digunakan' ? 'st-ok' : ($stVal === 'Butuh Update' ? 'st-up' : 'st-no');
              @endphp
              <tr data-module-row="{{ $mod->id }}">
                <td>{{ $loop->iteration }}</td>
                @if($activeDivision === null)
                  <td><strong>{{ $mod->division?->name }}</strong></td>
                @endif
                <td><span class="menu-pill">{{ $mod->menu }}</span></td>
                <td>
                  <span class="mod-name">{{ $mod->name }}</span>
                  @if($mod->notes)
                    <span class="mod-notes">{{ $mod->notes }}</span>
                  @endif
                </td>
                <td>
                  <select class="status-select {{ $stCls }}"
                          aria-label="Status {{ $mod->name }}"
                          data-status-select
                          data-url="{{ route('kelola.modules.status', $mod) }}"
                          data-prev="{{ $stVal }}">
                    @foreach($statuses as $st)
                      <option value="{{ $st }}" {{ $stVal === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                  </select>
                </td>
                <td>
                  <div class="row-actions">
                    <button type="button" class="kbtn kbtn-outline kbtn-sm"
                            data-edit-module
                            data-url="{{ route('kelola.modules.update', $mod) }}"
                            data-division-id="{{ $mod->division_id }}"
                            data-menu="{{ $mod->menu }}"
                            data-name="{{ $mod->name }}"
                            data-status="{{ $stVal }}"
                            data-notes="{{ $mod->notes ?? '' }}">Edit</button>
                    <form method="POST" action="{{ route('kelola.modules.destroy', $mod) }}"
                          onsubmit="return confirm('Hapus modul {{ addslashes($mod->name) }}?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="kbtn kbtn-danger kbtn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ $activeDivision === null ? 6 : 5 }}" class="empty-state">
                  Belum ada modul yang sesuai filter. Klik <strong>+ Tambah Modul</strong> untuk menambahkan modul baru.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>

<!-- Modal Tambah Modul -->
<div class="kmodal" id="modal-add-module" hidden>
  <div class="kmodal-card">
    <div class="kmodal-head">
      <h3>Tambah Modul Baru</h3>
      <button type="button" class="kmodal-close" data-close-modal>&times;</button>
    </div>
    <form method="POST" action="{{ route('kelola.modules.store') }}" class="kmodal-form">
      @csrf
      <div class="field">
        <label for="add-division-id">Divisi</label>
        <select id="add-division-id" name="division_id" required>
          @foreach($divisi as $d)
            <option value="{{ $d['id'] }}" {{ $activeDivision !== null && $activeDivision['id'] === $d['id'] ? 'selected' : '' }}>{{ $d['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="add-menu">Menu / Sistem Utama</label>
        <input id="add-menu" name="menu" list="datalist-add-menus" placeholder="Contoh: Master, Transaksi, RAB & DPU" required>
        <datalist id="datalist-add-menus"></datalist>
      </div>
      <div class="field">
        <label for="add-name">Nama Modul</label>
        <input id="add-name" name="name" placeholder="Masukkan nama modul" required>
      </div>
      <div class="field">
        <label for="add-status">Status</label>
        <select id="add-status" name="status" required>
          @foreach($statuses as $st)
            <option value="{{ $st }}">{{ $st }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="add-notes">Keterangan (opsional)</label>
        <input id="add-notes" name="notes" placeholder="Contoh: Digantikan SIPAS, Tgl Cuti, WMS">
      </div>
      <div class="kmodal-foot">
        <button type="button" class="kbtn kbtn-outline" data-close-modal>Batal</button>
        <button type="submit" class="kbtn kbtn-primary">Simpan Modul</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Modul -->
<div class="kmodal" id="modal-edit-module" hidden>
  <div class="kmodal-card">
    <div class="kmodal-head">
      <h3>Edit Modul</h3>
      <button type="button" class="kmodal-close" data-close-modal>&times;</button>
    </div>
    <form method="POST" id="form-edit-module" action="#" class="kmodal-form">
      @csrf
      @method('PUT')
      <div class="field">
        <label for="edit-division-id">Divisi</label>
        <select id="edit-division-id" name="division_id" required>
          @foreach($divisi as $d)
            <option value="{{ $d['id'] }}">{{ $d['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="edit-menu">Menu / Sistem Utama</label>
        <input id="edit-menu" name="menu" list="datalist-edit-menus" required>
        <datalist id="datalist-edit-menus"></datalist>
      </div>
      <div class="field">
        <label for="edit-name">Nama Modul</label>
        <input id="edit-name" name="name" required>
      </div>
      <div class="field">
        <label for="edit-status">Status</label>
        <select id="edit-status" name="status" required>
          @foreach($statuses as $st)
            <option value="{{ $st }}">{{ $st }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="edit-notes">Keterangan (opsional)</label>
        <input id="edit-notes" name="notes">
      </div>
      <div class="kmodal-foot">
        <button type="button" class="kbtn kbtn-outline" data-close-modal>Batal</button>
        <button type="submit" class="kbtn kbtn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tambah Divisi -->
<div class="kmodal" id="modal-add-division" hidden>
  <div class="kmodal-card">
    <div class="kmodal-head">
      <h3>Tambah Divisi Baru</h3>
      <button type="button" class="kmodal-close" data-close-modal>&times;</button>
    </div>
    <form method="POST" action="{{ route('kelola.divisions.store') }}" class="kmodal-form">
      @csrf
      <div class="field">
        <label for="new-division-name">Nama Divisi / Bagian</label>
        <input id="new-division-name" name="name" placeholder="Contoh: Teknologi Informasi" required>
      </div>
      <div class="kmodal-foot">
        <button type="button" class="kbtn kbtn-outline" data-close-modal>Batal</button>
        <button type="submit" class="kbtn kbtn-primary">Tambah Divisi</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Divisi -->
<div class="kmodal" id="modal-edit-division" hidden>
  <div class="kmodal-card">
    <div class="kmodal-head">
      <h3>Ubah Nama Divisi</h3>
      <button type="button" class="kmodal-close" data-close-modal>&times;</button>
    </div>
    <form method="POST" id="form-edit-division" action="#" class="kmodal-form">
      @csrf
      @method('PUT')
      <div class="field">
        <label for="edit-division-name">Nama Divisi / Bagian</label>
        <input id="edit-division-name" name="name" required>
      </div>
      <div class="kmodal-foot">
        <button type="button" class="kbtn kbtn-outline" data-close-modal>Batal</button>
        <button type="submit" class="kbtn kbtn-primary">Simpan Nama</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

@php
$kelolaPayload = [
    'activeDivisionId' => $activeDivision['id'] ?? null,
    'menusByDivision' => $menusByDivision,
    'updateDivisionBaseUrl' => url('/kelola/divisi'),
];
@endphp
<script>window.KELOLA = @json($kelolaPayload);</script>
<script src="{{ asset('js/kelola.js') }}"></script>
</body>
</html>
