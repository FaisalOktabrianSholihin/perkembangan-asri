<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Perkembangan ASRI per Divisi</title>
<link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="stylesheet" href="{{ asset('css/asri.css') }}">
</head>
<body>
<nav class="dots" id="dots"></nav>
<header class="top">
  <img src="{{ asset('img/logo.png') }}" alt="Mitratani Dua Tujuh">
  <b>ASRI</b>
  <span>Paparan Perkembangan Implementasi · Direksi &amp; Komisaris Utama</span>
  <div class="top-actions">
    @auth
      <a class="btn alt" href="{{ route('kelola.reports.index') }}">📈 Laporan Mingguan</a>
      <a class="btn alt" href="{{ route('kelola.index') }}">✎ Kelola Modul</a>
    @endauth
    <a class="btn" href="{{ route('laporan') }}" target="_blank">⎙ Cetak Laporan PDF</a>
    @auth
      <form method="POST" action="{{ route('logout') }}" class="inline-form">
        @csrf
        <button type="submit" class="btn ghost">Keluar</button>
      </form>
    @else
      <a class="btn ghost" href="{{ route('login') }}">Login</a>
    @endauth
  </div>
</header>

<main id="deck">
<section class="slide hero" data-title="Ringkasan">
  <div class="blob b1"></div><div class="blob b2"></div>
  <div class="wrap">
    <div class="hlogo"><img src="{{ asset('img/logo.png') }}" alt="Mitratani Dua Tujuh"></div>
    <p class="eyebrow">Paparan Manajemen</p>
    <h1>Perkembangan Implementasi <em>ASRI</em><br>di Seluruh Divisi</h1>
    <p class="lead">Status penggunaan {{ $total['total'] }} modul pada {{ $divisi->count() }} divisi/bagian.</p>
    <div class="hero-grid">
      <div class="gauge" style="--p:{{ $total['pct'] }}"><div><b>{{ number_format($total['pct'],1,',','.') }}%</b><span>modul digunakan</span></div></div>
      <div class="kpis">
        <div class="kpi"><b>{{ $total['total'] }}</b><span>Total Modul Aktif</span>@if($total['inactive'])<small>{{ $total['inactive'] }} dinonaktifkan, tidak dihitung</small>@endif</div>
        <div class="kpi ok"><b>{{ $total['used'] }}</b><span>Digunakan</span><small>{{ $total['often'] }} sering · {{ $total['rarely'] }} jarang</small></div>
        <div class="kpi no"><b>{{ $total['unused'] }}</b><span>Tidak Digunakan</span></div>
        <div class="kpi up"><b>{{ $total['update'] }}</b><span>Butuh Update</span></div>
      </div>
    </div>
  </div>
</section>

@php
  $ps = $progress['summary'];
  $pf1 = fn ($n) => number_format((float) $n, 1, ',', '.');
  $sg1 = fn ($n) => ($n > 0 ? '+' : '').number_format((float) $n, 1, ',', '.');
@endphp
<section class="slide" id="progres" data-title="Progres Mingguan">
  <div class="wrap">
    <p class="eyebrow">Progres Mingguan</p>
    <h2>Perkembangan penggunaan modul dari minggu ke minggu</h2>
    <div class="prog-grid">
      <div class="prog-chart">
        @include('partials.progress-chart', ['chart' => $progress['chart']])
        <div class="prog-legend">
          <span><i class="dot base"></i>Data Awal</span>
          <span><i class="dot wk"></i>Laporan mingguan</span>
          @if(collect($progress['points'])->contains('is_live', true))
            <span><i class="dot live"></i>Kondisi saat ini (belum dilaporkan)</span>
          @endif
          <span class="hint">Klik titik untuk melihat detail laporan</span>
        </div>
      </div>
      <div class="prog-side">
        <div class="pkpi"><span>Data Awal{{ $ps['base_date'] ? ' · '.$ps['base_date'] : '' }}</span><b>{{ $pf1($ps['base_pct']) }}%</b><small>{{ $ps['base_used'] }} modul digunakan</small></div>
        <div class="pkpi now"><span>Kondisi Terkini</span><b>{{ $pf1($ps['now_pct']) }}%</b><small>{{ $ps['now_used'] }} dari {{ $ps['now_total'] }} modul</small></div>
        <div class="pkpi {{ $ps['delta'] >= 0 ? 'rise' : 'fall' }}"><span>Kenaikan</span><b>{{ $sg1($ps['delta']) }} <em>poin</em></b><small>{{ $ps['used_delta'] >= 0 ? '+' : '' }}{{ $ps['used_delta'] }} modul digunakan sejak Data Awal</small></div>
        <div class="pkpi"><span>Laporan Mingguan</span><b>{{ $ps['report_count'] }}</b><small>{{ $ps['report_count'] ? 'Terakhir '.$ps['last_date'].' · '.$ps['updated_modules'].' modul diupdate' : 'Belum ada laporan — grafik bertambah tiap laporan diunggah' }}</small></div>
      </div>
    </div>
  </div>
</section>

<section class="slide" data-title="Riwayat Laporan">
  <div class="wrap">
    <p class="eyebrow">Riwayat Laporan Mingguan</p>
    <h2>Risalah rapat &amp; modul yang diupdate</h2>
    <div class="hist-grid">
      <div class="hist-list">
        @forelse($progress['reports'] as $r)
          <button type="button" class="hist {{ $r['is_baseline'] ? 'base' : '' }}" data-report="{{ $r['id'] }}">
            <span class="hw">{{ $r['label'] }}<small>{{ $r['date_label'] }}</small></span>
            <span class="ht"><b>{{ $r['title'] }}</b><small>{{ $r['is_baseline'] ? $r['used'].'/'.$r['total'].' modul digunakan' : $r['item_count'].' perubahan modul'.($r['deleted_count'] ? ' ('.$r['deleted_count'].' dihapus)' : '').($r['minutes_url'] ? ' · 📄 risalah' : '') }}</small></span>
            <span class="hp">{{ $pf1($r['pct']) }}%@unless($r['is_baseline'])<em class="{{ $r['delta'] > 0 ? 'g' : ($r['delta'] < 0 ? 'r' : '') }}">{{ $sg1($r['delta']) }}</em>@endunless</span>
          </button>
        @empty
          <p class="sub">Belum ada laporan.</p>
        @endforelse
      </div>
      <div class="hist-div">
        @php $an = $progress['audit_notes']; @endphp
        <h4>Per divisi: Data Awal → Terkini{{ $an ? ' · status audit '.$progress['summary']['last_label'] : '' }}</h4>
        <table>
          <thead><tr><th>Divisi</th><th>Awal</th><th>Terkini</th><th>Δ</th>@if($an)<th class="aud">Status Audit</th>@endif</tr></thead>
          <tbody>
          @foreach($progress['divisions'] as $dv)
            @continue($dv['total'] === 0)
            <tr><td>{{ $dv['name'] }}</td><td>{{ $pf1($dv['base']) }}%</td><td><b>{{ $pf1($dv['now']) }}%</b></td>
              <td class="{{ $dv['delta'] > 0 ? 'g' : ($dv['delta'] < 0 ? 'r' : 'z') }}">{{ $dv['delta'] == 0 ? '–' : $sg1($dv['delta']) }}</td>
              @if($an)
                @php $note = $an[$dv['name']] ?? null; @endphp
                <td class="aud">@if($note)<span class="aud-pill {{ \Illuminate\Support\Str::slug($note['status'] ?? 'lain') }}" @if($note['note']) title="{{ $note['note'] }}" @endif>{{ $note['status'] ?? 'Catatan' }}</span>@if($note['note'])<small>{{ $note['note'] }}</small>@endif @else<span class="z">–</span>@endif</td>
              @endif
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<section class="slide" data-title="Peringkat Divisi">
  <div class="wrap">
    <p class="eyebrow">Perbandingan Divisi</p>
    <h2>Tingkat penggunaan modul per divisi</h2>
    <div class="legend"><i class="c-ok"></i>&nbsp;&nbsp;Sering digunakan <i class="c-rare"></i>&nbsp;&nbsp;Jarang digunakan <i class="c-no"></i>&nbsp;&nbsp;Tidak digunakan <i class="c-up"></i>&nbsp;&nbsp;Butuh update</div>
    <div class="rank">
      @foreach($divisi as $d)
      @php
        $den = $d['total'] > 0 ? $d['total'] : 1;
        $okPct = $d['total'] > 0 ? ($d['often'] / $den) * 100 : 0;
        $rarePct = $d['total'] > 0 ? ($d['rarely'] / $den) * 100 : 0;
        $upPct = $d['total'] > 0 ? ($d['update'] / $den) * 100 : 0;
        $noPct = $d['total'] > 0 ? ($d['unused'] / $den) * 100 : 0;
      @endphp
      <button class="row" data-div="{{ $d['name'] }}">
        <span class="nm">{{ $d['name'] }}</span>
        <span class="bar"><i class="c-ok" style="width:{{ $okPct }}%"></i><i class="c-rare" style="width:{{ $rarePct }}%"></i><i class="c-up" style="width:{{ $upPct }}%"></i><i class="c-no" style="width:{{ $noPct }}%"></i></span>
        <span class="pc {{ $d['pct']>=75?'g':($d['pct']>=50?'a':'r') }}">{{ number_format($d['pct'],1,',','.') }}%</span>
        <span class="ct">{{ $d['used'] }}/{{ $d['total'] }}</span>
      </button>
      @endforeach
    </div>
  </div>
</section>

<section class="slide" data-title="Detail Divisi">
  <div class="wrap">
    <p class="eyebrow">Detail per Divisi</p>
    <h2>Klik divisi untuk melihat {{ auth()->check() ? 'atau mengedit ' : '' }}rincian modul</h2>
    <div class="cards">
      @foreach($divisi as $d)
      <button class="card" data-div="{{ $d['name'] }}">
        <h3>{{ $d['name'] }}</h3>
        <div class="big {{ $d['pct']>=75?'g':($d['pct']>=50?'a':'r') }}">{{ number_format($d['pct'],1,',','.') }}%</div>
        <div class="mini"><i style="width:{{ $d['pct'] }}%"></i></div>
        <p>{{ $d['used'] }} digunakan · {{ $d['unused'] }} tidak{{ $d['update'] ? ' · '.$d['update'].' update' : '' }}</p>
      </button>
      @endforeach
    </div>
  </div>
</section>

<section class="slide" data-title="Sorotan">
  <div class="wrap">
    <p class="eyebrow">Sorotan Utama</p>
    <h2>Catatan penting dari data</h2>
    <div class="insights">
      <article><h4>Tertinggi</h4><p>
        @if($divisi->count() >= 3)
          <b>{{ $divisi[0]['name'] }}</b> {{ number_format($divisi[0]['pct'],1,',','.') }}% — diikuti {{ $divisi[1]['name'] }} ({{ number_format($divisi[1]['pct'],1,',','.') }}%) dan {{ $divisi[2]['name'] }} ({{ number_format($divisi[2]['pct'],1,',','.') }}%).
        @elseif($divisi->count() >= 1)
          <b>{{ $divisi[0]['name'] }}</b> {{ number_format($divisi[0]['pct'],1,',','.') }}%.
        @else
          Belum ada data divisi.
        @endif
      </p></article>
      <article class="warn"><h4>Di bawah 50%</h4><p>{{ count($ins['low']) }} divisi: <b>{{ count($ins['low']) ? implode(', ', $ins['low']) : 'Tidak ada' }}</b>.</p></article>
      <article><h4>Digantikan SIPAS</h4><p><b>{{ $ins['sipas'] }}</b> modul tercatat tidak digunakan karena fungsinya sudah digantikan/ada di SIPAS.</p></article>
      <article><h4>Butuh Update</h4><p><b>{{ count($ins['update']) }}</b> modul{{ count($ins['update']) ? ': ' : '.' }}
        @foreach($ins['update'] as $u){{ $u['div'] }} – {{ $u['nama'] }}{{ $u['ket'] ? ' ('.$u['ket'].')' : '' }}{{ !$loop->last ? '; ' : '.' }}@endforeach</p></article>
      <article><h4>Menu File (TI)</h4><p><b>{{ $ins['ti'] }}</b> modul bertanda “digunakan oleh TI” (menu administrasi sistem), bukan oleh pengguna divisi.</p></article>
      <article><h4>Catatan Lain</h4><p>{{ $ins['wms'] }} modul Pengolahan beralih ke WMS; sebagian modul Pengolahan belum diperbarui sesuai kebutuhan.</p></article>
    </div>
  </div>
</section>

<section class="slide" data-title="Tindak Lanjut">
  <div class="wrap">
    <p class="eyebrow">Usulan Tindak Lanjut</p>
    <h2>Langkah berikutnya</h2>
    <ol class="steps">
      <li><b>Evaluasi modul tidak digunakan</b> pada divisi berpenggunaan rendah ({{ count($ins['low']) ? implode(', ', $ins['low']) : 'tidak ada' }}): pertahankan, sederhanakan, atau nonaktifkan.</li>
      <li><b>Selesaikan {{ count($ins['update']) }} modul “Butuh Update”</b> sesuai catatan masing-masing divisi.</li>
      <li><b>Validasi modul yang digantikan SIPAS</b> untuk rasionalisasi dan penyederhanaan aplikasi.</li>
      <li><b>Dorong pemanfaatan</b> dengan pendampingan pengguna dan pemantauan persentase penggunaan berkala.</li>
    </ol>
    <p class="foot">Sumber data: Database ASRI (basis awal ASRI.xlsx — Ringkasan Modul per Divisi &amp; Master Data Modul).</p>
  </div>
</section>
</main>

<div class="modal" id="modal" hidden>
  <div class="panel">
    <button class="x" id="close" aria-label="Tutup">&times;</button>
    <div id="mbody"></div>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

@php
$asriPayload = [
    'divisi' => $divisi,
    'modules' => $modules,
    'report' => route('laporan'),
    'auth' => auth()->check(),
    'kelola' => route('kelola.index'),
    'reports' => collect($progress['reports'])->keyBy('id'),
    'endpoints' => auth()->check() ? [
        'storeModule' => route('kelola.modules.store'),
        'moduleBase' => url('/kelola/modul'),
    ] : null,
];
@endphp
<script>window.ASRI = @json($asriPayload);</script>
<script src="{{ asset('js/asri.js') }}"></script>
</body>
</html>
