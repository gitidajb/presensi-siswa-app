@extends('layouts.app')

@section('title')
    Dashboard
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">

<style>
    .table-dashboard{ border-top: solid 1px #e5e7eb; overflow-x: auto; }
    .hide{display: none}
    .table-dashboard table tr td,
    .table-dashboard table tr th{ white-space: nowrap; }
    #datatable_wrapper .top{ display: none; }

    /* ================= DASHBOARD ADMIN (fluid + container queries) ================= */
    /* Layout mengikuti lebar AREA KONTEN (bukan viewport), jadi tetap rapi saat sidebar buka/tutup */
    .content{min-width:0;max-width:100%}
    .db{--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--green:#059669;--amber:#d97706;--red:#e11d48;--blue:#2563eb;--violet:#7c3aed;
        --mono:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:var(--ink);
        container:db/inline-size;min-width:0;width:100%}
    .db svg{flex:none}
    .db-grid{display:grid;gap:clamp(12px,1.6vw,20px)}
    .db-grid>*{min-width:0}
    .db-cq{container:card/inline-size}
    .db-card{position:relative;background:#fff;border:1px solid var(--line);border-radius:22px;padding:22px 24px;box-shadow:0 8px 24px rgba(15,23,42,.04)}
    .db-h{display:flex;align-items:center;justify-content:space-between;gap:10px 14px;flex-wrap:wrap;margin-bottom:16px}
    .db-h>div{min-width:0}
    .db-h h3{margin:0;font-size:clamp(14.5px,1.2vw + 11px,16px);font-weight:800;letter-spacing:-.01em}
    .db-h small{color:var(--muted);font-size:12.5px}

    /* hero */
    .db-hero{position:relative;overflow:hidden;border-radius:26px;padding:28px 32px;color:#fff;
        background:radial-gradient(900px 300px at 100% -20%, rgba(16, 185, 129, .55), transparent 60%), linear-gradient(120deg, #1e6c8a, #25ebc6 55%, #0d9488)}
    .db-hero::after{content:"";position:absolute;right:-60px;bottom:-90px;width:clamp(160px,28cqi,300px);aspect-ratio:1;border-radius:50%;background:rgba(255,255,255,.08);pointer-events:none}
    .db-hero-in{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:16px 24px;flex-wrap:wrap}
    .db-hello{min-width:0;flex:1 1 320px}
    .db-hello small{display:block;font-family:var(--mono);font-size:clamp(10.5px,1.6cqi,12px);letter-spacing:.14em;opacity:.8}
    .db-hello h1{margin:6px 0 4px;font-size:clamp(20px,4.2cqi + 6px,32px);font-weight:800;letter-spacing:-.01em;line-height:1.2;overflow-wrap:anywhere}
    .db-hello p{margin:0;opacity:.85;font-size:clamp(12.5px,1.4cqi + 8px,14px)}
    .db-phase{display:inline-flex;align-items:center;flex-wrap:wrap;gap:6px 10px;max-width:100%;margin-top:16px;padding:8px 16px;border-radius:18px;background:rgba(255,255,255,.16);backdrop-filter:blur(6px);font-size:13px;font-weight:700}
    .db-phase i{width:10px;height:10px;flex:none;border-radius:50%;background:#6ee7b7;box-shadow:0 0 0 4px rgba(110,231,183,.35);animation:db-pulse 2s ease-out infinite}
    .db-phase code{font-family:var(--mono);background:rgba(255,255,255,.2);padding:2px 8px;border-radius:6px;font-size:12px}
    .db-actions{display:flex;gap:10px;flex-wrap:wrap}
    .db-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:10px 18px;border-radius:14px;font-weight:800;font-size:13.5px;text-decoration:none;transition:transform .15s,filter .15s;-webkit-tap-highlight-color:transparent}
    .db-btn:active{transform:scale(.98)}
    .db-btn.solid{background:#fff;color:#1e3a8a;box-shadow:0 8px 20px rgba(0,0,0,.18)}
    .db-btn.ghost{background:rgba(255,255,255,.16);color:#fff;border:1px solid rgba(255,255,255,.3)}

    /* kpi: 2 kolom (HP) -> 4 kolom (lebar) */
    .db-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
    .db-kpi{display:flex;flex-direction:column;gap:12px;overflow:hidden}
    .db-kpi::before{content:"";position:absolute;left:0;top:0;bottom:0;width:5px;background:var(--c)}
    .db-kpi-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
    .db-kpi-lbl{min-width:0;font-family:var(--mono);font-size:12px;font-weight:800;letter-spacing:.1em;color:var(--muted);text-transform:uppercase;line-height:1.25}
    .db-kpi-ico{flex:none;width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:var(--cs);color:var(--c)}
    .db-kpi-num{font-family:var(--mono);font-size:clamp(26px,14cqi,46px);font-weight:800;line-height:1;color:var(--c);overflow-wrap:anywhere}
    .db-kpi-foot{display:flex;align-items:center;flex-wrap:wrap;gap:4px 8px;font-size:12.5px;color:var(--muted)}
    .db-bar{flex:1 1 60px;height:8px;border-radius:99px;background:var(--cs);overflow:hidden}
    .db-bar b{display:block;height:100%;border-radius:inherit;background:var(--c)}
    .k-blue{--c:#2563eb;--cs:#dbeafe}.k-green{--c:#059669;--cs:#d1fae5}.k-amber{--c:#d97706;--cs:#fef3c7}.k-red{--c:#e11d48;--cs:#ffe4e6}
    @container card (max-width:210px){
        .db-kpi-ico{width:34px;height:34px;border-radius:11px}
        .db-kpi-ico svg{width:18px;height:18px}
        .db-kpi-lbl{font-size:10.5px;letter-spacing:.06em}
        .db-kpi-foot{font-size:11.5px}
    }

    /* chips */
    .db-chips{display:flex;gap:10px;flex-wrap:wrap}
    .db-chip{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:#fff;border:1px solid var(--line);font-size:13px;color:#334155;white-space:nowrap}
    .db-chip i{width:10px;height:10px;border-radius:50%;flex:none}
    .db-chip b{font-family:var(--mono);font-size:14px;color:var(--ink);margin-left:auto}

    /* donut (ukuran mengikuti lebar kartu) */
    .db-row2{grid-template-columns:minmax(0,1fr)}
    .db-donut-wrap{display:flex;align-items:center;justify-content:center;gap:18px 24px;flex-wrap:wrap}
    .db-donut{--d:clamp(124px,46cqi,184px);position:relative;flex:none;width:var(--d);height:var(--d);border-radius:50%}
    .db-donut::after{content:"";position:absolute;inset:14%;border-radius:50%;background:#fff;box-shadow:inset 0 0 0 1px var(--line)}
    .db-donut-c{position:absolute;inset:0;z-index:1;display:flex;flex-direction:column;align-items:center;justify-content:center}
    .db-donut-c b{font-family:var(--mono);font-size:calc(var(--d)*.19);font-weight:800;line-height:1}
    .db-donut-c span{font-size:clamp(9.5px,calc(var(--d)*.065),11px);color:var(--muted);margin-top:4px;letter-spacing:.08em}
    .db-leg{display:grid;gap:8px;flex:1 1 140px;min-width:0;max-width:260px}
    .db-leg div{display:flex;align-items:center;gap:8px;font-size:13px;color:#334155}
    .db-leg i{width:10px;height:10px;border-radius:3px;flex:none}
    .db-leg b{margin-left:auto;font-family:var(--mono)}

    /* trend (tinggi & font ikut lebar kartu, 7 kolom selalu muat) */
    .db-trend{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:clamp(4px,2cqi,10px);align-items:end;height:clamp(150px,44cqi,220px)}
    .db-col{display:flex;flex-direction:column;align-items:center;gap:clamp(4px,1.4cqi,8px);height:100%;justify-content:flex-end;min-width:0}
    .db-stack{width:100%;max-width:44px;flex:1;display:flex;flex-direction:column-reverse;border-radius:clamp(7px,2cqi,12px);overflow:hidden;background:#f1f5f9}
    .db-stack span{display:block;min-height:0}
    .db-pct{font-family:var(--mono);font-size:clamp(8.5px,2.6cqi,12px);font-weight:800;color:#334155;letter-spacing:-.03em}
    .db-day{font-size:clamp(9.5px,2.6cqi,11.5px);color:var(--muted);text-align:center;line-height:1.2}
    .db-day b{display:block;color:var(--ink);font-size:clamp(10px,2.8cqi,12px)}
    .db-col.is-today .db-day b{color:var(--blue)}
    .db-col.is-today .db-stack{box-shadow:0 0 0 2px #bfdbfe}
    .db-tleg{display:flex;gap:6px 14px;flex-wrap:wrap;margin-top:14px;font-size:12px;color:var(--muted)}
    .db-tleg i{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:6px}

    /* pengumuman & list */
    .db-ann{display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr))}
    .db-ann-i{padding:12px 14px;border-radius:14px;background:#f8fafc;border:1px solid #e8eef7;min-width:0}
    .db-ann-i b{display:block;font-size:13.5px;margin-bottom:4px;overflow-wrap:anywhere}
    .db-ann-i small{display:flex;align-items:center;flex-wrap:wrap;gap:4px 8px;color:var(--muted);font-size:12px}
    .db-tag{font-family:var(--mono);font-size:10.5px;font-weight:800;letter-spacing:.06em;padding:2px 8px;border-radius:6px}
    .db-tag.on{background:#d1fae5;color:#047857}.db-tag.up{background:#dbeafe;color:#1d4ed8}
    .db-row3{grid-template-columns:minmax(0,1fr)}
    .db-li{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:14px;background:#f8fafc;border:1px solid #e8eef7;margin-bottom:8px}
    .db-av{position:relative;flex:none;width:38px;height:38px;border-radius:50%;overflow:hidden;display:grid;place-items:center;background:#e0e7ff;color:#3730a3;font-weight:800;font-size:13px}
    .db-av img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .db-li-main{min-width:0;flex:1}
    .db-li-main b{display:block;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .db-li-main small{display:block;font-family:var(--mono);font-size:11.5px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .db-pill{display:inline-block;font-family:var(--mono);font-size:11px;font-weight:800;padding:3px 10px;border-radius:999px;white-space:nowrap}
    .db-pill.ok{background:#d1fae5;color:#047857}.db-pill.warn{background:#fef3c7;color:#b45309}.db-pill.late{background:#ffe4e6;color:#be123c}
    .db-time{flex:none;font-family:var(--mono);font-size:12px;font-weight:700;color:#334155;text-align:right;white-space:nowrap}
    .db-time .db-pill{margin-top:3px}
    .db-empty{padding:26px 10px;text-align:center;color:var(--muted);font-size:13.5px}
    /* kartu sempit: waktu + status pindah ke baris bawah */
    @container card (max-width:330px){
        .db-li{flex-wrap:wrap;row-gap:8px}
        .db-time{flex:1 1 100%;display:flex;align-items:center;justify-content:space-between;gap:8px;text-align:left}
        .db-time br{display:none}
        .db-time .db-pill{margin:0;white-space:normal;text-align:right}
    }

    /* tabel timeline */
    .db-swipe{display:none;margin:-6px 0 10px;font-size:12px;color:var(--muted)}
    .db-tablewrap{min-width:0;max-width:100%}
    .db-tablewrap #datatable_wrapper{min-width:0;max-width:100%}
    .db-tablewrap .table-responsive{
        overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain;
        background:
            linear-gradient(to right,#fff 30%,rgba(255,255,255,0)),
            linear-gradient(to left,#fff 30%,rgba(255,255,255,0)),
            radial-gradient(farthest-side at 0 50%,rgba(15,23,42,.16),rgba(15,23,42,0)),
            radial-gradient(farthest-side at 100% 50%,rgba(15,23,42,.16),rgba(15,23,42,0));
        background-repeat:no-repeat;background-size:40px 100%,40px 100%,14px 100%,14px 100%;
        background-position:0 0,100% 0,0 0,100% 0;background-attachment:local,local,scroll,scroll}
    .db-tablewrap table{width:100%}
    .db-tablewrap .pagination,.db-tablewrap .dataTables_paginate ul{flex-wrap:wrap;row-gap:6px}
    .db-tablewrap .dataTables_info{padding-top:8px}

    @keyframes db-pulse{0%{box-shadow:0 0 0 0 rgba(110,231,183,.55)}70%,100%{box-shadow:0 0 0 9px rgba(110,231,183,0)}}
    @keyframes db-rise{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:none}}
    .db > *{animation:db-rise .55s cubic-bezier(.2,.8,.2,1) backwards}
    .db > *:nth-child(2){animation-delay:.06s}.db > *:nth-child(3){animation-delay:.12s}.db > *:nth-child(4){animation-delay:.18s}.db > *:nth-child(5){animation-delay:.24s}
    .db-card{transition:transform .2s,box-shadow .2s}
    @media(hover:hover){.db-card:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(15,23,42,.08)}.db-btn:hover{transform:translateY(-2px);filter:brightness(1.05)}}

    /* ---------- BREAKPOINT BERDASARKAN LEBAR KONTEN ---------- */
    /* >= 560: kartu & chip lega */
    @container db (min-width:560px){
        .db-actions{flex-wrap:nowrap}
    }
    /* >= 680: dua kolom (tablet portrait) */
    @container db (min-width:680px){
        .db-row3{grid-template-columns:repeat(2,minmax(0,1fr))}
        .db-row2{grid-template-columns:repeat(2,minmax(0,1fr))}
        .db-row2>:last-child{grid-column:1/-1}
    }
    /* >= 900: KPI 4 kolom */
    @container db (min-width:900px){
        .db-kpis{grid-template-columns:repeat(4,minmax(0,1fr))}
    }
    /* >= 1120: komposisi | tren | pengumuman sebaris */
    @container db (min-width:1120px){
        .db-row2{grid-template-columns:minmax(0,1fr) minmax(0,1.35fr) minmax(0,1fr)}
        .db-row2>:last-child{grid-column:auto}
    }
    /* ---- ke bawah ---- */
    @container db (max-width:759px){
        .db-swipe{display:block}
    }
    @container db (max-width:559px){
        .db-card{padding:16px;border-radius:18px}
        .db-hero{border-radius:20px}
        .db-hero-in{flex-direction:column;align-items:stretch}
        .db-hello{flex:0 0 auto}
        .db-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));width:100%}
        .db-phase{display:flex;border-radius:14px;margin-top:12px;font-size:12.5px}
        .db-chips{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .db-chip{padding:8px 12px;font-size:12.5px}
        .db-cta{width:100%}
        .db-tablewrap table td,.db-tablewrap table th{font-size:12px}
        .db-li{padding:8px 10px;gap:10px}
        .db-av{width:34px;height:34px}
    }
    @container db (max-width:339px){
        .db-kpis{grid-template-columns:minmax(0,1fr)}
        .db-chips{grid-template-columns:minmax(0,1fr)}
    }
    @media(prefers-reduced-motion:reduce){.db *{animation:none !important;transition:none !important}}
</style>

@endsection

@section('js')
    {!! $dataTable->scripts() !!}
@endsection

@section('content')
@php
    $user = auth()->user();
    $svg = fn ($d, $s = 22) => '<svg width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
    $icoUsers = '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>';
    $icoCheck = '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>';
    $icoX = '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" x2="22" y1="8" y2="13"/><line x1="22" x2="17" y1="8" y2="13"/>';
    $icoClock = '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>';
    $hour = (int) now()->format('G');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
@endphp

<div class="content">
<div class="db db-grid mt-6">

    @if ($dash ?? null)
        @php
            $t = $dash['today']; 
            $s = $dash['scan']['stats']; 
            $ph = $dash['scan']['phase']; 
            $total = max(1, $dash['total']);
            $late = $t['late'];
            $absent = $t['izin'] + $t['sakit'] + $t['alpa'];
        @endphp

        {{-- ============ HERO ============ --}}
        <section class="db-hero">
            <div class="db-hero-in">
                <div class="db-hello">
                    <small>{{ strtoupper($dash['now']->translatedFormat('l, d F Y')) }}</small>
                    <h1>{{ $greet }}, {{ $user->name ?? 'Admin' }} 👋</h1>
                    <p>{{ getConfig('app_name') }} &middot; ringkasan presensi hari ini.</p>
                    <span class="db-phase"><i></i> {{ $ph['label'] }} @if (!empty($ph['target'])) <code>sampai {{ $ph['target'] }}</code> @endif</span>
                </div>
                <div class="db-actions">
                    @if (Route::has('core.attendance.scan'))
                        <a class="db-btn solid" href="{{ route('core.attendance.scan') }}" target="_blank">{!! $svg('<path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>', 18) !!} Layar Scan</a>
                    @endif
                    @if (Route::has('std.student'))
                        <a class="db-btn ghost" href="{{ route('std.student') }}">{!! $svg($icoUsers, 18) !!} Data Siswa</a>
                    @endif
                </div>
            </div>
        </section>

        {{-- ============ KPI ============ --}}
        <section class="db-grid db-kpis">
            <div class="db-card db-cq db-kpi k-blue">
                <div class="db-kpi-top"><span class="db-kpi-lbl">Total Siswa</span><span class="db-kpi-ico">{!! $svg($icoUsers) !!}</span></div>
                <div class="db-kpi-num">{{ number_format($dash['total']) }}</div>
                <div class="db-kpi-foot">{{ $dash['classes'] }} kelas &middot; {{ $dash['personnel'] }} guru &amp; staff</div>
            </div>
            <div class="db-card db-cq db-kpi k-green">
                <div class="db-kpi-top"><span class="db-kpi-lbl">Hadir Hari Ini</span><span class="db-kpi-ico">{!! $svg($icoCheck) !!}</span></div>
                <div class="db-kpi-num">{{ number_format($t['hadir']) }}</div>
                <div class="db-kpi-foot"><span class="db-bar"><b style="width:{{ $dash['donut']['pct'] }}%"></b></span> {{ $dash['donut']['pct'] }}%</div>
            </div>
            <div class="db-card db-cq db-kpi k-amber">
                <div class="db-kpi-top"><span class="db-kpi-lbl">Belum Hadir</span><span class="db-kpi-ico">{!! $svg($icoX) !!}</span></div>
                <div class="db-kpi-num">{{ number_format($s['belum_hadir']) }}</div>
                <div class="db-kpi-foot">{{ number_format($s['keluar']) }} siswa sudah check out</div>
            </div>
            <div class="db-card db-cq db-kpi k-red">
                <div class="db-kpi-top"><span class="db-kpi-lbl">Terlambat</span><span class="db-kpi-ico">{!! $svg($icoClock) !!}</span></div>
                <div class="db-kpi-num">{{ number_format($late) }}</div>
                <div class="db-kpi-foot">+ {{ $t['tol'] }} dalam toleransi</div>
            </div>
        </section>

        <div class="db-chips">
            <span class="db-chip"><i style="background:#10b981"></i> Tepat Waktu <b>{{ $t['ontime'] }}</b></span>
            <span class="db-chip"><i style="background:#f59e0b"></i> Toleransi <b>{{ $t['tol'] }}</b></span>
            <span class="db-chip"><i style="background:#38bdf8"></i> Izin <b>{{ $t['izin'] }}</b></span>
            <span class="db-chip"><i style="background:#8b5cf6"></i> Sakit <b>{{ $t['sakit'] }}</b></span>
            <span class="db-chip"><i style="background:#c31c78"></i> Alpa <b>{{ $t['alpa'] }}</b></span>
            <span class="db-chip"><i style="background:#475569"></i> Bebas <b>{{ $t['bebas'] }}</b></span>
            <span class="db-chip"><i style="background:#f43f5e"></i> Pulang Awal <b>{{ $s['lebih_awal'] }}</b></span>
        </div>

        {{-- ============ KOMPOSISI | TREN | PENGUMUMAN ============ --}}
        <section class="db-grid db-row2">
            <div class="db-card db-cq">
                <div class="db-h"><div><h3>Komposisi Kehadiran</h3><small>Hari ini</small></div></div>
                <div class="db-donut-wrap">
                    <div class="db-donut" style="background:{{ $dash['donut']['gradient'] }}">
                        <div class="db-donut-c"><b>{{ $dash['donut']['pct'] }}%</b><span>HADIR</span></div>
                    </div>
                    <div class="db-leg">
                        @foreach ($dash['donut']['segments'] as $seg)
                            <div><i style="background:{{ $seg['color'] }}"></i>{{ $seg['label'] }}<b>{{ $seg['count'] }}</b></div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="db-card db-cq">
                <div class="db-h"><div><h3>Tren 7 Hari</h3><small>Persentase kehadiran per hari</small></div></div>
                <div class="db-trend">
                    @foreach ($dash['trend'] as $d)
                        @php $b = $d['base']; @endphp
                        <div class="db-col {{ $loop->last ? 'is-today' : '' }}" title="{{ $d['date'] }}: {{ $d['hadir'] }} hadir dari {{ $b }}">
                            <span class="db-pct">{{ $d['hadir'] ? $d['present_pct'].'%' : '–' }}</span>
                            <div class="db-stack">
                                <span style="height:{{ $d['ontime'] / $b * 100 }}%;background:#10b981"></span>
                                <span style="height:{{ $d['tol'] / $b * 100 }}%;background:#f59e0b"></span>
                                <span style="height:{{ $d['late'] / $b * 100 }}%;background:#f43f5e"></span>
                                <span style="height:{{ ($d['izin'] + $d['sakit']) / $b * 100 }}%;background:#38bdf8"></span>
                                <span style="height:{{ $d['alpa'] / $b * 100 }}%;background:#475569"></span>
                            </div>
                            <div class="db-day">{{ $d['label'] }}<b>{{ $d['day'] }}</b></div>
                        </div>
                    @endforeach
                </div>
                <div class="db-tleg">
                    <span><i style="background:#10b981"></i>Tepat waktu</span><span><i style="background:#f59e0b"></i>Toleransi</span>
                    <span><i style="background:#f43f5e"></i>Terlambat</span><span><i style="background:#38bdf8"></i>Izin/Sakit</span><span><i style="background:#475569"></i>Alpa</span>
                </div>
            </div>

            <div class="db-card db-cq">
                <div class="db-h"><div><h3>Pengumuman</h3><small>Kalender akademik</small></div></div>
                <div class="db-ann">
                    @forelse ($dash['announcements'] as $a)
                        <div class="db-ann-i">
                            <b>{{ $a['title'] }}</b>
                            <small><span class="db-tag {{ $a['badge'] === 'BERLANGSUNG' ? 'on' : 'up' }}">{{ $a['badge'] }}</span> {{ $a['range'] }}</small>
                        </div>
                    @empty
                        <div class="db-empty">Belum ada pengumuman baru.</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- ============ PRESENSI TERBARU | PERLU PERHATIAN ============ --}}
        <section class="db-grid db-row3">
            <div class="db-card db-cq">
                <div class="db-h"><div><h3>Presensi Terbaru</h3><small>Siswa yang baru melakukan scan</small></div></div>
                @forelse ($dash['latest'] as $i)
                    @php $in = strtolower((string) $i['status_in']); $cls = $in === 'lambat' ? 'late' : ($in === 'toleransi' ? 'warn' : 'ok'); @endphp
                    <div class="db-li">
                        <span class="db-av">{{ strtoupper(mb_substr($i['name'], 0, 1)) }}@if ($i['avatar'])<img src="{{ $i['avatar'] }}" alt="" onerror="this.remove()">@endif</span>
                        <div class="db-li-main"><b>{{ $i['name'] }}</b><small>{{ $i['class'] }}</small></div>
                        <div class="db-time">{{ $i['time_in'] ?? '--:--:--' }}<br><span class="db-pill {{ $cls }}">{{ $i['label_in'] === 'On Time' ? 'Tepat Waktu' : $i['label_in'] }}</span></div>
                    </div>
                @empty
                    <div class="db-empty">Belum ada siswa yang melakukan presensi hari ini.</div>
                @endforelse
            </div>

            <div class="db-card db-cq">
                <div class="db-h"><div><h3>Perlu Perhatian</h3><small>Terlambat &amp; dalam toleransi</small></div></div>
                @forelse ($dash['attention'] as $i)
                    @php $in = strtolower((string) $i['status_in']); @endphp
                    <div class="db-li">
                        <span class="db-av">{{ strtoupper(mb_substr($i['name'], 0, 1)) }}@if ($i['avatar'])<img src="{{ $i['avatar'] }}" alt="" onerror="this.remove()">@endif</span>
                        <div class="db-li-main"><b>{{ $i['name'] }}</b><small>{{ $i['class'] }}</small></div>
                        <div class="db-time">{{ $i['time_in'] ?? '--:--:--' }}<br><span class="db-pill {{ $in === 'lambat' ? 'late' : 'warn' }}">{{ $in === 'lambat' ? 'Terlambat' : 'Toleransi' }} {{ $i['label_in'] }}</span></div>
                    </div>
                @empty
                    <div class="db-empty">Tidak ada siswa terlambat hari ini. 🎉</div>
                @endforelse
            </div>
        </section>
    @endif

    {{-- ============ TIMELINE PRESENSI (tabel) ============ --}}
    <section class="db-card">
        <div class="db-h">
            <div>
                <h3>Timeline Presensi</h3>
                <small>{{ $today }}</small>
            </div>
        </div>
        <p class="db-swipe">↔ Geser tabel ke samping untuk melihat semua kolom</p>
        <div class="db-tablewrap">
            {{ $dataTable->table() }}
        </div>
    </section>

</div>
</div>
@endsection