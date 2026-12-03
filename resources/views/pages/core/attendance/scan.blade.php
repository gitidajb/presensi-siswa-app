@extends('layouts.fronts.daily')

@section('title', 'Dashboard Digital Student Record')

@section('css')
<style>
    /* ============ SCAN DASHBOARD — tampilan saja (tanpa logika) ============
       Warna aksen mengikuti tema: rgba(var(--ds-primary-rgb), 1) seperti halaman pendaftaran. */
    .scan-page{
        --p-rgb:var(--ds-primary-rgb,37,99,235);
        --p:rgba(var(--p-rgb),1);
        --ink:#0f172a;--muted:#64748b;--faint:#94a3b8;
        --green:#047857;--green-soft:#ecfdf5;--green-line:#a7f3d0;
        --red:#b91c1c;--red-soft:#fff1f2;--red-line:#fecdd3;
        --amber:#b45309;--amber-soft:#fffbeb;--amber-line:#fde68a;
        --navy:#0f2a6b;
        --mono:ui-monospace,SFMono-Regular,Menlo,Consolas,"Liberation Mono",monospace;
        position:relative;width:100vw;max-width:100vw;margin-left:calc(50% - 50vw);
        background:#f8fafc;color:var(--ink);padding:36px 0 56px;
        font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
    }
    body{overflow-x:clip}
    .scan-page:fullscreen{overflow:auto;padding-top:28px}
    .scan-wrap{max-width:1800px;margin:0 auto;padding:0 clamp(16px,4.3vw,64px)}
    .scan-page svg{flex:none}

    /* ---------- Header ---------- */
    .sc-head{display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap}
    .sc-brand{display:flex;align-items:center;gap:18px;min-width:0}
    .sc-logo{width:72px;height:72px;border-radius:50%;background:#fff;object-fit:cover;box-shadow:0 6px 18px rgba(15,23,42,.14)}
    .sc-title{margin:0;font-size:clamp(22px,2.6vw,34px);line-height:1.1;font-weight:800;letter-spacing:-.01em;
        background:linear-gradient(90deg,#1d4ed8,#0ea5a4,#10b981,#0ea5a4,#1d4ed8) 0 0/200% 100%;animation:sc-shine 7s linear infinite;-webkit-background-clip:text;background-clip:text;color:transparent}
    .sc-sub{margin:6px 0 0;font-family:var(--mono);font-size:clamp(13px,1.3vw,18px);font-weight:600;
        background:linear-gradient(90deg,#2563eb,#0d9488);-webkit-background-clip:text;background-clip:text;color:transparent}
    .sc-head-right{display:flex;align-items:center;gap:28px;flex-wrap:wrap}
    .sc-fs{border:0;cursor:pointer;color:#fff;font-weight:800;font-size:14px;letter-spacing:.04em;padding:14px 24px;border-radius:14px;
        background:linear-gradient(90deg,#2563eb,#10b981);box-shadow:0 8px 20px rgba(37,99,235,.28);transition:filter .15s,transform .15s}
    .sc-fs:hover{filter:brightness(1.06);transform:translateY(-1px)}
    .sc-fs:focus-visible{outline:3px solid rgba(var(--p-rgb),.3);outline-offset:2px}
    .sc-date{text-align:right}
    .sc-date strong{display:block;font-size:clamp(16px,1.6vw,21px);font-weight:800;color:var(--ink)}
    .sc-online{display:inline-flex;align-items:center;gap:8px;margin-top:4px;font-family:var(--mono);font-size:14px;color:#334155}
    .sc-online i{width:12px;height:12px;border-radius:50%;background:#6ee7b7;box-shadow:0 0 0 4px rgba(110,231,183,.35)}
    .sc-clock{font-family:var(--mono);font-size:clamp(34px,3.6vw,52px);font-weight:800;line-height:1;letter-spacing:.02em;
        padding:16px 26px;border-radius:22px;background:#fff;border:1px solid #e2e8f0;box-shadow:0 6px 18px rgba(15,23,42,.05);
        background-image:linear-gradient(90deg,#1d4ed8,#10b981);-webkit-background-clip:text;background-clip:text;color:transparent;
        position:relative}

    /* ---------- Grid ---------- */
    .sc-row{display:grid;gap:30px;margin-top:30px}
    .sc-row-top{grid-template-columns:repeat(3,minmax(0,1fr))}
    .sc-row-mid{grid-template-columns:repeat(2,minmax(0,1fr));gap:36px}
    .sc-row-bot{grid-template-columns:repeat(4,minmax(0,1fr))}
    @media(max-width:1100px){
        .sc-row-top,.sc-row-bot{grid-template-columns:1fr}
        .sc-row-mid{grid-template-columns:1fr}
    }

    /* ---------- Hari jadwal khusus (ujian): .has-special dipasang di #scan-page ---------- */
    .scan-page:not(.has-special) .sc-sp{display:none !important}
    .has-special .sc-row-top{grid-template-columns:repeat(4,minmax(0,1fr))}
    .has-special .sc-row-mid{grid-template-columns:minmax(0,2fr) minmax(0,1fr)}   /* 2|2|2|2|4 dari 12 kolom */
    .has-special .sc-stats{grid-template-columns:repeat(4,minmax(0,1fr))}
    .has-special .sc-stat.sc-spstat{grid-column:span 2}
    .sc-spstat{background:linear-gradient(180deg,#fff,#eff6ff);border-color:#bfdbfe;gap:14px}
    .sc-spstat .sp-head{display:flex;align-items:center;gap:12px;min-width:0}
    .sc-spstat .sc-bubble{background:#dbeafe;color:#1d4ed8}
    .sc-spstat .sp-grid{display:grid;grid-template-columns:repeat(4,auto);gap:6px 18px;text-align:center}
    .sc-spstat .num{color:#1d4ed8}
    .sc-spstat .cap{margin-top:2px;font-family:var(--mono);font-size:11px;letter-spacing:.06em;color:#475569;text-transform:uppercase}
    #ann-text{max-height:9.5em;overflow:auto}
    @media(max-width:1100px){
        .has-special .sc-row-top,.has-special .sc-row-mid,.has-special .sc-row-bot{grid-template-columns:1fr}
    }
    @media(max-width:700px){
        .has-special .sc-stats{grid-template-columns:1fr}
        .has-special .sc-stat.sc-spstat{grid-column:auto}
    }

    /* ---------- Kartu dasar ---------- */
    .sc-card{position:relative;overflow:hidden;border-radius:28px;background:#fff;border:1.5px solid #dbe4f3;padding:26px 30px;
        box-shadow:0 10px 30px rgba(15,23,42,.04)}
    .sc-chip{display:inline-flex;align-items:center;gap:10px;font-family:var(--mono);font-size:14px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .sc-chip .ico{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:#eef2ff;color:#334155}

    /* RFID scanner */
    .sc-scan{background:linear-gradient(180deg,#fff,#f1f6ff);display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:243px}
    .sc-scan .sc-chip{color:#0f2a6b}
    .sc-input-wrap{position:relative;width:100%;margin-top:14px}
    .sc-input-wrap svg{margin-top: -10px}
    .sc-input{width:100%;height:80px;border-radius:20px;border:2.5px solid rgba(var(--p-rgb),.55);background:#fff;text-align:center;
        font-family:var(--mono);font-size:clamp(18px,1.9vw,26px);font-weight:600;letter-spacing:.28em;color:#0f172a;padding:0 64px;outline:0;
        box-shadow:inset 0 2px 6px rgba(15,23,42,.04);transition:box-shadow .15s,border-color .15s}
    .sc-input::placeholder{color:#94a3b8;letter-spacing:.28em}
    .sc-input:focus{border-color:var(--p);box-shadow:0 0 0 5px rgba(var(--p-rgb),.16)}
    .sc-input-ico{position:absolute;right:20px;top:50%;transform:translateY(-50%);color:#64748b;pointer-events:none}
    .sc-ready{display:inline-flex;align-items:center;gap:8px;margin-top:-14px;position:relative;z-index:1;padding:7px 18px;border-radius:999px;
        background:#ecfdf5;border:1.5px solid var(--green-line);color:var(--green);font-family:var(--mono);font-size:13px;font-weight:800;letter-spacing:.06em}
    .sc-ready i{width:18px;height:18px;border-radius:50%;background:#a7f3d0}

    /* Menunggu scan */
    .sc-wait{background:linear-gradient(180deg,#fff,#f4f7ff);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;min-height:243px}
    .sc-wait .big{width:58px;height:58px;border-radius:50%;background:#eef1f6;display:grid;place-items:center;color:#94a3b8;margin-bottom:22px}
    .sc-wait h3{margin:0;font-size:18px;font-weight:800;letter-spacing:.1em;color:#1e293b}
    .sc-wait p{margin:8px 0 0;font-size:15px;color:var(--muted)}

    /* Segera check out */
    .sc-out{--t:#047857;--t-dk:#065f46;--t-soft:#d1fae5;--t-bg:#effcf6;--t-line:#a7f3d0;--t-water:rgba(16,185,129,.09);
        background:linear-gradient(180deg,#fff,var(--t-bg));border-color:var(--t-line);min-height:243px}
    .sc-out[data-tone="info"]{--t:#1d4ed8;--t-dk:#1e3a8a;--t-soft:#dbeafe;--t-bg:#eff6ff;--t-line:#bfdbfe;--t-water:rgba(37,99,235,.09)}
    .sc-out[data-tone="warn"]{--t:#b45309;--t-dk:#92400e;--t-soft:#fde8b0;--t-bg:#fffbeb;--t-line:#fde68a;--t-water:rgba(217,119,6,.11)}
    .sc-out[data-tone="closed"]{--t:#be123c;--t-dk:#9f1239;--t-soft:#ffe4e6;--t-bg:#fff3f4;--t-line:#fecdd3;--t-water:rgba(225,29,72,.08)}
    .sc-out[data-tone="idle"]{--t:#475569;--t-dk:#334155;--t-soft:#e2e8f0;--t-bg:#f4f7fc;--t-line:#dbe4f3;--t-water:rgba(100,116,139,.09)}
    .sc-out-top{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .sc-out .sc-chip{color:var(--t-dk)}
    .sc-out .sc-chip .ico{background:var(--t-soft);color:var(--t)}
    .sc-target{font-family:var(--mono);font-size:13px;font-weight:600;color:#475569;background:#f1f5f9;padding:5px 12px;border-radius:8px}
    .sc-count{margin-top:16px;font-family:var(--mono);font-size:clamp(48px,5vw,76px);line-height:1;font-weight:800;letter-spacing:.03em;color:var(--t)}
    .sc-out-note{margin:18px 0 0;font-size:16px;color:#475569}
    .sc-water{position:absolute;right:-6px;bottom:-26px;font-size:112px;font-weight:900;letter-spacing:.02em;color:var(--t-water);pointer-events:none;user-select:none}

    /* ---------- Statistik ---------- */
    .sc-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:30px}
    @media(max-width:700px){.sc-stats{grid-template-columns:1fr}}
    .sc-stat{position:relative;overflow:hidden;border-radius:26px;border:1.5px solid #dbe4f3;background:#fff;padding:16px 20px;min-height:104px;
        display:flex;align-items:center;justify-content:space-between;gap:10px}
    .sc-stat .lbl{font-family:var(--mono);font-size:14px;font-weight:800;letter-spacing:.1em;color:#1e293b;text-transform:uppercase}
    .sc-stat .num{font-family:var(--mono);font-size:clamp(40px,3.6vw,56px);line-height:1.05;font-weight:800;color:var(--navy)}
    .sc-bubble{width:62px;height:62px;border-radius:18px;display:grid;place-items:center;flex:none}
    .sc-total{background:linear-gradient(180deg,#fff,#f3f7ff);border-color:#cfe0ff}
    .sc-total .sc-bubble{background:#dbeafe;color:#1d4ed8}
    .sc-tol{background:linear-gradient(180deg,#fffef8,#fff8e1);border-color:var(--amber-line)}
    .sc-tol .num{color:var(--amber)}
    .sc-tol .sc-bubble{background:#fde8b0;color:#d97706}

    /* IN vs OUT */
    .sc-vs{position:relative;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;justify-items:center;padding:16px 12px}
    .sc-vs::before{content:"VS";position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);font-size:86px;font-weight:900;color:rgba(15,23,42,.045);pointer-events:none}
    .sc-vs .side{text-align:center;position:relative;z-index:1}
    .sc-vs .num{margin-top:6px}
    .sc-vs .cap{margin-top:4px;font-family:var(--mono);font-size:12.5px;letter-spacing:.06em;color:#475569}
    .sc-vs .sc-bubble{width:52px;height:52px;border-radius:16px;position:relative;z-index:1}
    .tag{display:inline-block;font-family:var(--mono);font-size:12px;font-weight:800;letter-spacing:.14em;padding:4px 12px;border-radius:8px}
    .tag-in{background:#d1fae5;color:#047857}
    .tag-out{background:#ffe4e6;color:#be123c}
    .tag-neu{background:#dbeafe;color:#1d4ed8}
    .tag-izn{background:#fef3c7;color:#b45309}
    .tag-skt{background:#ede9fe;color:#6d28d9}
    .sc-vs.g{background:linear-gradient(180deg,#fff,#effcf6);border-color:var(--green-line)}
    .sc-vs.g .num{color:var(--green)}
    .sc-vs.g .sc-bubble{background:#bbf7d0;color:#047857}
    .sc-vs.n{background:linear-gradient(180deg,#fff,#f4f7fc)}
    .sc-vs.n .sc-bubble{background:#e2e8f0;color:#475569}
    .sc-vs.r{background:linear-gradient(180deg,#fff,#fff3f4);border-color:var(--red-line)}
    .sc-vs.r .num{color:var(--red)}
    .sc-vs.r .sc-bubble{background:#fecdd3;color:#e11d48}

    /* ---------- Pengumuman ---------- */
    .sc-ann{padding:20px 24px;display:flex;flex-direction:column;gap:14px;min-height:0}
    .sc-ann-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .sc-ann-title{display:flex;align-items:center;gap:16px;min-width:0}
    .sc-ann-title .bubble{width:54px;height:54px;border-radius:16px;background:#fff1d6;color:#ea580c;display:grid;place-items:center}
    .sc-ann-title small{display:block;font-family:var(--mono);font-size:13px;font-weight:800;letter-spacing:.12em;color:#ea580c}
    .sc-ann-title h2{margin:2px 0 0;font-size:clamp(20px,2vw,28px);font-weight:800;color:#0f172a;letter-spacing:-.01em}
    .sc-pager{display:flex;align-items:center;gap:12px;font-family:var(--mono);font-weight:700;color:#334155}
    .sc-pager button{width:42px;height:42px;border-radius:50%;border:1.5px solid #e2e8f0;background:#fff;display:grid;place-items:center;color:#334155;cursor:pointer}
    .sc-pager button:hover{background:#f1f5f9}
    .sc-ann-box{flex:1;border:1.5px solid #e2e8f0;border-radius:22px;background:#f8fafc;padding:18px 20px}
    .sc-ann-meta{display:flex;align-items:center;justify-content:space-between;gap:10px}
    .sc-badge{font-family:var(--mono);font-size:15px;font-weight:800;letter-spacing:.06em;color:#1d4ed8;background:#dbeafe;border:1px solid #bfdbfe;padding:6px 14px;border-radius:8px}
    .sc-ann-date{display:inline-flex;align-items:center;gap:8px;font-family:var(--mono);font-size:14px;color:#334155}
    .sc-ann-text{margin:14px 0 0;font-size:17px;color:#1e293b}
    .sc-ann-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;font-family:var(--mono);font-size:14px;color:#475569}
    .sc-ann-foot span{display:inline-flex;align-items:center;gap:8px}
    .sc-ann-foot i{position:relative;overflow:hidden;width:36px;height:10px;border-radius:999px;background:#fde8b0}
    .sc-ann-foot i b{position:absolute;inset:0;border-radius:inherit;background:#f59e0b;transform-origin:left center}

    /* ---------- Timeline ---------- */
    .sc-tl{min-height:543px;padding:24px 28px;display:flex;flex-direction:column}
    .sc-tl-head{display:flex;align-items:center;gap:16px}
    .sc-tl-head .bubble{width:58px;height:58px;border-radius:18px;display:grid;place-items:center;flex:none}
    .sc-tl-head small{display:flex;align-items:center;gap:8px;font-family:var(--mono);font-size:13px;font-weight:800;letter-spacing:.12em}
    .sc-tl-head small i{width:16px;height:16px;border-radius:50%}
    .sc-tl-head h2{margin:2px 0 0;font-size:clamp(20px,2vw,28px);font-weight:800;letter-spacing:-.01em}
    .sc-tl-body{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:10px 6px 40px}
    .sc-tl-body .emo{font-size:40px;line-height:1;margin-bottom:34px}
    .sc-tl-body p{margin:0;font-size:clamp(20px,1.9vw,28px);line-height:1.65;font-style:italic;font-weight:500;color:#64748b}
    .sc-tl.amber .bubble{background:#fff1d6;color:#ea580c}
    .sc-tl.amber small{color:#c2410c}.sc-tl.amber small i{background:#f59e0b}.sc-tl.amber h2{color:#b45309}
    .sc-tl.red .bubble{background:#ffe4e6;color:#e11d48}
    .sc-tl.red small{color:#be123c}.sc-tl.red small i{background:#dc2626}.sc-tl.red h2{color:#be123c}
    .sc-tl.blue .bubble{background:#dbeafe;color:#1d4ed8}
    .sc-tl.blue small{color:#1d4ed8}.sc-tl.blue small i{background:#2563eb}.sc-tl.blue h2{color:#1e40af}
    .sc-tl.green .bubble{background:#d1fae5;color:#047857}
    .sc-tl.green small{color:#047857}.sc-tl.green small i{background:#047857}.sc-tl.green h2{color:#047857}

    /* ============ MODE FULL LAYAR (kiri-kanan-atas-bawah) ============ */
    .scan-page:fullscreen,.scan-page:-webkit-full-screen{margin-left:0;width:100%;max-width:100%;background:#f8fafc}

    /* ============ DESKTOP: penuh satu layar, font & spasi diperkecil agar muat tanpa scroll ============ */
    @media(min-width:1101px){
        html,body{overflow:hidden !important;height:100%}
        .scan-page{position:fixed;inset:0;z-index:1000;width:100vw;max-width:100vw;margin-left:0;height:100vh;height:100dvh;min-height:0;padding:clamp(20px,2.6vh,32px) 0;display:flex;flex-direction:column;overflow:hidden}
        .scan-page:fullscreen{height:100vh;overflow:hidden;padding:clamp(20px,2.6vh,32px) 0}
        .scan-wrap{max-width:none;width:100%;flex:1 1 auto;min-height:0;display:flex;flex-direction:column;padding:0 clamp(28px,3vw,56px)}

        .sc-row{gap:14px;margin-top:12px}
        .sc-row-top{flex:0 0 auto}
        .sc-row-mid{flex:0 0 auto;min-height:0;gap:14px;align-items:stretch}
        .sc-row-bot{flex:1 1 0;min-height:0}

        /* Header */
        .sc-head{gap:12px;flex-wrap:nowrap}
        .sc-brand{gap:12px}
        .sc-logo{width:48px;height:48px;box-shadow:0 3px 10px rgba(15,23,42,.14)}
        .sc-title{font-size:clamp(16px,1.6vw,24px)}
        .sc-sub{margin-top:2px;font-size:clamp(10px,.9vw,13px)}
        .sc-head-right{gap:16px;flex-wrap:nowrap}
        .sc-fs{font-size:11px;padding:9px 16px;border-radius:10px;box-shadow:0 4px 12px rgba(37,99,235,.25)}
        .sc-date strong{font-size:clamp(12px,1.1vw,15px)}
        .sc-online{font-size:11px;margin-top:2px;gap:6px}
        .sc-online i{width:8px;height:8px;box-shadow:0 0 0 3px rgba(110,231,183,.35)}
        .sc-clock{font-size:clamp(22px,2.3vw,32px);padding:8px 16px;border-radius:14px}

        /* Kartu */
        .sc-card{border-radius:18px;padding:14px 18px}
        .sc-chip{font-size:11px;gap:8px}
        .sc-chip .ico{width:30px;height:30px;border-radius:9px}
        .sc-chip .ico svg{width:16px;height:16px}
        .sc-scan,.sc-wait,.sc-out{min-height:0}

        .sc-input-wrap{margin-top:10px}
        .sc-input{height:54px;border-radius:14px;border-width:2px;font-size:clamp(14px,1.3vw,18px);padding:0 44px}
        .sc-input-ico{width:22px;height:22px;right:14px}
        .sc-ready{font-size:10px;padding:4px 12px;margin-top:-10px;gap:6px}
        .sc-ready i{width:12px;height:12px}

        .sc-wait .big{width:42px;height:42px;margin-bottom:10px}
        .sc-wait .big svg{width:20px;height:20px}
        .sc-wait h3{font-size:14px}
        .sc-wait p{font-size:12px;margin-top:4px}

        .sc-target{font-size:10.5px;padding:3px 8px}
        .sc-count{margin-top:8px;font-size:clamp(32px,3.2vw,48px)}
        .sc-out-note{margin-top:8px;font-size:12px}
        .sc-water{font-size:72px;bottom:-16px}

        /* Statistik */
        .sc-stats{gap:12px;grid-template-rows:repeat(2,auto)}
        .sc-stat{min-height:0;border-radius:18px;padding:12px 16px}
        .sc-stat .lbl{font-size:11px}
        .sc-stat .num{font-size:clamp(24px,2.3vw,34px)}
        .sc-bubble{width:40px;height:40px;border-radius:12px}
        .sc-bubble svg{width:20px;height:20px}
        .sc-vs{padding:8px 6px}
        .sc-vs::before{font-size:54px}
        .sc-vs .sc-bubble{width:34px;height:34px;border-radius:10px}
        .sc-vs .sc-bubble svg{width:18px;height:18px}
        .sc-vs .cap{font-size:10px;margin-top:2px}
        .tag{font-size:10px;padding:2px 8px}

        /* Pengumuman */
        .sc-ann{min-height:0;padding:14px 18px;gap:10px;justify-content:space-between}
        .sc-ann-title{gap:10px}
        .sc-ann-title .bubble{width:38px;height:38px;border-radius:11px}
        .sc-ann-title .bubble svg{width:20px;height:20px}
        .sc-ann-title small{font-size:10px}
        .sc-ann-title h2{font-size:clamp(14px,1.4vw,19px)}
        .sc-pager{gap:8px;font-size:12px}
        .sc-pager button{width:30px;height:30px}
        .sc-pager button svg{width:14px;height:14px}
        .sc-ann-box{border-radius:14px;padding:12px 14px;overflow:auto}
        .sc-badge{font-size:11px;padding:4px 10px}
        .sc-ann-date{font-size:11px;gap:6px}
        .sc-ann-date svg{width:13px;height:13px}
        .sc-ann-text{font-size:13px;margin-top:8px}
        .sc-ann-foot{font-size:11px}
        .sc-ann-foot svg{width:13px;height:13px}
        .sc-ann-foot i{width:28px;height:8px}

        /* Timeline */
        .sc-tl{min-height:0;padding:14px 18px}
        .sc-tl-head{gap:10px}
        .sc-tl-head .bubble{width:40px;height:40px;border-radius:12px}
        .sc-tl-head .bubble svg{width:20px;height:20px}
        .sc-tl-head small{font-size:10px;gap:6px}
        .sc-tl-head small i{width:11px;height:11px}
        .sc-tl-head h2{font-size:clamp(14px,1.4vw,19px)}
        .sc-tl-body{padding:6px 4px 10px;overflow:auto;min-height:0}
        .sc-tl-body .emo{font-size:28px;margin-bottom:12px}
        .sc-tl-body p{font-size:clamp(13px,1.2vw,17px);line-height:1.5}
    }

    /* ============ DATA DINAMIS (AJAX): hasil scan, daftar timeline, status server ============ */
    .sc-online.off{color:#be123c}
    .sc-online.off i{background:#fb7185;box-shadow:0 0 0 4px rgba(251,113,133,.3)}

    /* Avatar (inisial + foto; foto dilepas bila gagal dimuat) */
    .sc-av{position:relative;flex:none;width:64px;height:64px;border-radius:50%;overflow:hidden;display:grid;place-items:center;
        background:#e0e7ff;color:#3730a3;font-weight:800;font-size:22px;border:3px solid #fff;box-shadow:0 4px 14px rgba(15,23,42,.14)}
    .sc-av img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}

    /* Kartu hasil scan */
    .sc-wait.is-result{align-items:stretch;justify-content:center;text-align:left}
    .sc-res{display:flex;flex-direction:column;gap:10px;width:100%;min-width:0}
    .sc-res-top{display:flex;align-items:center;gap:14px;min-width:0}
    .sc-res-id{min-width:0}
    .sc-res-name{font-size:clamp(15px,1.5vw,22px);font-weight:800;color:var(--ink);line-height:1.15;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .sc-res-class{margin-top:2px;font-family:var(--mono);font-size:12px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .sc-res-badge{display:inline-flex;align-self:flex-start;padding:5px 12px;border-radius:999px;font-family:var(--mono);font-weight:800;font-size:12px;letter-spacing:.05em}
    .sc-res-times{display:flex;gap:22px;font-family:var(--mono);font-size:13px;font-weight:700;color:#334155}
    .sc-res-times b{display:block;font-size:10px;letter-spacing:.12em;color:var(--faint)}
    .sc-res-msg{font-size:12px;color:var(--muted)}
    .sc-wait.tone-ok{border-color:var(--green-line);background:linear-gradient(180deg,#fff,#effcf6)}
    .sc-wait.tone-ok .sc-res-badge{background:#d1fae5;color:#047857}
    .sc-wait.tone-warn{border-color:var(--amber-line);background:linear-gradient(180deg,#fff,#fffbeb)}
    .sc-wait.tone-warn .sc-res-badge{background:#fde8b0;color:#b45309}
    .sc-wait.tone-bad{border-color:var(--red-line);background:linear-gradient(180deg,#fff,#fff3f4)}
    .sc-wait.tone-bad .sc-res-badge{background:#fecdd3;color:#be123c}

    /* Daftar timeline */
    .sc-tl-body.has-list{justify-content:flex-start;align-items:stretch;text-align:left;padding:8px 2px}
    /* Daftar timeline: Check In | Check Out */
    .sc-li{display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;padding:10px 12px;margin-bottom:10px;border-radius:14px;
        background:#fff;border:1px solid #e8eef7;box-shadow:0 2px 8px rgba(15,23,42,.04)}
    .sc-li .sc-av{width:34px;height:34px;font-size:12px;border-width:2px;box-shadow:none}
    .sc-li-main{min-width:0;flex:1}
    .sc-li-name{font-size:13px;font-weight:700;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sc-li-sub{font-family:var(--mono);font-size:11px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

    /* Check In | Check Out */
    .sc-li-time{flex:0 0 100%;display:grid;grid-template-columns:1fr 1fr;border-radius:12px;overflow:hidden;
        border:1px solid #e8eef7;background:#f8fafc}
    .sc-slot{--c:#047857;--cs:#d1fae5;position:relative;padding:7px 10px 8px;display:flex;flex-direction:column;gap:3px;min-width:0}
    .sc-slot + .sc-slot{border-left:1px dashed #cbd5e1}
    /* .sc-slot::before{content:"";position:absolute;left:0;right:0;top:0;height:3px;background:var(--c);opacity:.85} */
    .sc-slot.t-warn{--c:#d97706;--cs:#fde8b0}
    .sc-slot.t-late{--c:#be123c;--cs:#ffe4e6}
    .sc-slot.t-none{--c:#94a3b8;--cs:#e2e8f0}
    .sc-slot-head{display:flex;align-items:center;gap:6px;font-family:var(--mono);font-size:9.5px;letter-spacing:.12em;color:#64748b}
    .sc-slot-head b{font-weight:800}
    .sc-slot-ico{width:18px;height:18px;border-radius:6px;display:grid;place-items:center;background:var(--cs);color:var(--c)}
    .sc-slot-time{font-family:var(--mono);font-size:15px;font-weight:800;line-height:1.1;color:var(--c);letter-spacing:.02em}
    .sc-slot.t-none .sc-slot-time{color:#cbd5e1}
    .sc-slot-chip{align-self:flex-start;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
        font-family:var(--mono);font-size:10px;font-weight:800;padding:2px 8px;border-radius:999px;background:var(--cs);color:var(--c)}
    .sc-slot.t-none .sc-slot-chip{background:transparent;color:#94a3b8;font-weight:600;padding-left:0}

    
    @media(min-width:1101px){
        .sc-li{padding:7px 9px;margin-bottom:7px;border-radius:12px;gap:6px 8px}
        .sc-li .sc-av{width:28px;height:28px;font-size:11px}
        .sc-li-name{font-size:12px}
        .sc-li-sub{font-size:10px}
        .sc-slot{padding:5px 8px 6px;gap:2px}
        .sc-slot-head{font-size:8.5px}
        .sc-slot-ico{width:15px;height:15px;border-radius:5px}
        .sc-slot-ico svg{width:10px;height:10px}
        .sc-slot-time{font-size:13px}
        .sc-slot-chip{font-size:9px;padding:1px 6px}
    }
    .t-ok{color:#047857}.t-warn{color:#b45309}.t-late{color:#be123c}

    @media(min-width:1101px){
        .sc-av{width:46px;height:46px;font-size:16px;border-width:2px}
        .sc-res{gap:6px}
        .sc-res-top{gap:10px}
        .sc-res-name{font-size:clamp(14px,1.3vw,18px)}
        .sc-res-class{font-size:11px}
        .sc-res-badge{padding:3px 10px;font-size:11px}
        .sc-res-times{font-size:12px;gap:18px}
        .sc-res-times b{font-size:9px}
        .sc-res-msg{font-size:11px}
        .sc-tl-body.has-list{padding:4px 2px}
    }
    /* ============ ANIMASI ============ */
    @keyframes sc-rise{from{opacity:0;transform:translateY(20px) scale(.985)}to{opacity:1;transform:none}}
    @keyframes sc-drop{from{opacity:0;transform:translateY(-16px)}to{opacity:1;transform:none}}
    @keyframes sc-fade{from{opacity:0}to{opacity:1}}
    @keyframes sc-pop{0%{opacity:0;transform:scale(.9)}60%{opacity:1;transform:scale(1.025)}100%{transform:scale(1)}}
    @keyframes sc-shake{0%,100%{transform:translateX(0)}15%{transform:translateX(-9px)}35%{transform:translateX(8px)}55%{transform:translateX(-6px)}75%{transform:translateX(4px)}}
    @keyframes sc-glow{0%{box-shadow:0 0 0 0 rgba(var(--g,16,185,129),.5)}100%{box-shadow:0 0 0 24px rgba(var(--g,16,185,129),0)}}
    @keyframes sc-slide{from{opacity:0;transform:translateX(-18px)}to{opacity:1;transform:none}}
    @keyframes sc-newflash{0%,35%{background:#fef3c7;border-color:#fcd34d}100%{background:#f8fafc;border-color:#e8eef7}}
    @keyframes sc-bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
    @keyframes sc-wiggle{0%,86%,100%{transform:rotate(0)}89%{transform:rotate(-14deg)}92%{transform:rotate(12deg)}95%{transform:rotate(-8deg)}98%{transform:rotate(4deg)}}
    @keyframes sc-breathe{0%,100%{transform:scale(1)}50%{transform:scale(1.09)}}
    @keyframes sc-dot-g{0%{box-shadow:0 0 0 0 rgba(16,185,129,.55)}70%,100%{box-shadow:0 0 0 9px rgba(16,185,129,0)}}
    @keyframes sc-dot-r{0%{box-shadow:0 0 0 0 rgba(244,63,94,.55)}70%,100%{box-shadow:0 0 0 9px rgba(244,63,94,0)}}
    @keyframes sc-blink{0%,100%{opacity:1}50%{opacity:.25}}
    @keyframes sc-laser{from{left:9%}to{left:91%}}
    @keyframes sc-ripple{0%{transform:scale(1);opacity:.55}100%{transform:scale(2.1);opacity:0}}
    @keyframes sc-shine{to{background-position:200% 0}}
    @keyframes sc-sweep{0%,60%{transform:translateX(-140%) skewX(-20deg)}100%{transform:translateX(340%) skewX(-20deg)}}
    @keyframes sc-float{0%,100%{transform:translate(0,0)}50%{transform:translate(-8px,-6px)}}
    @keyframes sc-urgent{0%,100%{transform:scale(1)}50%{transform:scale(1.035)}}
    @keyframes sc-clockglow{0%,100%{box-shadow:0 6px 18px rgba(15,23,42,.05)}50%{box-shadow:0 6px 26px rgba(16,185,129,.22)}}
    @keyframes sc-bump{0%{transform:scale(1)}40%{transform:scale(1.18)}100%{transform:scale(1)}}
    @keyframes sc-edge{0%,100%{border-color:rgba(var(--p-rgb),.45)}50%{border-color:rgba(var(--p-rgb),.9)}}

    /* masuk halaman (fill backwards: setelah selesai, transform hover tetap bekerja) */
    .sc-head{animation:sc-drop .6s cubic-bezier(.2,.8,.2,1) backwards}
    .sc-row-top>*,.sc-stats>*,.sc-ann,.sc-row-bot>*{animation:sc-rise .65s cubic-bezier(.2,.8,.2,1) backwards;animation-delay:calc(var(--d,0) * 80ms + 150ms)}
    .sc-row-top>:nth-child(2){--d:1}.sc-row-top>:nth-child(3){--d:2}
    .sc-stats>:nth-child(1){--d:3}.sc-stats>:nth-child(2){--d:4}.sc-stats>:nth-child(3){--d:5}
    .sc-stats>:nth-child(4){--d:6}.sc-stats>:nth-child(5){--d:7}.sc-stats>:nth-child(6){--d:8}
    .sc-ann{--d:5}
    .sc-row-bot>:nth-child(1){--d:9}.sc-row-bot>:nth-child(2){--d:10}.sc-row-bot>:nth-child(3){--d:11}.sc-row-bot>:nth-child(4){--d:12}

    /* hover */
    .sc-card,.sc-stat{transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease}
    .sc-card:hover,.sc-stat:hover{transform:translateY(-3px);box-shadow:0 16px 34px rgba(15,23,42,.09)}

    /* header */
    .sc-logo{animation:sc-breathe 5s ease-in-out infinite}
    .sc-fs{position:relative;overflow:hidden}
    .sc-fs::after{content:"";position:absolute;top:0;bottom:0;left:0;width:34%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.45),transparent);animation:sc-sweep 4.5s ease-in-out infinite;pointer-events:none}
    .sc-fs:active{transform:scale(.96)}
    .sc-clock{animation:sc-clockglow 4s ease-in-out infinite}
    .sc-online i{animation:sc-dot-g 2s ease-out infinite}
    .sc-online.off i{animation:sc-dot-r 1.4s ease-out infinite}
    .sc-online.syncing i{background:#60a5fa;animation:sc-blink .55s ease-in-out infinite}

    /* scanner */
    .sc-input{animation:sc-edge 3s ease-in-out infinite}
    .sc-input:focus{animation:none}
    .sc-input-wrap::after{content:"";position:absolute;top:12px;bottom:12px;width:3px;border-radius:3px;pointer-events:none;opacity:.55;
        background:linear-gradient(180deg,transparent,rgba(var(--p-rgb),.8),transparent);animation:sc-laser 2.8s ease-in-out infinite alternate}
    .sc-input-ico{animation:sc-breathe 2.4s ease-in-out infinite}
    .sc-ready i{animation:sc-dot-g 1.8s ease-out infinite}

    /* menunggu / hasil scan */
    .sc-wait .big{position:relative;animation:sc-breathe 2.6s ease-in-out infinite}
    .sc-wait .big::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid #94a3b8;animation:sc-ripple 2.6s ease-out infinite}
    .sc-wait.is-result .big{display:none}
    .sc-wait.is-result{animation:sc-pop .5s cubic-bezier(.2,1.2,.3,1) backwards,sc-glow 1.4s ease-out}
    .sc-wait.tone-ok{--g:16,185,129}.sc-wait.tone-warn{--g:217,119,6}
    .sc-wait.tone-bad{--g:225,29,72;animation:sc-shake .5s ease-out,sc-glow 1.4s ease-out}
    .sc-res-badge{animation:sc-rise .4s .1s ease-out backwards}
    .sc-res-times{animation:sc-rise .4s .18s ease-out backwards}
    .sc-res-msg{animation:sc-rise .4s .26s ease-out backwards}
    .sc-wait.is-result .sc-av{animation:sc-pop .55s .05s cubic-bezier(.2,1.2,.3,1) backwards}

    /* countdown */
    .sc-count .u{display:inline-block;min-width:1.2ch}
    .sc-count .sep{display:inline-block;opacity:.55;animation:sc-blink 1s steps(2,jump-none) infinite}
    .sc-out[data-tone="warn"] .sc-count{animation:sc-urgent 1s ease-in-out infinite}
    .sc-water{animation:sc-float 7s ease-in-out infinite}
    .sc-out .sc-chip .ico{animation:sc-breathe 3s ease-in-out infinite}

    /* statistik */
    .sc-bubble{animation:sc-bob 3.8s ease-in-out infinite}
    .sc-stats>:nth-child(2) .sc-bubble{animation-delay:-.6s}.sc-stats>:nth-child(3) .sc-bubble{animation-delay:-1.2s}
    .sc-stats>:nth-child(4) .sc-bubble{animation-delay:-1.8s}.sc-stats>:nth-child(5) .sc-bubble{animation-delay:-2.4s}
    .sc-stats>:nth-child(6) .sc-bubble{animation-delay:-3s}
    .num.bump{animation:sc-bump .55s ease-out}
    .sc-vs::before{animation:sc-breathe 6s ease-in-out infinite}

    /* pengumuman */
    .sc-ann-title .bubble svg{animation:sc-wiggle 5s ease-in-out infinite;transform-origin:50% 60%}
    .sc-pager button{transition:transform .15s,background .15s}
    .sc-pager button:active{transform:scale(.88)}
    .sc-badge{animation:sc-breathe 3s ease-in-out infinite}

    /* timeline */
    .sc-tl-head .bubble{animation:sc-bob 4s ease-in-out infinite}
    .sc-tl-body .emo{display:inline-block;animation:sc-bob 3s ease-in-out infinite}
    .sc-li{animation:sc-slide .45s cubic-bezier(.2,.8,.2,1) backwards;animation-delay:calc(var(--i,0) * 60ms)}
    .sc-li.is-new{animation:sc-slide .5s cubic-bezier(.2,.8,.2,1) backwards,sc-newflash 3s ease-out}

    /* auto-scroll (>= 5 data): bergulir ke atas tanpa putus */
    .sc-tl-body.has-list.is-marquee{position:relative;overflow:hidden;flex:none;height:380px;padding:8px 2px;
        -webkit-mask-image:linear-gradient(180deg,transparent 0,#000 14px,#000 calc(100% - 14px),transparent 100%);
        mask-image:linear-gradient(180deg,transparent 0,#000 14px,#000 calc(100% - 14px),transparent 100%)}
    .sc-marq{flex:none;will-change:transform;animation:sc-fade .6s ease-out}
    .sc-marq-set{display:flow-root}
    @media(min-width:1101px){
        .sc-tl-body.has-list.is-marquee{flex:1 1 0;height:auto;min-height:0;padding:4px 2px}
    }

    @media (prefers-reduced-motion:reduce){
        .scan-page *,.scan-page *::before,.scan-page *::after{animation-duration:.001ms !important;animation-iteration-count:1 !important;animation-delay:0s !important;transition-duration:.001ms !important}
    }
    @media (max-width: 767.98px) {
        /* .sc-brand {
            flex-direction: column; 
            align-items: stretch;           
        } */
        .sc-head-right{
            gap: 2px;
        }
        .sc-logo{
            width: 40px;
            height: 40px;
        }
        .scan-page{
            padding-top: 5px;
        }
        .sc-clock{
            width: 100%;
            text-align: center;
        }
        .sc-head{
            gap : 5px;
        }
        .sc-date #date, 
        .sc-date .sc-online{
            font-size: 12px;
        }
        .sc-fs{
            /* display: none; */
        }
        .sc-brand .sc-sub{
            display: none;
        }
        .sc-head-right{
            justify-content: flex-end;
        }
    }
</style>
@endsection

@section('content')
@php
    // Data awal dari server (ScanDashboardServices). Selanjutnya diperbarui lewat AJAX.
    $d = $dashboard ?? null;
    $stat = ($d['stats'] ?? []) + [
        'total' => 0, 'hadir' => 0, 'keluar' => 0, 'belum_hadir' => 0, 'belum_keluar' => 0,
        'tepat_in' => 0, 'tepat_out' => 0, 'toleransi' => 0, 'terlambat' => 0, 'lebih_awal' => 0,
        'alpa' => 0, 'izin' => 0, 'sakit' => 0,
        'tl_alpa' => 0, 'tl_izin' => 0, 'tl_sakit' => 0, 'tl_tepat' => 0, 'tl_terlambat' => 0,
    ];
    $phase = $d['phase'] ?? ['label' => 'Memuat...', 'note' => 'Memuat fase waktu...', 'mark' => '...', 'tone' => 'idle', 'target' => null];
    $stat += ['sp_total' => 0, 'sp_hadir' => 0, 'sp_belum' => 0, 'sp_keluar' => 0];
    $special = $d['special'] ?? ['active' => false];
    $spPhase = $d['special_phase'] ?? ['label' => 'Jadwal Khusus', 'note' => '', 'mark' => '', 'tone' => 'idle', 'target' => null];
@endphp

<div class="scan-page{{ !empty($special['active']) ? ' has-special' : '' }}" id="scan-page">
    <div class="scan-wrap">

        {{-- ================= HEADER ================= --}}
        <header class="sc-head">
            <div class="sc-brand">
                <img class="sc-logo" src="{{ asset('storage/' . getConfig('app_logo')) }}" alt="Logo">
                <div>
                    <h1 class="sc-title">DASHBOARD SMK MUBA</h1>
                    <p class="sc-sub">{{ getConfig('app_address') }}</p>
                </div>
            </div>

            <div class="sc-head-right">
                <button type="button" class="sc-fs" id="btn-fullscreen">FULLSCREEN</button>
                <div class="sc-date">
                    <strong id="date">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</strong>
                    <span class="sc-online" id="sc-online"><i></i><span>System Online</span></span>
                </div>
                <div class="sc-clock" id="clock">{{ now()->format('H:i:s') }}</div>
            </div>
        </header>

        {{-- ================= BARIS 1: scanner | status scan | check out ================= --}}
        <section class="sc-row sc-row-top">
            {{-- RFID scanner --}}
            <div class="sc-card sc-scan">
                <div class="sc-chip">
                    <span class="ico">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/></svg>
                    </span>
                    RFID Card Scanner
                </div>
                <form id="form-scan" class="sc-input-wrap" autocomplete="off">
                    <input type="text" id="rfid" name="rfid" class="sc-input" placeholder="[ TAP KARTU ANDA ]" inputmode="numeric" autocomplete="off">
                    <svg class="sc-input-ico" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>
                </form>
                <span class="sc-ready"><i></i> READER READY &amp; ACTIVE</span>
            </div>

            {{-- Menunggu scan (hasil scan tampil di sini) --}}
            <div class="sc-card sc-wait" id="scan-result">
                <span class="big">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                </span>
                <h3>MENUNGGU SCAN KARTU</h3>
                <p>Hasil absensi siswa akan muncul di sini secara real-time.</p>
            </div>

            {{-- Segera check out --}}
            <div class="sc-card sc-out" id="cd-card" data-tone="{{ $phase['tone'] ?? 'ok' }}">
                <div class="sc-out-top">
                    <div class="sc-chip">
                        <span class="ico">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="10" x2="14" y1="2" y2="2"/><line x1="12" x2="15" y1="14" y2="11"/><circle cx="12" cy="14" r="8"/></svg>
                        </span>
                        <span id="cd-title">{{ $phase['label'] }}</span>
                    </div>
                    <span class="sc-target" id="cd-target">Target: {{ $phase['target'] ?? '--:--:--' }}</span>
                </div>
                <div class="sc-count" id="countdown">--:--:--</div>
                <p class="sc-out-note" id="cd-note">{{ $phase['note'] }}</p>
                <span class="sc-water" id="cd-water">{{ $phase['mark'] }}</span>
            </div>

            {{-- Countdown jadwal khusus (hanya tampil di hari jadwal khusus) --}}
            <div class="sc-card sc-out sc-sp" id="cd2-card" data-tone="{{ $spPhase['tone'] ?? 'idle' }}">
                <div class="sc-out-top">
                    <div class="sc-chip">
                        <span class="ico">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        </span>
                        <span id="cd2-title">{{ $spPhase['label'] }}</span>
                    </div>
                    <span class="sc-target" id="cd2-target">Target: {{ $spPhase['target'] ?? '--:--:--' }}</span>
                </div>
                <div class="sc-count" id="countdown2">--:--:--</div>
                <p class="sc-out-note" id="cd2-note">{{ $spPhase['note'] }}</p>
                <span class="sc-water" id="cd2-water">{{ $spPhase['mark'] }}</span>
            </div>
        </section>

        {{-- ================= BARIS 2: statistik | pengumuman ================= --}}
        <section class="sc-row sc-row-mid">
            <div class="sc-stats">
                {{-- Total siswa | total alpa --}}
                <div class="sc-stat sc-vs n">
                    <div class="side"><span class="tag tag-neu">SISWA</span><div class="num" data-stat="total">{{ $stat['total'] }}</div><div class="cap">Total Siswa</div></div>
                    <span class="sc-bubble"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                    <div class="side"><span class="tag tag-out">ALPA</span><div class="num" data-stat="alpa">{{ $stat['alpa'] }}</div><div class="cap">Total Alpa</div></div>
                </div>

                {{-- Total izin | total sakit --}}
                <div class="sc-stat sc-vs n">
                    <div class="side"><span class="tag tag-izn">IZIN</span><div class="num" data-stat="izin">{{ $stat['izin'] }}</div><div class="cap">Total Izin</div></div>
                    <span class="sc-bubble"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg></span>
                    <div class="side"><span class="tag tag-skt">SAKIT</span><div class="num" data-stat="sakit">{{ $stat['sakit'] }}</div><div class="cap">Total Sakit</div></div>
                </div>

                {{-- Telah hadir | telah keluar --}}
                <div class="sc-stat sc-vs g">
                    <div class="side"><span class="tag tag-in">IN</span><div class="num" data-stat="hadir">{{ $stat['hadir'] }}</div><div class="cap">Telah Hadir</div></div>
                    <span class="sc-bubble"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span>
                    <div class="side"><span class="tag tag-out">OUT</span><div class="num" data-stat="keluar">{{ $stat['keluar'] }}</div><div class="cap">Telah Keluar</div></div>
                </div>

                {{-- Belum hadir | belum keluar --}}
                <div class="sc-stat sc-vs n">
                    <div class="side"><span class="tag tag-in">IN</span><div class="num" data-stat="belum_hadir">{{ $stat['belum_hadir'] }}</div><div class="cap">Belum Hadir</div></div>
                    <span class="sc-bubble"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" x2="22" y1="8" y2="13"/><line x1="22" x2="17" y1="8" y2="13"/></svg></span>
                    <div class="side"><span class="tag tag-out">OUT</span><div class="num" data-stat="belum_keluar">{{ $stat['belum_keluar'] }}</div><div class="cap">Belum Keluar</div></div>
                </div>

                {{-- Tepat waktu --}}
                <div class="sc-stat sc-vs g">
                    <div class="side"><span class="tag tag-in">IN</span><div class="num" data-stat="tepat_in">{{ $stat['tepat_in'] }}</div><div class="cap">Tepat Waktu</div></div>
                    <span class="sc-bubble"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg></span>
                    <div class="side"><span class="tag tag-out">OUT</span><div class="num" data-stat="tepat_out">{{ $stat['tepat_out'] }}</div><div class="cap">Tepat Waktu</div></div>
                </div>

                {{-- Terlambat | lebih awal --}}
                <div class="sc-stat sc-vs r">
                    <div class="side"><span class="tag tag-in">IN</span><div class="num" data-stat="terlambat">{{ $stat['terlambat'] }}</div><div class="cap">Terlambat</div></div>
                    <span class="sc-bubble"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>
                    <div class="side"><span class="tag tag-out">OUT</span><div class="num" data-stat="lebih_awal">{{ $stat['lebih_awal'] }}</div><div class="cap">Lebih Awal</div></div>
                </div>

                {{-- Jadwal khusus (ujian): siswa rombel jadwal khusus dihitung di sini, bukan di statistik reguler --}}
                <div class="sc-stat sc-spstat sc-sp">
                    <div class="sp-head">
                        <span class="sc-bubble"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></span>
                        <div><div class="lbl">Presensi Khusus</div><div class="cap">Siswa & rombel khusus</div></div>
                    </div>
                    <div class="sp-grid">
                        <div><div class="num" data-stat="sp_total">{{ $stat['sp_total'] }}</div><div class="cap">Total</div></div>
                        <div><div class="num" data-stat="sp_hadir">{{ $stat['sp_hadir'] }}</div><div class="cap">Hadir</div></div>
                        <div><div class="num" data-stat="sp_belum">{{ $stat['sp_belum'] }}</div><div class="cap">Belum</div></div>
                        <div><div class="num" data-stat="sp_keluar">{{ $stat['sp_keluar'] }}</div><div class="cap">Keluar</div></div>
                    </div>
                </div>
            </div>

            {{-- Pengumuman sekolah --}}
            <div class="sc-card sc-ann">
                <div class="sc-ann-head">
                    <div class="sc-ann-title">
                        <span class="bubble">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
                        </span>
                        <div>
                            <small>INFORMASI PENTING</small>
                            <h2>PENGUMUMAN SEKOLAH</h2>
                        </div>
                    </div>
                    <div class="sc-pager">
                        <button type="button" id="ann-prev" aria-label="Sebelumnya"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></button>
                        <span id="ann-page">0/0</span>
                        <button type="button" id="ann-next" aria-label="Berikutnya"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></button>
                    </div>
                </div>

                <div class="sc-ann-box">
                    <div class="sc-ann-meta">
                        <span class="sc-badge" id="ann-badge">NOT FOUND</span>
                        <span class="sc-ann-date">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                            <span id="ann-date-text">{{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</span>
                        </span>
                    </div>
                    <p class="sc-ann-text" id="ann-text">Belum ada pengumuman baru yang diterbitkan oleh pihak sekolah.</p>
                </div>

                <div class="sc-ann-foot">
                    <span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                        Informasi sekolah terkait kalender akademik.
                    </span>
                    <i><b id="ann-progress"></b></i>
                </div>
            </div>
        </section>

        {{-- ================= BARIS 3: timeline ================= --}}
        <section class="sc-row sc-row-bot">
            <div class="sc-card sc-tl red">
                <div class="sc-tl-head">
                    <span class="bubble"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg></span>
                    <div>
                        <small><i></i> TIMELINE</small>
                        <h2>ALPA (<span data-stat="tl_alpa">{{ $stat['tl_alpa'] }}</span>)</h2>
                    </div>
                </div>
                <div class="sc-tl-body" id="timeline-alpa">
                    <div class="emo">🤲</div>
                    <p>Alhamdulillah, belum ada siswa yang tercatat alpa hari ini.</p>
                </div>
            </div>

            <div class="sc-card sc-tl blue">
                <div class="sc-tl-head">
                    <span class="bubble"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg></span>
                    <div>
                        <small><i></i> TIMELINE</small>
                        <h2>IZIN (<span data-stat="tl_izin">{{ $stat['tl_izin'] }}</span>) &amp; SAKIT (<span data-stat="tl_sakit">{{ $stat['tl_sakit'] }}</span>)</h2>
                    </div>
                </div>
                <div class="sc-tl-body" id="timeline-izin">
                    <div class="emo">🌿</div>
                    <p>Belum ada siswa yang izin atau sakit hari ini. Semoga semuanya sehat dan semangat.</p>
                </div>
            </div>

            <div class="sc-card sc-tl green">
                <div class="sc-tl-head">
                    <span class="bubble"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg></span>
                    <div>
                        <small><i></i> TIMELINE</small>
                        <h2>TEPAT WAKTU (<span data-stat="tl_tepat">{{ $stat['tl_tepat'] }}</span>)</h2>
                    </div>
                </div>
                <div class="sc-tl-body" id="timeline-tepat">
                    <div class="emo">✨</div>
                    <p>Bismillah, bersiap menyambut kedatangan siswa-siswi hebat hari ini.</p>
                </div>
            </div>

            <div class="sc-card sc-tl amber">
                <div class="sc-tl-head">
                    <span class="bubble"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg></span>
                    <div>
                        <small><i></i> TIMELINE</small>
                        <h2>TERLAMBAT (<span data-stat="tl_terlambat">{{ $stat['tl_terlambat'] }}</span>)</h2>
                    </div>
                </div>
                <div class="sc-tl-body" id="timeline-terlambat">
                    <div class="emo">🤲</div>
                    <p>Bismillah, semoga barokah waktunya dan kita berharap tidak ada siswa yang terlambat hari ini.</p>
                </div>
            </div>
        </section>

    </div>
</div>

{{-- Suara notifikasi scan --}}
<audio id="sound_hadir"  preload="auto" src="{{ asset('assets/audio/hadir-sound.mpeg') }}"></audio>
<audio id="sound_lambat" preload="auto" src="{{ asset('assets/audio/05.mp3') }}"></audio>
<audio id="sound_awal"   preload="auto" src="{{ asset('assets/audio/awal-sound.mpeg') }}"></audio>
<audio id="sound_error"  preload="auto" src="{{ asset('assets/audio/error.mpeg') }}"></audio>
<audio id="sound_sudah"  preload="auto" src="{{ asset('assets/audio/sudah.mpeg') }}"></audio>
<audio id="sound_cepat"  preload="auto" src="{{ asset('assets/audio/cepat.mpeg') }}"></audio>

{{-- Script ditaruh langsung di sini karena layout daily tidak punya yield untuk section js. Tanpa jQuery. --}}
<script>
    window.__SCAN_INIT = @json($d);

    (function () {
        'use strict';

        var URLS = {
            scan: @json(route('core.attendance.store-scan')),
            dashboard: @json(route('core.attendance.dashboard'))
        };
        var IDLE_MS = 60000;      // hot reload: sinkron data bila 1 menit tanpa aktivitas scan
        var RESULT_MS = 7000;     // lama kartu hasil scan tampil
        var ANN_ROTATE_MS = 10000;
        var MARQ_MIN = 3;         // jumlah data minimal agar timeline auto-scroll
        var MARQ_SPEED = 26;      // kecepatan auto-scroll (px / detik)

        var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
        function $(id) { return document.getElementById(id); }
        function pad(n) { return String(n).padStart(2, '0'); }
        function esc(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }
        function fmt(sec) { return pad(Math.floor(sec / 3600)) + ':' + pad(Math.floor((sec % 3600) / 60)) + ':' + pad(sec % 60); }
        function anim(el, frames, opts) {
            if (reduced || !el || !el.animate) { return null; }
            try { return el.animate(frames, opts); } catch (e) { return null; }
        }
        // Ganti teks dengan transisi singkat (hanya bila berubah).
        function swap(el, text) {
            if (el.textContent === text) { return; }
            el.textContent = text;
            anim(el, [{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 380, easing: 'ease-out' });
        }

        var state = {
            ann: [], annIdx: 0, annDir: 1, annKey: null, annTimer: null,
            cdEnd: null, cdFired: null, phaseKey: null, cd2End: null, cd2Fired: null, phase2Key: null, spOn: false, resTimer: null, applied: 0,
            sig: {}, items: {}, ids: {}, marq: {}
        };
        var lastActivity = Date.now();   // aktivitas scan terakhir
        var lastSync = Date.now();       // sinkron data terakhir
        function touch() { lastActivity = Date.now(); }

        /* ---------------- Jam & tanggal ---------------- */
        var clock = $('clock'), dateEl = $('date');
        var hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        var bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        function tick() {
            var d = new Date();
            clock.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
            dateEl.textContent = hari[d.getDay()] + ', ' + pad(d.getDate()) + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear();
            tickCountdown();
            tickCountdown2();
        }

        /* ---------------- Fullscreen ---------------- */
        var page = $('scan-page'), btn = $('btn-fullscreen'), input = $('rfid');
        function fsElement() { return document.fullscreenElement || document.webkitFullscreenElement || null; }
        function requestOn(el) {
            var req = el.requestFullscreen || el.webkitRequestFullscreen || el.msRequestFullscreen;
            if (!req) { return null; }
            try { return req.call(el) || true; } catch (err) { return null; }
        }
        function enterFs() {
            var r = requestOn(page);
            if (r && r.catch) { r.catch(function () { requestOn(document.documentElement); }); }
            else if (!r) { requestOn(document.documentElement); }
        }
        function exitFs() {
            var ex = document.exitFullscreen || document.webkitExitFullscreen;
            if (ex) { var p = ex.call(document); if (p && p.catch) { p.catch(function () {}); } }
        }
        document.addEventListener('click', function (e) {
            if (!e.target.closest || !e.target.closest('#btn-fullscreen')) { return; }
            if (fsElement()) { exitFs(); } else { enterFs(); }
        });
        function onFsChange() {
            btn.style.display = fsElement() ? 'none' : '';
            focusInput();
        }
        document.addEventListener('fullscreenchange', onFsChange);
        document.addEventListener('webkitfullscreenchange', onFsChange);

        /* ---------------- Fokus kolom scan (mode kiosk) ---------------- */
        function focusInput() { if (input) { input.focus({ preventScroll: true }); } }
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('button,a,input,select,textarea')) { return; }
            focusInput();
        });
        input.addEventListener('blur', function () {
            setTimeout(function () {
                var a = document.activeElement;
                if (!a || a === document.body) { focusInput(); }
            }, 200);
        });
        input.addEventListener('input', touch);   // reader mengetik kode = aktivitas scan

        /* ---------------- Angka statistik (count-up) ---------------- */
        function setNum(el, to) {
            var n = Number(to);
            if (isNaN(n)) { el.textContent = to; return; }
            if (el._v === n) { return; }
            var first = el._v === undefined;
            var from = first ? 0 : el._v;
            el._v = n;
            cancelAnimationFrame(el._raf);
            if (reduced) { el.textContent = n; return; }
            var t0 = null, dur = first ? 900 : 650;
            function step(t) {
                if (t0 === null) { t0 = t; }
                var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.round(from + (n - from) * e);
                if (p < 1) { el._raf = requestAnimationFrame(step); }
            }
            el._raf = requestAnimationFrame(step);
            if (!first) { el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); }
        }
        function renderStats(s) {
            if (!s) { return; }
            var nodes = document.querySelectorAll('[data-stat]');
            for (var i = 0; i < nodes.length; i++) {
                var k = nodes[i].getAttribute('data-stat');
                if (s[k] !== undefined && s[k] !== null) { setNum(nodes[i], s[k]); }
            }
        }

        /* ---------------- Countdown & fase waktu ---------------- */
        var cdEl = $('countdown');
        cdEl.innerHTML = '<span class="u">--</span><span class="sep">:</span><span class="u">--</span><span class="sep">:</span><span class="u">--</span>';
        var cdU = cdEl.querySelectorAll('.u'), cdReady = false;
        function setCd(str) {
            var parts = str.split(':');
            for (var i = 0; i < 3; i++) {
                if (cdU[i].textContent !== parts[i]) {
                    cdU[i].textContent = parts[i];
                    if (cdReady) { anim(cdU[i], [{ transform: 'translateY(-35%)', opacity: .2 }, { transform: 'none', opacity: 1 }], { duration: 280, easing: 'cubic-bezier(.2,.9,.3,1)' }); }
                }
            }
            cdReady = true;
        }
        function renderPhase(p) {
            if (!p) { return; }
            var card = $('cd-card'), tone = p.tone || 'ok';
            var changed = state.phaseKey !== null && state.phaseKey !== p.key;
            swap($('cd-title'), p.label);
            swap($('cd-note'), p.note);
            swap($('cd-water'), p.mark);
            swap($('cd-target'), 'Target: ' + (p.target || '--:--:--'));
            if (card.getAttribute('data-tone') !== tone) { card.setAttribute('data-tone', tone); }
            if (changed) { anim(card, [{ transform: 'scale(.97)' }, { transform: 'scale(1.015)', offset: .6 }, { transform: 'none' }], { duration: 520, easing: 'ease-out' }); }
            state.phaseKey = p.key;
            state.cdEnd = (p.seconds_left === null || p.seconds_left === undefined) ? null : Date.now() + p.seconds_left * 1000;
            tickCountdown();
        }
        function tickCountdown() {
            if (state.cdEnd === null) { setCd('--:--:--'); return; }
            var left = Math.max(0, Math.round((state.cdEnd - Date.now()) / 1000));
            setCd(fmt(left));
            // Fase berganti: minta data baru sekali per target.
            if (left === 0 && state.cdFired !== state.cdEnd) {
                state.cdFired = state.cdEnd;
                setTimeout(refresh, 1200);
            }
        }

        /* ---------------- Countdown jadwal khusus ---------------- */
        var cd2El = $('countdown2');
        cd2El.innerHTML = cdEl.innerHTML;
        var cd2U = cd2El.querySelectorAll('.u'), cd2Ready = false;
        function setCd2(str) {
            var parts = str.split(':');
            for (var i = 0; i < 3; i++) {
                if (cd2U[i].textContent !== parts[i]) {
                    cd2U[i].textContent = parts[i];
                    if (cd2Ready) { anim(cd2U[i], [{ transform: 'translateY(-35%)', opacity: .2 }, { transform: 'none', opacity: 1 }], { duration: 280, easing: 'cubic-bezier(.2,.9,.3,1)' }); }
                }
            }
            cd2Ready = true;
        }
        function renderPhase2(p) {
            if (!p) { state.cd2End = null; state.phase2Key = null; setCd2('--:--:--'); return; }
            var card = $('cd2-card'), tone = p.tone || 'idle';
            var changed = state.phase2Key !== null && state.phase2Key !== p.key;
            swap($('cd2-title'), p.label);
            swap($('cd2-note'), p.note);
            swap($('cd2-water'), p.mark);
            swap($('cd2-target'), 'Target: ' + (p.target || '--:--:--'));
            if (card.getAttribute('data-tone') !== tone) { card.setAttribute('data-tone', tone); }
            if (changed) { anim(card, [{ transform: 'scale(.97)' }, { transform: 'scale(1.015)', offset: .6 }, { transform: 'none' }], { duration: 520, easing: 'ease-out' }); }
            state.phase2Key = p.key;
            state.cd2End = (p.seconds_left === null || p.seconds_left === undefined) ? null : Date.now() + p.seconds_left * 1000;
            tickCountdown2();
        }
        function tickCountdown2() {
            if (state.cd2End === null) { setCd2('--:--:--'); return; }
            var left = Math.max(0, Math.round((state.cd2End - Date.now()) / 1000));
            setCd2(fmt(left));
            if (left === 0 && state.cd2Fired !== state.cd2End) {
                state.cd2Fired = state.cd2End;
                setTimeout(refresh, 1200);
            }
        }

        /* ---------------- Timeline (+ auto-scroll bila >= 5 data) ---------------- */
        function avatar(name, src) {
            var ini = esc((name || '?').trim().charAt(0).toUpperCase() || '?');
            var img = src ? '<img src="' + esc(src) + '" alt="" onerror="this.remove()">' : '';
            return '<span class="sc-av">' + ini + img + '</span>';
        }
        var ICO_IN  = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>';
        var ICO_OUT = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>';

        function slot(kind, time, tone, chip) {
            var empty = !time;
            return '<div class="sc-slot is-' + kind + ' t-' + (empty ? 'none' : tone) + '">' +
                '<div class="sc-slot-head"><span class="sc-slot-ico">' + (kind === 'in' ? ICO_IN : ICO_OUT) + '</span>' +
                '<span class="sc-slot-time">' + esc(empty ? '--:--:--' : time) + '</span></div>' +
                '</div>';
        }
        function itemHtml(i, idx, isNew) {
            // Alpa / Izin / Sakit: tidak ada check in, tampilkan status dan jam pencatatan.
            if (i.type === 'status') {
                return '<div class="sc-li' + (isNew ? ' is-new' : '') + '" style="--i:' + Math.min(idx, 10) + '">' +
                    avatar(i.name, i.avatar) +
                    '<div class="sc-li-main"><div class="sc-li-name">' + esc(i.name) + '</div>' +
                    '<div class="sc-li-sub">' + esc(i.class) + '</div></div>' +
                    '<div class="sc-li-time" style="grid-template-columns:1fr">' +
                        '<div class="sc-slot is-in t-' + esc(i.tone || 'warn') + '"><div class="sc-slot-time"><b>' + esc(String(i.status || '').toUpperCase()) + '</b> ' +
                        '<span class="sc-li-sub">' + esc(i.time || '--:--:--') + '</span></div></div>' +
                    '</div></div>';
            }
            var sIn  = String(i.status_in || '').toLowerCase();
            var sOut = String(i.status_out || '').toLowerCase();

            var inTone = sIn === 'lambat' ? 'late' : sIn === 'toleransi' ? 'warn' : 'ok';
            var inChip = sIn === 'lambat' ? 'Terlambat ' + (i.label_in || '')
                       : sIn === 'toleransi' ? 'Toleransi ' + (i.label_in || '')
                       : 'Tepat Waktu';

            var outTone = sOut === 'lebih awal' ? 'warn' : 'ok';
            var outChip = sOut === 'lebih awal' ? 'Lebih Awal ' + (i.label_out || '') : 'Tepat Waktu';

            return '<div class="sc-li' + (isNew ? ' is-new' : '') + '" style="--i:' + Math.min(idx, 10) + '">' +
                avatar(i.name, i.avatar) +
                '<div class="sc-li-main"><div class="sc-li-name">' + esc(i.name) + '</div>' +
                '<div class="sc-li-sub">' + esc(i.class) + '</div></div>' +
                '<div class="sc-li-time">' +
                    slot('in', i.time_in, inTone, inChip) +
                    slot('out', i.time_out, outTone, outChip) +
                '</div></div>';
        }
        var emptyHtml = {};
        ['alpa', 'izin', 'tepat', 'terlambat'].forEach(function (k) { emptyHtml[k] = $('timeline-' + k).innerHTML; });

        function stopMarquee(k) {
            var m = state.marq[k];
            if (m) { cancelAnimationFrame(m.raf); state.marq[k] = null; }
        }
        function startMarquee(k, el) {
            var track = el.firstElementChild;
            var set = track && track.firstElementChild;
            if (!set) { return; }
            var h = set.offsetHeight, ch = el.clientHeight;
            if (!h) { return; }
            // Gandakan isi supaya area tampil selalu penuh dan putaran mulus.
            var copies = Math.max(2, Math.ceil(ch / h) + 1);
            for (var c = 1; c < copies; c++) {
                var clone = set.cloneNode(true);
                clone.setAttribute('aria-hidden', 'true');
                var flash = clone.querySelectorAll('.is-new');
                for (var j = 0; j < flash.length; j++) { flash[j].classList.remove('is-new'); }
                track.appendChild(clone);
            }
            var m = { raf: 0, y: 0, last: null, paused: false };
            state.marq[k] = m;
            el.onmouseenter = function () { m.paused = true; };
            el.onmouseleave = function () { m.paused = false; };
            function step(t) {
                if (m.last === null) { m.last = t; }
                var dt = Math.min(0.1, (t - m.last) / 1000);
                m.last = t;
                if (!m.paused) {
                    m.y += MARQ_SPEED * dt;
                    if (m.y >= h) { m.y -= h; }
                    track.style.transform = 'translate3d(0,' + (-m.y).toFixed(2) + 'px,0)';
                }
                m.raf = requestAnimationFrame(step);
            }
            m.raf = requestAnimationFrame(step);
        }
        function renderList(k, items, force) {
            var el = $('timeline-' + k);
            items = items || [];
            var sig = JSON.stringify(items);
            // Data sama: jangan render ulang supaya posisi scroll & animasi tidak terulang.
            if (!force && sig === state.sig[k]) { return; }
            state.sig[k] = sig;
            state.items[k] = items;
            stopMarquee(k);
            el.onmouseenter = el.onmouseleave = null;

            if (!items.length) {
                el.classList.remove('has-list', 'is-marquee');
                el.innerHTML = emptyHtml[k];
                state.ids[k] = {};
                return;
            }
            var prev = state.ids[k], ids = {};
            var html = items.map(function (i, idx) {
                var key = i.id + ':' + i.type;
                ids[key] = 1;
                return itemHtml(i, idx, !!prev && !prev[key]);
            }).join('');
            state.ids[k] = ids;

            el.classList.add('has-list');
            if (items.length >= MARQ_MIN && !reduced) {
                el.classList.add('is-marquee');
                el.innerHTML = '<div class="sc-marq"><div class="sc-marq-set">' + html + '</div></div>';
                requestAnimationFrame(function () { startMarquee(k, el); });
            } else {
                el.classList.remove('is-marquee');
                el.innerHTML = html;
            }
        }
        var resizeT;
        window.addEventListener('resize', function () {
            clearTimeout(resizeT);
            resizeT = setTimeout(function () {
                ['alpa', 'izin', 'tepat', 'terlambat'].forEach(function (k) {
                    var list = state.items[k] || [];
                    if (list.length >= MARQ_MIN) { renderList(k, list, true); }
                });
            }, 300);
        });

        /* ---------------- Pengumuman ---------------- */
        function scheduleAnn() {
            clearTimeout(state.annTimer);
            if (state.ann.length > 1) {
                state.annTimer = setTimeout(function () { state.annDir = 1; state.annIdx++; renderAnn(); }, ANN_ROTATE_MS);
            }
        }
        function renderAnn() {
            var list = state.ann, n = list.length;
            var badge = $('ann-badge'), dt = $('ann-date-text'), text = $('ann-text'), pg = $('ann-page');
            var box = document.querySelector('.sc-ann-box'), prog = $('ann-progress');
            if (!n) {
                badge.textContent = 'NOT FOUND';
                dt.textContent = hari[new Date().getDay()] + ', ' + pad(new Date().getDate()) + ' ' + bulan[new Date().getMonth()] + ' ' + new Date().getFullYear();
                text.textContent = 'Belum ada pengumuman baru yang diterbitkan oleh pihak sekolah.';
                pg.textContent = '0/0';
                state.annKey = null;
                clearTimeout(state.annTimer);
                return;
            }
            state.annIdx = ((state.annIdx % n) + n) % n;
            var a = list[state.annIdx];
            badge.textContent = a.badge;
            dt.textContent = a.range;
            text.innerHTML = '<strong>' + esc(a.title) + '</strong>' +
                (a.description ? '<br>' + (a.description).replace(/\n/g, '<br>') : '') +
                (a.exempt ? '<br><em>Absensi tidak diwajibkan pada tanggal ini.</em>' : '');
            pg.textContent = (state.annIdx + 1) + '/' + n;

            var key = state.annIdx + '|' + a.id;
            if (key !== state.annKey) {
                state.annKey = key;
                anim(box, [{ opacity: 0, transform: 'translateX(' + (state.annDir * 30) + 'px)' }, { opacity: 1, transform: 'none' }], { duration: 450, easing: 'cubic-bezier(.2,.8,.2,1)' });
                anim(pg, [{ transform: 'scale(1.35)' }, { transform: 'scale(1)' }], { duration: 300, easing: 'ease-out' });
                if (prog) {
                    var running = prog.getAnimations ? prog.getAnimations() : [];
                    for (var i = 0; i < running.length; i++) { running[i].cancel(); }
                    if (n > 1) { anim(prog, [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], { duration: ANN_ROTATE_MS, easing: 'linear' }); }
                }
                scheduleAnn();   // timer diulang dari awal setiap pindah (termasuk klik manual)
            }
        }
        $('ann-prev').addEventListener('click', function () { state.annDir = -1; state.annIdx--; renderAnn(); });
        $('ann-next').addEventListener('click', function () { state.annDir = 1; state.annIdx++; renderAnn(); });

        // ts = waktu permintaan dikirim; respons yang lebih lama dari yang sudah tampil diabaikan.
        function render(d, ts) {
            if (!d || ts < state.applied) { return; }
            state.applied = ts;
            lastSync = Date.now();
            $('sc-online').title = 'Sinkron terakhir: ' + clockStr(new Date());
            // Hari jadwal khusus: tampilkan countdown/statistik/timeline khusus (CSS .has-special).
            var spOn = !!(d.special && d.special.active);
            $('scan-page').classList.toggle('has-special', spOn);
            state.spOn = spOn;
            renderStats(d.stats);
            renderPhase(d.phase);
            renderPhase2(spOn ? d.special_phase : null);
            if (d.timeline) {
                renderList('alpa', d.timeline.alpa);
                renderList('izin', d.timeline.izin);
                renderList('tepat', d.timeline.tepat);
                renderList('terlambat', d.timeline.terlambat);
            }
            state.ann = d.announcements || [];
            renderAnn();
        }
        function clockStr(d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()); }

        /* ---------------- Sinkron (AJAX) ---------------- */
        function setOnline(ok) {
            var el = $('sc-online');
            el.classList.toggle('off', !ok);
            el.lastElementChild.textContent = ok ? 'System Online' : 'Server Terputus';
        }
        function refresh() {
            var ts = Date.now(), badge = $('sc-online');
            lastSync = ts;   // juga dihitung saat percobaan, agar gagal tidak mengulang tiap detik
            badge.classList.add('syncing');
            return fetch(URLS.dashboard, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function (r) {
                if (!r.ok) { throw new Error('HTTP ' + r.status); }
                return r.json();
            }).then(function (j) {
                setOnline(true);
                if (j && j.dashboard) { render(j.dashboard, ts); }
            }).catch(function () { setOnline(false); })
              .then(function () { badge.classList.remove('syncing'); });
        }
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { refresh(); } });

        /* ---------------- Hasil scan ---------------- */
        var card = $('scan-result');
        var waitHtml = card.innerHTML;
        function play(id) {
            var a = $(id);
            if (!a) { return; }
            try { a.currentTime = 0; var p = a.play(); if (p && p.catch) { p.catch(function () {}); } } catch (e) {}
        }
        function resetResult() {
            card.className = 'sc-card sc-wait';
            card.innerHTML = waitHtml;
        }
        function showResult(res) {
            var d = res.data || {}, ok = !!res.status, tone, badge, sound, times = '';

            if (ok) {
                var isIn = d.in_or_out === 'in';
                if (d.auto_in_out) {
                    tone = 'warn';
                    badge = 'MASUK & KELUAR · TERLAMBAT ' + (d.late_duration_time || '') +
                            (d.status_out === 'Lebih Awal' ? ' · PULANG AWAL ' + (d.early_leave_duration_time || '') : '');
                } else if (isIn) {
                    var late = d.status_in === 'Lambat', tol = d.status_in === 'Toleransi';
                    tone = (late || tol) ? 'warn' : 'ok';
                    badge = 'MASUK · ' + (late ? 'TERLAMBAT ' + (d.late_duration_time || '')
                          : tol ? 'TOLERANSI ' + (d.late_duration_time || '') : 'TEPAT WAKTU');
                } else {
                    var early = d.status_out === 'Lebih Awal';
                    tone = early ? 'warn' : 'ok';
                    badge = 'KELUAR · ' + (early ? 'LEBIH AWAL ' + (d.early_leave_duration_time || '') : 'TEPAT WAKTU');
                }
                sound = d.sound_file || 'sound_hadir';
                times = '<div class="sc-res-times"><div><b>MASUK</b>' + esc(d.check_in_time || '--:--:--') + '</div>' +
                        '<div><b>KELUAR</b>' + esc(d.check_out_time || '--:--:--') + '</div></div>';
            } else {
                tone = 'bad';
                badge = 'GAGAL';
                sound = (res.type === 'error_already_checkout' || res.type === 'error_already_checkin') ? 'sound_sudah'
                      : res.type === 'error_checkout_too_early' ? 'sound_cepat' : 'sound_error';
            }

            var name = d.siswa_nama || (ok ? '-' : 'Kartu tidak dikenal');
            var klass = (d.siswa_kelas && d.siswa_kelas !== '-') ? d.siswa_kelas : '';
            var meta = [klass, d.rfid].filter(Boolean).join(' · ');

            card.className = 'sc-card sc-wait is-result tone-' + tone;
            card.innerHTML =
                '<div class="sc-res">' +
                    '<div class="sc-res-top">' + avatar(d.siswa_nama, ok ? d.siswa_avatar : null) +
                        '<div class="sc-res-id"><div class="sc-res-name">' + esc(name) + '</div>' +
                        '<div class="sc-res-class">' + esc(meta) + '</div></div></div>' +
                    '<span class="sc-res-badge">' + esc(badge) + '</span>' +
                    times +
                    '<div class="sc-res-msg">' + esc(res.message || '') + '</div>' +
                '</div>';

            play(sound);
            clearTimeout(state.resTimer);
            state.resTimer = setTimeout(resetResult, RESULT_MS);
        }

        /* ---------------- Kirim scan (AJAX, berurutan) ---------------- */
        var queue = [], busy = false;
        $('form-scan').addEventListener('submit', function (e) {
            e.preventDefault();
            var code = input.value.trim();
            input.value = '';
            focusInput();
            touch();
            if (!code) { return; }
            queue.push(code);
            pump();
        });
        function pump() {
            if (busy || !queue.length) { return; }
            busy = true;
            send(queue.shift()).then(function () { busy = false; touch(); pump(); });
        }
        function fail(code, message) {
            return { status: false, type: 'error_system', message: message, data: { rfid: code } };
        }
        function send(code) {
            var ts = Date.now();
            return fetch(URLS.scan, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ rfid: code })
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (j) { return { http: r.status, json: j }; });
            }).then(function (x) {
                var res;
                if (x.http === 419) { res = fail(code, 'Sesi halaman kedaluwarsa. Muat ulang halaman (F5).'); }
                else if (x.http === 401) { res = fail(code, 'Sesi login berakhir. Silakan login kembali.'); }
                else if (x.http === 403) { res = fail(code, x.json.message || 'Anda tidak memiliki izin untuk scan absensi.'); }
                else if (x.http >= 200 && x.http < 300 && x.json && x.json.status !== undefined) { res = x.json; }
                else { res = fail(code, 'Server mengembalikan kesalahan (' + x.http + ').'); }

                setOnline(true);
                showResult(res);
                if (res.status && res.dashboard) { render(res.dashboard, ts); }
            }).catch(function () {
                setOnline(false);
                showResult(fail(code, 'Tidak dapat terhubung ke server. Scan belum tersimpan, silakan ulangi.'));
            });
        }

        /* ---------------- Hot reload: tiap 1 menit bila tidak ada aktivitas scan ---------------- */
        setInterval(function () {
            if (document.hidden || busy || queue.length) { return; }
            var now = Date.now();
            if (now - lastActivity >= IDLE_MS && now - lastSync >= IDLE_MS) { refresh(); }
        }, 1000);

        /* ---------------- Mulai ---------------- */
        tick();
        setInterval(tick, 1000);
        if (window.__SCAN_INIT) { render(window.__SCAN_INIT, Date.now()); } else { refresh(); }
        focusInput();
    })();
</script>
@endsection