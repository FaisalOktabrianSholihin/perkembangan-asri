{{-- Navigasi bersama halaman admin. Butuh: $active ('modul' | 'laporan'), $subtitle --}}
<header class="topbar">
  <a class="topbar-brand" href="{{ route('kelola.index') }}">
    <img src="{{ asset('img/logo.png') }}" alt="Mitratani Dua Tujuh">
    <b>ASRI</b>
    <span>{{ $subtitle ?? 'Panel Admin' }}</span>
  </a>
  <nav class="topnav" aria-label="Menu admin">
    <a href="{{ route('kelola.index') }}" class="{{ ($active ?? '') === 'modul' ? 'is-active' : '' }}">✎ Kelola Modul</a>
    <a href="{{ route('kelola.reports.index') }}" class="{{ ($active ?? '') === 'laporan' ? 'is-active' : '' }}">📈 Laporan Mingguan</a>
    <a href="{{ route('asri') }}" target="_blank">↗ Paparan Slide</a>
    <a href="{{ route('laporan') }}" target="_blank">⎙ Laporan PDF</a>
  </nav>
  <div class="topbar-actions">
    <span class="user-pill">{{ auth()->user()->name }}</span>
    <form method="POST" action="{{ route('logout') }}" style="display:inline">
      @csrf
      <button type="submit" class="kbtn kbtn-danger kbtn-sm">Keluar</button>
    </form>
  </div>
</header>
