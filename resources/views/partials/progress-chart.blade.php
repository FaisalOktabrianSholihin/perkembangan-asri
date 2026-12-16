{{-- Grafik garis persentase modul digunakan per laporan mingguan. Butuh: $chart (dari ProgressReportService::getTimeline()) --}}
@php
  $chartId = 'pc'.substr(md5(json_encode($chart['points'])), 0, 6);
  $manyPoints = count($chart['points']) > 9;
@endphp
<svg class="progress-chart" viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" role="img"
     aria-label="Grafik persentase modul digunakan per minggu" preserveAspectRatio="xMidYMid meet">
  <defs>
    <linearGradient id="{{ $chartId }}-fill" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#2fa04f" stop-opacity=".28"/>
      <stop offset="1" stop-color="#2fa04f" stop-opacity="0"/>
    </linearGradient>
  </defs>
  @foreach($chart['grid'] as $g)
    <line x1="{{ $chart['pad_left'] }}" x2="{{ $chart['width'] - $chart['pad_right'] }}" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}" stroke="#dce8df" stroke-width="1" @if(!$loop->first) stroke-dasharray="3 4" @endif/>
    <text x="{{ $chart['pad_left'] - 8 }}" y="{{ $g['y'] + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $g['value'] }}%</text>
  @endforeach
  @if($chart['area'])
    <path d="{{ $chart['area'] }}" fill="url(#{{ $chartId }}-fill)"/>
  @endif
  @if($chart['line'])
    <path d="{{ $chart['line'] }}" fill="none" stroke="#1f8a4c" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
  @endif
  @if($chart['live_line'])
    <path d="{{ $chart['live_line'] }}" fill="none" stroke="#8dc63f" stroke-width="2.5" stroke-dasharray="6 5" stroke-linecap="round"/>
  @endif
  @foreach($chart['points'] as $p)
    <g class="pc-point" @if($p['id']) data-report-id="{{ $p['id'] }}" @endif>
      <title>{{ $p['label'] }}{{ $p['date'] ? ' · '.$p['date'] : '' }}: {{ number_format($p['pct'], 1, ',', '.') }}%</title>
      <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="{{ $loop->last ? 7 : 5.5 }}"
              fill="{{ $p['is_live'] ? '#fff' : ($p['is_baseline'] ? '#64748b' : '#1f8a4c') }}"
              stroke="{{ $p['is_live'] ? '#8dc63f' : '#fff' }}" stroke-width="{{ $p['is_live'] ? 3 : 2.5 }}"/>
      @if(!$manyPoints || $loop->first || $loop->last || $loop->iteration % 2 === 1)
        <text x="{{ $p['x'] }}" y="{{ $p['y'] - 13 }}" text-anchor="middle" font-size="12.5" font-weight="700" fill="#0e5a37">{{ number_format($p['pct'], 1, ',', '.') }}%</text>
      @endif
      <text x="{{ $p['x'] }}" y="{{ $chart['plot_bottom'] + 20 }}" text-anchor="middle" font-size="11.5" font-weight="600" fill="#1b2430">{{ $p['label'] }}</text>
      @if($p['date'] && (!$manyPoints || $loop->first || $loop->last || $loop->iteration % 2 === 1))
        <text x="{{ $p['x'] }}" y="{{ $chart['plot_bottom'] + 35 }}" text-anchor="middle" font-size="10.5" fill="#64748b">{{ $p['date'] }}</text>
      @endif
    </g>
  @endforeach
</svg>
