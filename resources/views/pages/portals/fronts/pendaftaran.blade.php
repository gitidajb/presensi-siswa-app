@extends('layouts.fronts.app')

@section('title', 'Pendaftaran Siswa Baru')

@section('css')
<style>
    /* ============ SPMB — warna mengikuti tema: rgba(var(--ds-primary-rgb), 1) ============ */
    .ppdb-page{
        --p-rgb:var(--ds-primary-rgb,29,78,216);
        --p:rgba(var(--p-rgb),1);
        --p-soft:rgba(var(--p-rgb),.07);
        --p-mid:rgba(var(--p-rgb),.14);
        --p-line:rgba(var(--p-rgb),.3);
        --p-ring:rgba(var(--p-rgb),.16);
        --ink:#1b2430;--muted:#64748b;--faint:#94a3b8;--line:#e4e9f1;
        position:relative;width:100vw;max-width:100vw;margin-left:calc(50% - 50vw);
        background:#fff;color:var(--ink);
    }
    body{overflow-x:clip}
    @media(prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}
    .ppdb-page [id]{scroll-margin-top:24px}
    .ppdb-wrap{max-width:1180px;margin:0 auto;padding:0 18px}
    .d-flex{display:flex; align-items:center; gap: 10px;}
    /* ---------- Seksi: latar selang-seling putih / tint primary ---------- */
    .ppdb-section{padding:80px 0}
    .ppdb-bg-white{background-color:#fff}
    .ppdb-bg-tint{background-color:rgba(var(--p-rgb),.055)}
    .ppdb-sec-head{max-width:640px;margin:0 0 44px}
    .ppdb-sec-head h2{font-size:clamp(26px,3.4vw,36px);line-height:1.15;font-weight:800;color:var(--ink);margin:0 0 12px}
    .ppdb-sec-head p{font-size:15px;line-height:1.65;color:var(--muted);margin:0}
    .ppdb-text-color{color:var(--p)}
    /* ---------- Tombol ---------- */
    .ppdb-btn{border:0;border-radius:10px;padding:14px 30px;font-size:15px;font-weight:700;cursor:pointer;transition:filter .15s,transform .15s,background-color .15s,border-color .15s}
    a.ppdb-btn{display:inline-flex;align-items:center;justify-content:center;text-decoration:none}
    .ppdb-btn:focus-visible{outline:3px solid var(--p-ring);outline-offset:2px}
    .ppdb-btn:disabled{opacity:.4;cursor:not-allowed}
    .ppdb-btn-next,.ppdb-btn-submit{background-color:rgba(var(--p-rgb),1);color:#fff}
    .ppdb-btn-next:hover,.ppdb-btn-submit:hover{filter:brightness(.92);transform:translateY(-1px)}
    .ppdb-btn-prev,.ppdb-btn-outline{background:#fff;color:#475569;border:1.5px solid var(--line);padding:12.5px 26px}
    .ppdb-btn-prev:not(:disabled):hover{background:#f1f5f9}
    .ppdb-btn-outline{color:var(--p);border-color:var(--p-line);padding:12.5px 30px}
    .ppdb-btn-outline:hover{background:var(--p-soft);border-color:var(--p)}

    /* ---------- Hero (putih, full layar) ---------- */
    .ppdb-hero{
        position:relative;overflow:hidden;display:flex;align-items:center;background-color:#fff;
        min-height:calc(100vh - var(--ppdb-offset,0px));min-height:calc(100svh - var(--ppdb-offset,0px));
        padding:80px 0;
    }
    .ppdb-hero::before,.ppdb-hero::after{content:"";position:absolute;border-radius:50%;pointer-events:none}
    .ppdb-hero::before{width:560px;height:560px;right:-170px;top:-190px;background:rgba(var(--p-rgb),.06)}
    .ppdb-hero::after{width:340px;height:340px;left:-130px;bottom:-110px;background:rgba(var(--p-rgb),.04)}
    .ppdb-hero .ppdb-wrap{position:relative;z-index:1;width:100%}
    .ppdb-hero-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:64px;align-items:end}
    .ppdb-badge{display:inline-block;padding:6px 14px;border-radius:30px;background:var(--p-mid);color:var(--p);font-size:12.5px;font-weight:700}
    .ppdb-hero h1{font-size:clamp(36px,5.6vw,64px);line-height:1.06;font-weight:800;letter-spacing:-.02em;color:var(--ink);margin:20px 0 18px}
    .ppdb-hero-lead{max-width:520px;font-size:clamp(15px,1.6vw,18px);line-height:1.65;color:var(--muted);margin:0 0 26px}
    .ppdb-hero-actions{display:flex;flex-wrap:wrap;gap:12px}
    .ppdb-hero-card{padding:28px;border-radius:22px;background:var(--p-soft);border:1px solid var(--p-mid)}
    .ppdb-hero-card h2{font-size:17px;font-weight:800;color:var(--ink);margin:0 0 4px}
    .ppdb-hero-card>p{font-size:13px;color:var(--muted);margin:0 0 14px}
    .ppdb-hero-card .ppdb-empty-line{margin:0;font-size:14px;color:var(--muted)}
    .ppdb-waves{list-style:none;margin:0;padding:0;display:grid;gap:10px}
    .ppdb-wave{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:14px 16px;border-radius:14px;background:#fff;border:1px solid var(--p-mid)}
    .ppdb-wave.is-open{border-color:var(--p);box-shadow:0 0 0 3px var(--p-ring)}
    .ppdb-wave.is-closed{opacity:.68}
    .ppdb-wave strong{display:block;font-size:14.5px;font-weight:800;color:var(--ink)}
    .ppdb-wave-date{display:block;margin-top:2px;font-size:12.5px;color:var(--muted)}
    .ppdb-wave-state{flex:0 0 auto;padding:4px 11px;border-radius:20px;font-size:11.5px;font-weight:700}
    .ppdb-wave-state.open{background-color:rgba(var(--p-rgb),1);color:#fff}
    .ppdb-wave-state.soon{background:var(--p-mid);color:var(--p)}
    .ppdb-wave-state.closed{background:#eef1f5;color:#64748b}
    .ppdb-hero-now{display:flex;align-items:center;gap:14px;max-width:520px;margin:0 0 26px;padding:14px 18px;border-radius:16px;background:#fff;border:1px solid var(--p-mid);box-shadow:0 16px 32px -26px rgba(var(--p-rgb),.55)}
    .ppdb-hero-now .ppdb-section-icon{flex:0 0 44px;width:44px;height:44px;border-radius:13px}
    .ppdb-hero-now small{display:block;font-size:12px;color:var(--muted)}
    .ppdb-hero-now strong{display:block;font-size:15.5px;font-weight:800;color:var(--ink)}
    .ppdb-hero-now .d{display:block;font-size:13px;color:var(--muted)}
    .ppdb-tag{flex:0 0 auto;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:var(--p-mid);color:var(--p)}
    .ppdb-tag.req{background-color:rgba(var(--p-rgb),1);color:#fff}

    /* ---------- Cek status ---------- */
    .ppdb-status-card{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:20px 40px;align-items:center;padding:32px 36px;background:#fff;border:1px solid var(--line);border-radius:22px;box-shadow:0 20px 44px -32px rgba(var(--p-rgb),.45)}
    .ppdb-status-intro{display:flex;align-items:center;gap:16px}
    .ppdb-section-icon{flex:0 0 48px;width:48px;height:48px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:var(--p-soft);color:var(--p)}
    .ppdb-section-icon svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .ppdb-status-intro h2{font-size:21px;font-weight:800;color:var(--ink);margin:0 0 4px}
    .ppdb-status-intro p{font-size:13px;line-height:1.55;color:var(--muted);margin:0}
    .ppdb-status-form{display:flex;align-items:flex-end;gap:12px}
    .ppdb-status-form .ppdb-field{flex:1}
    .ppdb-status-form .ppdb-btn{min-height:52px;padding-top:0;padding-bottom:0}
    .ppdb-token-box{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 20px;border-radius:14px;background:var(--p-soft);border:1px solid var(--p-mid);border-left:4px solid var(--p)}
    .ppdb-token-box p{margin:0 0 4px;font-size:13px;color:#334155}
    .ppdb-token-box strong{display:block;font-size:22px;font-weight:800;letter-spacing:.06em;color:var(--p);overflow-wrap:anywhere}
    .ppdb-result{grid-column:1/-1;padding:20px 22px;border-radius:16px;background:#f8fafc;border:1px solid var(--line)}
    .ppdb-result-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:16px}
    .ppdb-result-head small{font-size:12px;color:var(--muted)}
    .ppdb-pill{display:inline-block;padding:6px 14px;border-radius:30px;font-size:13px;font-weight:800}
    .ppdb-pill.ok{background:#dcfce7;color:#166534}
    .ppdb-pill.warn{background:#fef3c7;color:#92400e}
    .ppdb-pill.bad{background:#fee2e2;color:#991b1b}
    .ppdb-pill.info{background:var(--p-mid);color:var(--p)}
    .ppdb-result dl{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px 24px;margin:0}
    .ppdb-result dt{font-size:12px;color:var(--muted);margin-bottom:3px}
    .ppdb-result dd{font-size:14px;font-weight:650;color:var(--ink);margin:0;overflow-wrap:anywhere}
    .ppdb-result-note{margin:16px 0 0;padding-top:14px;border-top:1px solid var(--line);font-size:13px;line-height:1.6;color:#475569}
    .ppdb-result-empty{background:#fef2f2;border-color:#fecaca;color:#991b1b;font-size:13.5px;line-height:1.6}

    /* ---------- Garis tahapan (dipakai di Tahapan Pendaftaran) ---------- */
    .ppdb-flow-list{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:0 24px}
    .ppdb-flow-list li{position:relative;padding-top:66px}
    .ppdb-flow-list .n{position:absolute;top:0;left:0;width:46px;height:46px;border-radius:50%;display:flex;align-items:center;justify-content:center;background-color:rgba(var(--p-rgb),1);color:#fff;font-size:17px;font-weight:800;box-shadow:0 0 0 6px var(--p-mid)}
    .ppdb-flow-list li:not(:last-child)::after{content:"";position:absolute;top:22px;left:62px;right:-12px;height:2px;background:var(--p-line)}
    .ppdb-flow-list h3{font-size:17px;font-weight:800;color:var(--ink);margin:0 0 8px}
    .ppdb-flow-list p{font-size:13.5px;line-height:1.65;color:var(--muted);margin:0}
    .ppdb-flow-list a{color:var(--p);font-weight:700;text-decoration:none}
    .ppdb-flow-list a:hover{text-decoration:underline}

    /* ---------- Persiapan pendaftaran ---------- */
    .ppdb-prep{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);gap:24px;align-items:start}
    .ppdb-prep-card{padding:28px 30px;background:#fff;border:1px solid var(--line);border-radius:20px}
    .ppdb-prep-card h3{font-size:18px;font-weight:800;color:var(--ink);margin:0 0 4px}
    .ppdb-prep-card>p{font-size:13px;color:var(--muted);margin:0 0 8px}
    .ppdb-prep-list{list-style:none;margin:0;padding:0}
    .ppdb-prep-list li{display:flex;align-items:flex-start;gap:14px;padding:15px 0;border-top:1px solid var(--line)}
    .ppdb-prep-list li::before{content:"\2713";flex:0 0 24px;width:24px;height:24px;margin-top:1px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--p-soft);color:var(--p);font-size:13px;font-weight:800}
    .ppdb-prep-list .t{flex:1;min-width:0}
    .ppdb-prep-list strong{display:block;font-size:14.5px;font-weight:700;color:var(--ink)}
    .ppdb-prep-list .d{display:block;margin-top:2px;font-size:13px;line-height:1.6;color:var(--muted)}
    .ppdb-prep-note{margin:24px 0 0;padding:16px 20px;border-radius:14px;background:#fff;border:1px solid var(--p-mid);border-left:4px solid var(--p);font-size:13.5px;line-height:1.6;color:#334155}

    /* ---------- Jurusan ---------- */
    .ppdb-jur-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px}
    .ppdb-jur{display:flex;flex-direction:column;align-items:flex-start;padding:24px;background:rgba(var(--p-rgb),.03);border:1px solid var(--line);border-radius:18px;transition:border-color .15s,box-shadow .15s}
    .ppdb-jur:hover{border-color:var(--p-line);box-shadow:0 20px 38px -28px rgba(var(--p-rgb),.55)}
    .ppdb-jur-code{display:inline-flex;align-items:center;justify-content:center;min-width:46px;height:46px;padding:0 12px;border-radius:13px;background:var(--p-soft);color:var(--p);font-size:15px;font-weight:800}
    .ppdb-jur h3{font-size:18px;line-height:1.3;font-weight:800;color:var(--ink);margin:18px 0 8px}
    .ppdb-jur p{font-size:13.5px;line-height:1.65;color:var(--muted);margin:0}
    .ppdb-jur a{margin-top:auto;padding-top:20px;font-size:13px;font-weight:700;color:var(--p);text-decoration:none}
    .ppdb-jur a:hover{text-decoration:underline}
    .ppdb-empty{padding:22px;border:1px dashed var(--p-line);border-radius:16px;background:#fff;color:var(--muted);font-size:14px;margin:0}

    /* ---------- Form pendaftaran (minimalis) ---------- */
    .ppdb-shell{background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden;box-shadow:0 26px 54px -38px rgba(var(--p-rgb),.4)}

    /* stepper horizontal — gaya sama dengan Tahapan Pendaftaran */
    .ppdb-stepper{display:grid;grid-template-columns:repeat(7,minmax(112px,1fr));gap:0 12px;padding:36px 48px 30px;overflow-x:auto;scrollbar-width:none;border-bottom:1px solid var(--line)}
    .ppdb-stepper::-webkit-scrollbar{display:none}
    .ppdb-step{position:relative;padding-top:58px;font-size:13px;font-weight:650;line-height:1.35;color:var(--faint);transition:color .2s}
    .ppdb-step .step-number{position:absolute;top:0;left:0;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#fff;color:var(--faint);border:2px solid var(--line);font-size:15px;font-weight:800;transition:background-color .2s,color .2s,border-color .2s,box-shadow .2s}
    .ppdb-step:not(:last-child)::after{content:"";position:absolute;top:20px;left:56px;right:2px;height:2px;background:var(--line);transition:background-color .2s}
    .ppdb-step.active{color:var(--ink)}
    .ppdb-step.active .step-number{background-color:rgba(var(--p-rgb),1);color:#fff;border-color:transparent;box-shadow:0 0 0 5px var(--p-mid)}
    .ppdb-step.done{color:#475569}
    .ppdb-step.done .step-number{font-size:0;background:var(--p-soft);color:var(--p);border-color:var(--p)}
    .ppdb-step.done .step-number::after{content:"\2713";font-size:15px;line-height:1}
    .ppdb-step.done::after{background-color:rgba(var(--p-rgb),1)}
    .ppdb-progress{height:3px;background:var(--p-soft)}
    .ppdb-progress span{display:block;height:100%;width:14.285%;background-color:rgba(var(--p-rgb),1);transition:width .3s ease}

    .ppdb-alert{margin:28px 48px 0;padding:14px 18px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px}
    .ppdb-alert strong{display:block;margin-bottom:4px}
    .ppdb-alert ul{margin:0;padding-left:18px}

    .ppdb-form-body{padding:44px 48px 36px}
    .ppdb-panel{display:none}
    .ppdb-panel.active{display:block;animation:ppdbFade .25s ease}
    @keyframes ppdbFade{from{opacity:.3;transform:translateY(5px)}to{opacity:1;transform:none}}
    .ppdb-section-title{margin-bottom:32px}
    .ppdb-section-title h3{font-size:24px;font-weight:800;color:var(--ink);margin:0 0 6px}
    .ppdb-section-title p{font-size:14px;line-height:1.55;color:var(--muted);margin:0}

    .ppdb-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px 28px}
    .ppdb-field{min-width:0}
    .ppdb-field.full{grid-column:1/-1}
    .ppdb-field label{display:block;font-size:14px;font-weight:600;color:#334155;margin-bottom:8px}
    .ppdb-field label .required{color:#dc2626}
    .ppdb-field input,.ppdb-field select,.ppdb-field textarea{
        width:100%;min-height:52px;padding:12px 16px;border:1px solid #d8dfea;border-radius:12px;
        background-color:#fff;color:var(--ink);font-size:15px;outline:none;
        transition:border-color .15s,box-shadow .15s;
    }
    .ppdb-field input:hover,.ppdb-field select:hover,.ppdb-field textarea:hover{border-color:var(--p-line)}
    .ppdb-field input:focus,.ppdb-field select:focus,.ppdb-field textarea:focus{border-color:var(--p);box-shadow:0 0 0 3px var(--p-ring)}
    .ppdb-field input:user-invalid,.ppdb-field select:user-invalid,.ppdb-field textarea:user-invalid{border-color:#dc2626}
    .ppdb-field textarea{min-height:116px;resize:vertical;line-height:1.5}
    .ppdb-field select{
        appearance:none;-webkit-appearance:none;padding-right:42px;cursor:pointer;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
        background-repeat:no-repeat;background-position:right 18px center;
    }
    .ppdb-field input::placeholder,.ppdb-field textarea::placeholder{color:#a3aebd}
    .ppdb-help{font-size:11px;color:var(--faint);margin-top:5px}
    .ppdb-error{font-size:12px;color:#dc2626;margin-top:5px}

    .ppdb-hint{padding:15px 18px;background:var(--p-soft);border-radius:10px;color:#475569;font-size:13px;line-height:1.6;margin-bottom:22px}
    .ppdb-subtitle{grid-column:1/-1;display:flex;align-items:center;gap:12px;margin-top:8px;font-size:13px;font-weight:800;color:var(--p)}
    .ppdb-subtitle:first-child{margin-top:0}
    .ppdb-subtitle::after{content:"";flex:1;height:1px;background:var(--line)}

    .ppdb-upload-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
    .ppdb-upload{padding:22px;border:1px dashed #cbd5e1;border-radius:14px;background:#fff;transition:border-color .15s,background-color .15s}
    .ppdb-upload:hover,.ppdb-upload:focus-within{border-color:var(--p);background:var(--p-soft)}
    .ppdb-upload label{display:block;font-size:13.5px;font-weight:700;color:var(--ink);margin-bottom:4px}
    .ppdb-upload label .required{color:#dc2626}
    .ppdb-upload label .opt{font-weight:400;color:var(--faint)}
    .ppdb-upload p{font-size:12px;line-height:1.5;color:var(--muted);margin:0 0 13px}
    .ppdb-upload input{width:100%;font-size:12px;color:var(--muted)}
    .ppdb-upload input::file-selector-button{margin-right:12px;padding:8px 15px;border:0;border-radius:8px;background-color:rgba(var(--p-rgb),1);color:#fff;font-size:12px;font-weight:700;cursor:pointer;transition:filter .15s}
    .ppdb-upload input::file-selector-button:hover{filter:brightness(.9)}
    .ppdb-upload .file-name{margin-top:10px;font-size:12px;font-weight:600;color:var(--p);overflow-wrap:anywhere}
    .ppdb-upload .file-name:empty{display:none}
    .ppdb-upload .file-name::before{content:"\2713\00a0"}

    .ppdb-review{margin-top:24px;padding:16px 18px;background:#f8fafc;border-radius:12px}
    .ppdb-review h4{font-size:13.5px;font-weight:800;color:var(--ink);margin:0 0 6px}
    .ppdb-review p{font-size:12.5px;line-height:1.6;color:var(--muted);margin:0}
    .ppdb-check{display:flex;align-items:flex-start;gap:12px;margin-top:14px;font-size:13px;line-height:1.55;color:#475569;cursor:pointer}
    .ppdb-check input{flex:0 0 auto;width:18px;height:18px;margin-top:2px;accent-color:rgba(var(--p-rgb),1)}

    .ppdb-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:22px 48px;background:#fff;border-top:1px solid var(--line)}
    .ppdb-step-count{font-size:12.5px;font-weight:600;color:var(--faint)}
    .ppdb-foot{text-align:center;color:var(--muted);font-size:12px;margin:20px 0 0}

    /* ---------- Responsif ---------- */
    @media(max-width:960px){
        .ppdb-section{padding:56px 0}
        .ppdb-hero{min-height:auto;padding:56px 0 64px}
        .ppdb-hero-grid{grid-template-columns:1fr;gap:36px}
        .ppdb-status-card{grid-template-columns:1fr}
        .ppdb-prep{grid-template-columns:1fr}
        .ppdb-stepper{padding:30px 28px 24px}
        .ppdb-form-body{padding:34px 28px 28px}
        .ppdb-alert{margin:24px 28px 0}
        .ppdb-actions{padding:18px 28px}
        .ppdb-flow-list{grid-template-columns:1fr;gap:0}
        .ppdb-flow-list li{padding:0 0 30px 68px;min-height:46px}
        .ppdb-flow-list li:not(:last-child)::after{top:52px;left:22px;right:auto;width:2px;height:calc(100% - 52px)}
    }
    @media(max-width:640px){
        .ppdb-wrap{padding:0 12px}
        .ppdb-hero-card{padding:22px}
        .ppdb-prep-card{padding:22px 20px}
        .ppdb-field input,.ppdb-field select,.ppdb-field textarea{font-size:16px}
        .ppdb-hero-actions .ppdb-btn{flex:1 1 100%}
        .ppdb-status-card{padding:24px 20px;border-radius:18px}
        .ppdb-status-form{flex-direction:column;align-items:stretch}
        .ppdb-status-form .ppdb-btn{min-height:0;padding:13px 18px}
        .ppdb-shell{border-radius:16px}
        .ppdb-stepper{padding:24px 18px 20px}
        .ppdb-form-body{padding:26px 18px 22px}
        .ppdb-alert{margin:20px 18px 0}
        .ppdb-grid,.ppdb-upload-list{grid-template-columns:1fr}
        .ppdb-field.full{grid-column:auto}
        .ppdb-actions{padding:16px 18px}
        .ppdb-btn{padding:12px 18px}
        .ppdb-btn-prev{padding:10.5px 16px}
        .ppdb-section-title h3{font-size:19px}
    }
    @media(prefers-reduced-motion:reduce){
        html{scroll-behavior:auto}
        .ppdb-panel.active{animation:none}
        .ppdb-progress span,.ppdb-btn,.ppdb-step,.ppdb-step .step-number{transition:none}
    }

    /* ---------- Reset tercakup ---------- */
    .ppdb-page *,.ppdb-page *::before,.ppdb-page *::after{box-sizing:border-box}
    .ppdb-page h1,.ppdb-page h2,.ppdb-page h3,.ppdb-page h4,.ppdb-page p,.ppdb-page ul,.ppdb-page ol{margin-top:0}
    .ppdb-page button,.ppdb-page input,.ppdb-page select,.ppdb-page textarea{font-family:inherit}

    /* ---------- Hero: judul, gelombang & kuota, foto ---------- */
    .ppdb-hero h1{font-size:clamp(32px,4.2vw,52px);line-height:1.12}
    .ppdb-hero-now{display:block;padding:0;overflow:hidden;max-width:520px;margin:0 0 28px;border-radius:16px;background:#fff;border:1px solid var(--p-mid);box-shadow:0 16px 32px -26px rgba(var(--p-rgb),.55)}
    .ppdb-now-top{display:flex;align-items:center;gap:14px;padding:16px 20px}
    .ppdb-now-quota{display:flex;align-items:center;gap:10px;padding:12px 20px;background:var(--p-soft);border-top:1px solid var(--p-mid);font-size:13.5px;font-weight:600;color:var(--ink)}
    .ppdb-now-quota svg{flex:0 0 18px;width:18px;height:18px;fill:none;stroke:var(--p);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .ppdb-now-quota b{color:var(--p);font-size:17px;font-weight:800}
    .ppdb-hero-visual{display:flex;flex-direction:column;align-items:center;gap:22px}
    .ppdb-hero-visual img{display:block;width:100%;max-width:520px;max-height:540px;object-fit:contain;object-position:bottom;filter:drop-shadow(0 26px 30px rgba(var(--p-rgb),.22))}
    .ppdb-photo-ph{display:none;width:100%;max-width:460px;color:var(--p)}
    .ppdb-dl svg{width:18px;height:18px;margin-right:10px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

    /* ---------- Kartu data pendaftaran ---------- */
    .ppdb-reg{background:#fff;border:1px solid var(--p-mid);border-radius:22px;overflow:hidden;box-shadow:0 30px 60px -40px rgba(var(--p-rgb),.45)}
    .ppdb-reg-head{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:20px;align-items:center;padding:28px 32px;background:var(--p-soft);border-bottom:1px solid var(--p-mid)}
    .ppdb-reg-avatar{width:68px;height:68px;border-radius:50%;display:grid;place-items:center;background:var(--p);color:#fff;font-size:24px;font-weight:700;letter-spacing:.02em;box-shadow:0 0 0 5px #fff,0 0 0 6px var(--p-mid)}
    .ppdb-reg-name{margin:0 0 6px;font-size:clamp(20px,2.4vw,27px);font-weight:800;line-height:1.2;color:var(--ink,#0f172a);overflow-wrap:anywhere}
    .ppdb-reg-meta{display:flex;flex-wrap:wrap;gap:4px 18px;margin:0;font-size:14px;color:#475569}
    .ppdb-reg-meta span{display:inline-flex;align-items:center;gap:6px}
    .ppdb-reg-meta svg{width:15px;height:15px;fill:none;stroke:var(--p);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .ppdb-reg-ticket{padding:12px 16px 12px 18px;border:1.5px dashed rgba(var(--p-rgb),.45);border-radius:14px;background:#fff;text-align:left;min-width:210px}
    .ppdb-reg-ticket small{display:block;font-size:12px;color:#64748b;margin-bottom:2px}
    .ppdb-reg-ticket strong{display:block;font-size:19px;font-weight:800;letter-spacing:.06em;color:var(--p);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
    .ppdb-reg-ticket button{appearance:none;border:0;background:none;padding:6px 0 0;font-size:13px;font-weight:600;color:var(--p);cursor:pointer}
    .ppdb-reg-ticket button:hover{text-decoration:underline}

    .ppdb-reg-status{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);gap:24px 40px;align-items:center;padding:24px 32px;border-bottom:1px solid var(--p-mid)}
    .ppdb-pill{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;font-size:14px;font-weight:700}
    .ppdb-pill::before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}
    .ppdb-pill.is-pending{background:#fef3c7;color:#92400e}
    .ppdb-pill.is-verified{background:#dcfce7;color:#166534}
    .ppdb-pill.is-rejected{background:#fee2e2;color:#991b1b}
    .ppdb-reg-status p{margin:10px 0 0;font-size:14.5px;line-height:1.6;color:#475569}
    .ppdb-tl{display:flex;list-style:none;margin:0;padding:0}
    .ppdb-tl li{flex:1;position:relative;text-align:center;font-size:13px;font-weight:600;color:#94a3b8;padding-top:30px}
    .ppdb-tl li::before{content:"";position:absolute;top:6px;left:50%;width:16px;height:16px;margin-left:-8px;border-radius:50%;background:#fff;border:2px solid #cbd5e1;z-index:1}
    .ppdb-tl li::after{content:"";position:absolute;top:13px;left:-50%;width:100%;height:2px;background:#e2e8f0}
    .ppdb-tl li:first-child::after{display:none}
    .ppdb-tl li.done,.ppdb-tl li.current{color:var(--ink,#0f172a)}
    .ppdb-tl li.done::before{background:var(--p);border-color:var(--p)}
    .ppdb-tl li.done::after,.ppdb-tl li.current::after,.ppdb-tl li.bad::after{background:var(--p)}
    .ppdb-tl li.current::before{border-color:var(--p);box-shadow:0 0 0 4px var(--p-mid)}
    .ppdb-tl li.bad{color:#991b1b}
    .ppdb-tl li.bad::before{background:#dc2626;border-color:#dc2626}
    .ppdb-note{grid-column:1/-1;margin:0;padding:12px 16px;border-radius:12px;background:#f8fafc;border-left:4px solid var(--p);font-size:14px;line-height:1.6;color:#334155}
    .ppdb-note.is-rejected{background:#fef2f2;border-left-color:#dc2626;color:#7f1d1d}
    .ppdb-note b{display:block;margin-bottom:2px}

    .ppdb-reg-body{display:grid;grid-template-columns:230px minmax(0,1fr)}
    .ppdb-tabs{display:flex;flex-direction:column;gap:4px;padding:20px 16px;border-right:1px solid var(--p-mid);background:#fbfcfe}
    .ppdb-tab-btn{appearance:none;border:0;background:transparent;display:flex;align-items:center;gap:12px;width:100%;padding:11px 14px;border-radius:12px;font-size:14.5px;font-weight:600;color:#475569;text-align:left;cursor:pointer;transition:background .15s,color .15s}
    .ppdb-tab-btn svg{flex:0 0 18px;width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .ppdb-tab-btn:hover{background:var(--p-soft);color:var(--p)}
    .ppdb-tab-btn:focus-visible{outline:2px solid var(--p);outline-offset:2px}
    .ppdb-tab-btn.active{background:var(--p);color:#fff;box-shadow:0 10px 20px -12px rgba(var(--p-rgb),.8)}
    .ppdb-tab-panel{display:none;padding:30px 36px 34px}
    .ppdb-tab-panel.active{display:block;animation:ppdbTab .22s ease-out}
    @keyframes ppdbTab{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
    .ppdb-tab-panel>h3{margin:0 0 18px;font-size:20px;font-weight:800;color:var(--ink,#0f172a)}
    .ppdb-grp+.ppdb-grp{margin-top:30px}
    .ppdb-grp-title{margin:0 0 6px;padding-left:12px;border-left:3px solid var(--p);font-size:15px;font-weight:700;line-height:1.2;color:var(--ink,#0f172a)}
    .ppdb-rows{margin:0}
    .ppdb-row{display:grid;grid-template-columns:200px minmax(0,1fr);gap:4px 20px;padding:12px 0;border-bottom:1px solid #eef2f7}
    .ppdb-row:last-child{border-bottom:0}
    .ppdb-row dt{font-size:14px;font-weight:500;color:#64748b}
    .ppdb-row dd{margin:0;font-size:15px;font-weight:600;color:var(--ink,#0f172a);overflow-wrap:anywhere}
    .ppdb-nil{color:#94a3b8;font-style:italic;font-weight:400}
    .ppdb-file{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--p-mid);border-radius:14px}
    .ppdb-file+.ppdb-file{margin-top:10px}
    .ppdb-file-ext{flex:0 0 46px;height:46px;border-radius:12px;display:grid;place-items:center;background:var(--p-soft);color:var(--p);font-size:12px;font-weight:800;text-transform:uppercase}
    .ppdb-file-info{flex:1;min-width:0}
    .ppdb-file-info strong{display:block;font-size:15px}
    .ppdb-file-info span{display:block;font-size:13px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .ppdb-file-size{font-size:13px;font-weight:600;color:#64748b;white-space:nowrap}
    .ppdb-reg-foot{padding:16px 32px;border-top:1px solid var(--p-mid);font-size:14px;color:#64748b;text-align:center}
    .ppdb-reg-foot a{font-weight:700;color:var(--p)}

    @media (max-width:900px){
        .ppdb-reg-head{grid-template-columns:auto minmax(0,1fr);padding:22px 20px}
        .ppdb-reg-ticket{grid-column:1/-1}
        .ppdb-reg-status{grid-template-columns:1fr;padding:20px}
        .ppdb-reg-body{grid-template-columns:1fr}
        .ppdb-tabs{flex-direction:row;overflow-x:auto;border-right:0;border-bottom:1px solid var(--p-mid);padding:12px;scrollbar-width:none}
        .ppdb-tabs::-webkit-scrollbar{display:none}
        .ppdb-tab-btn{width:auto;white-space:nowrap;flex:0 0 auto}
        .ppdb-tab-panel{padding:24px 20px 28px}
        .ppdb-reg-foot{padding:14px 20px}
    }
    @media (max-width:560px){
        .ppdb-row{grid-template-columns:1fr;gap:2px;padding:10px 0}
        .ppdb-reg-avatar{width:54px;height:54px;font-size:19px}
    }
    @media (prefers-reduced-motion:reduce){.ppdb-tab-panel.active{animation:none}}
    @media (max-width: 767.98px) {
        .ppdb-page{ 
            margin-top: 80px;
        }
        .ppdb-page .ppdb-hero,
        .ppdb-page .ppdb-section {
            padding: 20px;
        }
        .ppdb-actions {
            flex-direction: column-reverse; /* Tombol utama tetap di atas, tombol kembali di bawah */
            align-items: stretch;           /* Tombol melebar penuh (100%) agar mudah ditekan jempol */
            padding: 16px 20px;             /* Padding kiri-kanan dikecilkan */
        }
    }
</style>
@endsection

@section('content')
@php
    $fmtSize = fn ($kb) => $kb >= 1024
        ? rtrim(rtrim(number_format($kb / 1024, 1), '0'), '.') . ' MB'
        : $kb . ' KB';
@endphp
<div class="ppdb-page">
    <!-- ========== HERO ========== -->
    <header class="ppdb-hero" id="beranda">
        <div class="ppdb-wrap">
            <div class="ppdb-hero-grid">
                <div class="">
                    <span class="ppdb-badge">Penerimaan Peserta Didik Baru</span>
                    <h1>{!! preg_replace('/\*(.+?)\*/u', '<span class="ppdb-text-color">$1</span>', e($settings['hero_title'] ?? '')) !!}</h1>
                    <p class="ppdb-hero-lead">{{ $settings['hero_lead'] ?? '' }}</p>
                    <div class="ppdb-hero-now">
                        <div class="ppdb-now-top">
                            <div class="ppdb-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
                            <div class="w-full d-flex">
                                <div>
                                    <small>Gelombang pendaftaran</small>
                                    @if($activeSchedule)
                                        <strong>{{ $activeSchedule->name }}</strong>
                                        <span class="d">{{ $activeSchedule->start_date->translatedFormat('d M Y') }} – {{ $activeSchedule->end_date->translatedFormat('d M Y') }}</span>
                                    @elseif($upcomingSchedule)
                                        <strong>{{ $upcomingSchedule->name }}</strong>
                                        <span class="d">Dibuka {{ $upcomingSchedule->start_date->translatedFormat('d M Y') }} – {{ $upcomingSchedule->end_date->translatedFormat('d M Y') }}</span>
                                    @else
                                        <strong>Belum dibuka</strong>
                                        <span class="d">Pantau informasi terbaru dari panitia SPMB.</span>
                                    @endif
                                </div>
                                @php $heroSchedule = $activeSchedule ?? $upcomingSchedule; @endphp
                                @if($heroSchedule && $heroSchedule->quota > 0)
                                    <div class="ml-auto text-center">
                                        <i data-lucide="users" class="w-10 h-10 text-bold ppdb-text-color"></i>
                                        <b class="ppdb-text-color">± {{ $heroSchedule->quota }}</b>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="ppdb-hero-actions">
                        <a href="#formulir" class="ppdb-btn ppdb-btn-next">Mulai mendaftar</a>
                        <a href="#cek-status" class="ppdb-btn ppdb-btn-outline">Cek status pendaftaran</a>

                    </div>
                </div>

                <div class="ppdb-hero-visual">
                    <!-- Ganti dengan foto siswa aktif berlatar transparan (PNG), tanpa frame -->
                    @if($heroImageUrl = \App\Models\Ppdb\Setting::resolveUrl($settings['hero_image'] ?? null))<img src="{{ $heroImageUrl }}" alt="Siswa aktif" onerror="this.style.display='none'">
                    @endif
                    @if($brosurUrl = \App\Models\Ppdb\Setting::resolveUrl($settings['brosur_url'] ?? null))
                    <a href="{{ $brosurUrl }}" download target="_blank" rel="noopener" class="ppdb-btn ppdb-btn-outline ppdb-dl"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>Download brosur</a>
                    @endif
                </div>
            </div>
        </div>
    </header>

<!-- ========== CEK STATUS PENDAFTARAN ========== -->
    <section class="ppdb-section ppdb-bg-tint" id="cek-status">
        <div class="ppdb-wrap">
            <div class="ppdb-status-card">
                <div class="ppdb-status-intro">
                    <div class="ppdb-section-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div>
                    <div>
                        <h2>Cek status pendaftaran</h2>
                        <p>Masukkan token register yang Anda terima setelah formulir terkirim.</p>
                    </div>
                </div>

                <form class="ppdb-status-form" method="GET" action="{{ route('ppdb.registration.create') }}#cek-status">
                    <div class="ppdb-field">
                        <label for="statusToken">Token register</label>
                        <input type="text" id="statusToken" name="token" value="{{ $statusTokenInput }}" required autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Masukkan token register">
                    </div>
                    <button type="submit" class="ppdb-btn ppdb-btn-next">Cek status</button>
                </form>

                @if(!empty($statusThrottled))
                    <div class="ppdb-alert" style="margin:16px 0 0">Terlalu banyak percobaan. Silakan coba lagi dalam 1 menit.</div>
                @elseif($statusChecked)
                    @if($statusApplicant)
                        <div class="ppdb-token-box" style="margin-top:16px">
                            <div>
                                <p>Status pendaftaran atas nama <b>{{ $statusApplicant->nama_lengkap }}</b></p>
                                <strong>{{ $statusApplicant->status_label }}</strong>
                                <p style="margin:6px 0 0">
                                    @if($statusApplicant->jurusan)Jurusan: {{ $statusApplicant->jurusan->nama_jurusan }}@endif
                                    @if($statusApplicant->registrationSchedule) · {{ $statusApplicant->registrationSchedule->name }}@endif
                                </p>
                                @if(in_array($statusApplicant->status, ['verified', 'rejected']) && $statusApplicant->catatan_admin)
                                    <p style="margin:6px 0 0">{{ $statusApplicant->status === 'rejected' ? 'Alasan penolakan' : 'Catatan panitia' }}: {{ $statusApplicant->catatan_admin }}</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="ppdb-alert" style="margin:16px 0 0">Token tidak ditemukan. Periksa kembali token register Anda.</div>
                    @endif
                @endif

                            </div>
        </div>
    </section>

<!-- ========== TAHAPAN PENDAFTARAN ========== -->
    <section class="ppdb-section ppdb-bg-white" id="tahapan">
        <div class="ppdb-wrap">
            <div class="ppdb-sec-head">
                <h2>Tahapan pendaftaran</h2>
                <p>Lima langkah dari mengisi formulir sampai mengetahui hasil pendaftaran.</p>
            </div>
            <ol class="ppdb-flow-list">
                <li><span class="n">1</span><h3>Isi formulir</h3><p>Lengkapi tujuh tahap data calon peserta didik, dari data pribadi hingga asal sekolah.</p></li>
                <li><span class="n">2</span><h3>Unggah dokumen</h3><p>Lampirkan pas foto, Kartu Keluarga, dan akta kelahiran. Maksimal 2 MB per berkas.</p></li>
                <li><span class="n">3</span><h3>Simpan token register</h3><p>Setelah formulir terkirim, Anda mendapat token register. Simpan token ini untuk mengecek status.</p></li>
                <li><span class="n">4</span><h3>Verifikasi petugas</h3><p>Petugas SPMB memeriksa kelengkapan data dan dokumen yang Anda kirim.</p></li>
                <li><span class="n">5</span><h3>Pantau status</h3><p>Masukkan token di bagian <a href="#cek-status">Cek status pendaftaran</a> untuk melihat perkembangannya.</p></li>
            </ol>
        </div>
    </section>

    <!-- ========== PERSIAPAN PENDAFTARAN ========== -->
    <section class="ppdb-section ppdb-bg-tint" id="persiapan">
        <div class="ppdb-wrap">
            <div class="ppdb-sec-head">
                <h2>Persiapan pendaftaran</h2>
                <p>Siapkan dokumen dan data berikut sebelum membuka formulir agar pengisian berjalan lancar dan tidak perlu berhenti di tengah jalan.</p>
            </div>

            <div class="ppdb-prep">
                <div class="ppdb-prep-card">
                    <div class="d-flex mb-2">
                        <div class="">
                            <i data-lucide="file-text" class="w-10 h-10 ppdb-text-color"></i>
                        </div>
                        <div class="">
                            <h3>Dokumen yang diunggah</h3>
                            <p>Diunggah pada tahap terakhir formulir.</p>
                        </div>
                    </div>
                    <ul class="ppdb-prep-list">
                        @forelse($documents as $doc)
                            <li>
                                <div class="t"><strong>{{ $doc->name }}</strong><span class="d">{{ $doc->description ? $doc->description . ' ' : '' }}Format {{ strtoupper(implode('/', $doc->allowed_extensions ?? [])) }}, maksimal {{ $fmtSize($doc->max_size_kb) }}.</span></div>
                                <span class="ppdb-tag {{ $doc->is_required ? 'req' : '' }}">{{ $doc->is_required ? 'Wajib' : 'Opsional' }}</span>
                            </li>
                        @empty
                            <li><div class="t"><span class="d">Belum ada dokumen persyaratan yang ditetapkan.</span></div></li>
                        @endforelse
                    </ul>
                </div>

                <div class="ppdb-prep-card">
                    <div class="d-flex mb-2">
                        <div class="">
                            <i data-lucide="users" class="w-10 h-10 ppdb-text-color"></i>
                        </div>
                        <div class="">
                            <h3>Data yang perlu disiapkan</h3>
                            <p>Cocokkan dengan dokumen resmi sebelum mengisi.</p>
                        </div>
                    </div>
                    <ul class="ppdb-prep-list">
                        <li><div class="t"><strong>Identitas calon siswa</strong><span class="d">NIK dan nomor Kartu Keluarga masing-masing 16 digit.</span></div></li>
                        <li><div class="t"><strong>Alamat dan kontak</strong><span class="d">Alamat lengkap dengan RT/RW, kode pos, dan nomor HP/WhatsApp.</span></div></li>
                        <li><div class="t"><strong>Orang tua atau wali</strong><span class="d">Nama, NIK, pendidikan, pekerjaan, dan penghasilan.</span></div></li>
                        <li><div class="t"><strong>Asal sekolah</strong><span class="d">Nama sekolah, serta nomor ijazah, ujian nasional, dan SKHUN.</span></div></li>
                        <li><div class="t"><strong>Prestasi dan bantuan sosial</strong><span class="d">Opsional: nama dan tahun prestasi, serta nomor KIP, KKS, atau PKH.</span></div></li>
                    </ul>
                </div>
            </div>

            <div class="mt-5">
                <p class="ppdb-prep-note">Setiap berkas berukuran maksimal 2 MB dengan format PDF, JPG, JPEG, atau PNG. Pastikan foto atau hasil pindai terbaca jelas.</p>
            </div>
        </div>
    </section>

    <!-- ========== JURUSAN ========== -->
    <section class="ppdb-section ppdb-bg-white" id="jurusan">
        <div class="ppdb-wrap">
            <div class="ppdb-sec-head">
                <h2>Program keahlian / jurusan</h2>
                <p>Kenali pilihan jurusan yang tersedia, lalu pilih yang paling sesuai dengan minat dan bakat Anda.</p>
            </div>

            <div class="ppdb-jur-grid">
                @forelse($jurusans as $jurusan)
                    <article class="ppdb-jur">
                        <span class="ppdb-jur-code">{{ $jurusan->kode_jurusan }}</span>
                        <h3>{{ $jurusan->nama_jurusan }}</h3>
                        <p>{{ $jurusan->deskripsi }}</p>
                        <a href="#formulir" data-pick-jurusan="{{ $jurusan->id }}">Pilih jurusan ini</a>
                    </article>
                @empty
                    <p>Informasi jurusan belum tersedia.</p>
                @endforelse
            </div>
        </div>
    </section>

    <!-- ========== FORM PENDAFTARAN ========== -->
    <section class="ppdb-section ppdb-bg-tint" id="formulir">
        <div class="ppdb-wrap">
            <div class="ppdb-sec-head">
                <h2>Form pendaftaran</h2>
                <p>Isi data calon peserta didik secara bertahap. Kolom bertanda * wajib diisi dan data digunakan untuk proses seleksi SPMB.</p>
            </div>

            @if($newToken)
            <div class="ppdb-shell" style="padding:32px 28px">
                <div class="ppdb-token-box">
                    <div>
                        <p>Pendaftaran berhasil dikirim. Simpan token register Anda untuk mengecek status:</p>
                        <strong>{{ $newToken }}</strong>
                    </div>
                    <button type="button" class="ppdb-btn ppdb-btn-next" data-copy-token="{{ $newToken }}">Salin token</button>
                </div>
                <p class="ppdb-hint" style="margin-top:16px">Petugas SPMB akan memeriksa data dan dokumen Anda. Pantau perkembangannya di <a href="{{ route('ppdb.registration.create', ['token' => $newToken]) }}#cek-status">Cek status pendaftaran</a>.</p>
            </div>
            @elseif($statusApplicant)
            @php
                $a = $statusApplicant;
                $unit = fn ($n, $u) => filled($n) ? $n . ' ' . $u : null;
                $initials = collect(preg_split('/\s+/', trim($a->nama_lengkap)))->take(2)
                    ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

                $svg = [
                    'user'   => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
                    'pin'    => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
                    'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
                    'ruler'  => '<path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.4 2.4 0 0 1 0-3.4l2.6-2.6a2.4 2.4 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/>',
                    'award'  => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
                    'school' => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
                    'file'   => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2Z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/>',
                    'cal'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
                    'book'   => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
                ];

                $tabs = [
                    ['label' => 'Data Pribadi', 'icon' => 'user', 'groups' => ['' => [
                        'Nama lengkap' => $a->nama_lengkap,
                        'NIK' => $a->nik,
                        'Nomor KK' => $a->no_kk,
                        'Jenis kelamin' => $a->jenis_kelamin_label,
                        'Tempat, tanggal lahir' => trim($a->tempat_lahir . ', ' . optional($a->tanggal_lahir)->translatedFormat('d F Y'), ', '),
                        'Nomor akta kelahiran' => $a->no_akta,
                        'Agama' => $a->agama,
                        'Kewarganegaraan' => $a->kewarganegaraan,
                    ]]],
                    ['label' => 'Alamat & Kontak', 'icon' => 'pin', 'groups' => ['' => [
                        'Alamat lengkap' => $a->alamat,
                        'RT / RW' => $a->rt . ' / ' . $a->rw,
                        'Dusun / lingkungan' => $a->dusun,
                        'Kelurahan / desa' => $a->kelurahan,
                        'Kecamatan' => $a->kecamatan,
                        'Kode pos' => $a->kode_pos,
                        'Nomor HP / WhatsApp' => $a->no_hp,
                        'Email' => $a->email,
                    ]]],
                    ['label' => 'Orang Tua/Wali', 'icon' => 'users', 'groups' => [
                        'Ayah' => [
                            'Nama' => $a->ayah_nama, 'NIK' => $a->ayah_nik, 'Pendidikan' => $a->ayah_pendidikan,
                            'Pekerjaan' => $a->ayah_pekerjaan, 'Penghasilan' => $a->ayah_penghasilan,
                        ],
                        'Ibu' => [
                            'Nama' => $a->ibu_nama, 'NIK' => $a->ibu_nik, 'Pendidikan' => $a->ibu_pendidikan,
                            'Pekerjaan' => $a->ibu_pekerjaan, 'Penghasilan' => $a->ibu_penghasilan,
                        ],
                        'Wali' => [
                            'Nama' => $a->wali_nama, 'NIK' => $a->wali_nik, 'Pendidikan' => $a->wali_pendidikan,
                            'Pekerjaan' => $a->wali_pekerjaan, 'Penghasilan' => $a->wali_penghasilan,
                        ],
                    ]],
                    ['label' => 'Fisik & Informasi', 'icon' => 'ruler', 'groups' => ['' => [
                        'Tinggi badan' => $unit($a->tinggi_badan, 'cm'),
                        'Berat badan' => $unit($a->berat_badan, 'kg'),
                        'Lingkar kepala' => $unit($a->lingkar_kepala, 'cm'),
                        'Jumlah saudara' => $a->jumlah_saudara,
                        'Jarak ke sekolah' => $unit($a->jarak_sekolah, 'km'),
                        'Waktu tempuh' => (filled($a->waktu_jam) || filled($a->waktu_menit))
                            ? (int) $a->waktu_jam . ' jam ' . (int) $a->waktu_menit . ' menit' : null,
                    ]]],
                    ['label' => 'Prestasi & Bantuan', 'icon' => 'award', 'groups' => [
                        'Prestasi' => [
                            'Nama prestasi' => $a->prestasi_nama,
                            'Tingkat' => $a->prestasi_tingkat,
                            'Tahun' => $a->prestasi_tahun,
                        ],
                        'Program bantuan' => [
                            'Nomor KKS' => $a->no_kks, 'Nomor PKH' => $a->no_pkh, 'Nomor KIP' => $a->no_kip,
                        ],
                    ]],
                    ['label' => 'Asal Sekolah', 'icon' => 'school', 'groups' => ['' => [
                        'Nama asal sekolah' => $a->asal_sekolah,
                        'Nomor ujian nasional' => $a->no_un,
                        'Nomor ijazah' => $a->no_ijazah,
                        'Nomor SKHUN' => $a->no_skhun,
                    ]]],
                ];

                $statusText = [
                    'pending' => 'Data dan dokumen Anda sudah kami terima dan sedang menunggu pemeriksaan petugas SPMB.',
                    'verified' => 'Pendaftaran Anda sudah diperiksa dan diterima oleh petugas SPMB.',
                    'rejected' => 'Pendaftaran Anda belum dapat diterima. Lihat alasannya pada catatan petugas di bawah.',
                ][$a->status] ?? '';

                $timeline = [
                    'pending' => ['done', 'current', ''],
                    'verified' => ['done', 'done', 'done'],
                    'rejected' => ['done', 'done', 'bad'],
                ][$a->status] ?? ['done', '', ''];
                $timelineLabel = [
                    'Formulir terkirim',
                    'Diperiksa petugas',
                    ['pending' => 'Hasil', 'verified' => 'Diterima', 'rejected' => 'Ditolak'][$a->status] ?? 'Hasil',
                ];
            @endphp
            <div class="ppdb-reg">
                <div class="ppdb-reg-head">
                    <div class="ppdb-reg-avatar" aria-hidden="true">{{ $initials }}</div>
                    <div>
                        <h3 class="ppdb-reg-name">{{ $a->nama_lengkap }}</h3>
                        <p class="ppdb-reg-meta">
                            @if($a->jurusan)
                                <span><svg viewBox="0 0 24 24" aria-hidden="true">{!! $svg['book'] !!}</svg>{{ $a->jurusan->nama_jurusan }}</span>
                            @endif
                            @if($a->registrationSchedule)
                                <span><svg viewBox="0 0 24 24" aria-hidden="true">{!! $svg['cal'] !!}</svg>{{ $a->registrationSchedule->name }}</span>
                            @endif
                            <span><svg viewBox="0 0 24 24" aria-hidden="true">{!! $svg['file'] !!}</svg>Dikirim {{ $a->created_at->translatedFormat('d F Y, H:i') }}</span>
                        </p>
                    </div>
                    <div class="ppdb-reg-ticket">
                        <small>Token register</small>
                        <strong>{{ $a->token }}</strong>
                        <button type="button" data-copy-token="{{ $a->token }}">Salin token</button>
                    </div>
                </div>

                <div class="ppdb-reg-status">
                    <div>
                        <span class="ppdb-pill is-{{ $a->status }}">{{ $a->status_label }}</span>
                        <p>{{ $statusText }}</p>
                    </div>
                    <ol class="ppdb-tl" aria-label="Tahapan pendaftaran">
                        @foreach($timelineLabel as $i => $label)
                            <li class="{{ $timeline[$i] }}">{{ $label }}</li>
                        @endforeach
                    </ol>
                    @if(in_array($a->status, ['verified', 'rejected']) && $a->catatan_admin)
                        <p class="ppdb-note {{ $a->status === 'rejected' ? 'is-rejected' : '' }}">
                            <b>{{ $a->status === 'rejected' ? 'Alasan penolakan' : 'Catatan petugas' }}</b>{{ $a->catatan_admin }}
                        </p>
                    @endif
                </div>

                <div class="ppdb-reg-body">
                    <div class="ppdb-tabs" role="tablist" aria-label="Data pendaftaran" aria-orientation="vertical">
                        @foreach($tabs as $i => $tab)
                            <button type="button" class="ppdb-tab-btn {{ $i === 0 ? 'active' : '' }}" role="tab" id="tabbtn-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="tab-{{ $i }}" data-tab-target="tab-{{ $i }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true">{!! $svg[$tab['icon']] !!}</svg>{{ $tab['label'] }}
                            </button>
                        @endforeach
                        <button type="button" class="ppdb-tab-btn" role="tab" id="tabbtn-docs" aria-selected="false" aria-controls="tab-docs" data-tab-target="tab-docs">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $svg['file'] !!}</svg>Dokumen
                        </button>
                    </div>

                    <div>
                        @foreach($tabs as $i => $tab)
                            <div class="ppdb-tab-panel {{ $i === 0 ? 'active' : '' }}" id="tab-{{ $i }}" role="tabpanel" aria-labelledby="tabbtn-{{ $i }}">
                                <h3>{{ $tab['label'] }}</h3>
                                @foreach($tab['groups'] as $groupTitle => $fields)
                                    <section class="ppdb-grp">
                                        @if($groupTitle !== '')
                                            <h4 class="ppdb-grp-title">{{ $groupTitle }}</h4>
                                        @endif
                                        @if(collect($fields)->filter(fn ($x) => filled($x) || $x === 0)->isEmpty())
                                            <p class="ppdb-nil" style="margin:10px 0 0">Tidak ada data yang diisi.</p>
                                        @else
                                            <dl class="ppdb-rows">
                                                @foreach($fields as $name => $value)
                                                    <div class="ppdb-row">
                                                        <dt>{{ $name }}</dt>
                                                        <dd>@if(filled($value) || $value === 0){{ $value }}@else<span class="ppdb-nil">Tidak diisi</span>@endif</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        @endif
                                    </section>
                                @endforeach
                            </div>
                        @endforeach

                        <div class="ppdb-tab-panel" id="tab-docs" role="tabpanel" aria-labelledby="tabbtn-docs">
                            <h3>Dokumen</h3>
                            @forelse($a->documents as $doc)
                                <div class="ppdb-file">
                                    <div class="ppdb-file-ext">{{ pathinfo($doc->original_name, PATHINFO_EXTENSION) ?: 'file' }}</div>
                                    <div class="ppdb-file-info">
                                        <strong>{{ $doc->name }}</strong>
                                        <span title="{{ $doc->original_name }}">{{ $doc->original_name }}</span>
                                    </div>
                                    <div class="ppdb-file-size">{{ $fmtSize(max(1, (int) ceil($doc->size / 1024))) }}</div>
                                </div>
                            @empty
                                <p class="ppdb-nil" style="margin:0">Tidak ada dokumen yang diunggah.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="ppdb-reg-foot">
                    Ingin mendaftarkan calon peserta didik lain? <a href="{{ route('ppdb.registration.create') }}#formulir">Buka formulir baru</a>
                </div>
            </div>
            @elseif(!$registrationOpen)
            <div class="ppdb-shell" style="padding:40px 28px;text-align:center">
                @if($upcomingSchedule)
                    <h3>Pendaftaran belum dibuka</h3>
                    <p>{{ $upcomingSchedule->name }} akan dibuka pada {{ $upcomingSchedule->start_date->translatedFormat('d F Y') }}.</p>
                    <div id="ppdbCountdown" data-target="{{ $upcomingSchedule->start_date->copy()->startOfDay()->toIso8601String() }}" style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin:24px 0 8px">
                        @foreach(['d' => 'Hari', 'h' => 'Jam', 'm' => 'Menit', 's' => 'Detik'] as $unit => $label)
                            <div style="min-width:78px;padding:12px 16px;border-radius:14px;background:var(--p-soft);border:1px solid var(--p-mid)">
                                <div data-cd="{{ $unit }}" style="font-size:28px;font-weight:800;color:var(--p);line-height:1.1">0</div>
                                <small>{{ $label }}</small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <h3>Pendaftaran belum dibuka</h3>
                    <p>Saat ini tidak ada gelombang pendaftaran yang berjalan. Pantau informasi terbaru dari panitia SPMB.</p>
                @endif
            </div>
            @else
            <div class="ppdb-shell">
                <div class="ppdb-stepper" id="ppdbStepper">
                    <div class="ppdb-step active" data-step-indicator="0"><div class="step-number">1</div><span>Data Pribadi</span></div>
                    <div class="ppdb-step" data-step-indicator="1"><div class="step-number">2</div><span>Alamat &amp; Kontak</span></div>
                    <div class="ppdb-step" data-step-indicator="2"><div class="step-number">3</div><span>Orang Tua/Wali</span></div>
                    <div class="ppdb-step" data-step-indicator="3"><div class="step-number">4</div><span>Fisik &amp; Informasi</span></div>
                    <div class="ppdb-step" data-step-indicator="4"><div class="step-number">5</div><span>Prestasi &amp; Bantuan</span></div>
                    <div class="ppdb-step" data-step-indicator="5"><div class="step-number">6</div><span>Asal Sekolah</span></div>
                    <div class="ppdb-step" data-step-indicator="6"><div class="step-number">7</div><span>Dokumen</span></div>
                </div>
            </div>
            <div class="ppdb-progress mt-2 mb-2"><span id="ppdbProgress"></span></div>
            <div class="ppdb-shell">
                <div class="ppdb-alert" id="ppdbAlert" role="alert" @if(!($errors->any() || session('registration_error'))) style="display:none" @endif>
                    <strong id="ppdbAlertTitle">{{ session('registration_error') ?: 'Pendaftaran belum dapat dikirim. Periksa isian berikut:' }}</strong>
                    <ul id="ppdbAlertList">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>

                <form id="ppdbRegistrationForm" action="{{ $formAction }}" method="POST" enctype="multipart/form-data">
                    @csrf
                                    <div class="ppdb-form-body">
                        <!-- STEP 1: DATA PRIBADI -->
                        <section class="ppdb-panel active" data-step="0">
                            <div class="ppdb-section-title"><div><h3>Data Pribadi</h3><p>Masukkan identitas calon peserta didik sesuai dokumen resmi.</p></div></div>
                            <div class="ppdb-grid">
                                <div class="ppdb-field full"><label>Nama Lengkap <span class="required">*</span></label><input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required maxlength="255" placeholder="Nama lengkap sesuai akta kelahiran"></div>
                                <div class="ppdb-field"><label>NIK <span class="required">*</span></label><input type="text" name="nik" value="{{ old('nik') }}" required minlength="16" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" placeholder="16 digit NIK"></div>
                                <div class="ppdb-field"><label>Nomor Kartu Keluarga <span class="required">*</span></label><input type="text" name="no_kk" value="{{ old('no_kk') }}" required minlength="16" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" placeholder="16 digit nomor KK"></div>
                                <div class="ppdb-field"><label>Jenis Kelamin <span class="required">*</span></label><select name="jenis_kelamin" required><option value="">Pilih jenis kelamin</option><option value="L" {{ (string) old('jenis_kelamin', null) === 'L' ? 'selected' : '' }}>Laki-laki</option><option value="P" {{ (string) old('jenis_kelamin', null) === 'P' ? 'selected' : '' }}>Perempuan</option></select></div>
                                <div class="ppdb-field"><label>Tempat Lahir <span class="required">*</span></label><input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required placeholder="Kota/kabupaten kelahiran"></div>
                                <div class="ppdb-field"><label>Tanggal Lahir <span class="required">*</span></label><input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required></div>
                                <div class="ppdb-field"><label>Nomor Akta Kelahiran</label><input type="text" name="no_akta" value="{{ old('no_akta') }}" placeholder="Nomor akta kelahiran"></div>
                                <div class="ppdb-field"><label>Agama <span class="required">*</span></label><select name="agama" required><option value="">Pilih agama</option><option value="Islam" {{ (string) old('agama', null) === 'Islam' ? 'selected' : '' }}>Islam</option><option value="Kristen" {{ (string) old('agama', null) === 'Kristen' ? 'selected' : '' }}>Kristen</option><option value="Katolik" {{ (string) old('agama', null) === 'Katolik' ? 'selected' : '' }}>Katolik</option><option value="Hindu" {{ (string) old('agama', null) === 'Hindu' ? 'selected' : '' }}>Hindu</option><option value="Buddha" {{ (string) old('agama', null) === 'Buddha' ? 'selected' : '' }}>Buddha</option><option value="Konghucu" {{ (string) old('agama', null) === 'Konghucu' ? 'selected' : '' }}>Konghucu</option><option value="Lainnya" {{ (string) old('agama', null) === 'Lainnya' ? 'selected' : '' }}>Lainnya</option></select></div>
                                <div class="ppdb-field"><label>Kewarganegaraan <span class="required">*</span></label><select name="kewarganegaraan" required><option value="">Pilih kewarganegaraan</option><option value="WNI" {{ (string) old('kewarganegaraan', 'WNI') === 'WNI' ? 'selected' : '' }}>WNI</option><option value="WNA" {{ (string) old('kewarganegaraan', 'WNI') === 'WNA' ? 'selected' : '' }}>WNA</option></select></div>
                                <div class="ppdb-field"><label>Jalur / Jadwal Pendaftaran</label><select name="registration_schedule_id">
                                    <option value="">Pilih jadwal pendaftaran</option>
                                    @foreach($registrationSchedules as $schedule)
                                        <option value="{{ $schedule->id }}" {{ (string) old('registration_schedule_id', $registrationSchedules->count() === 1 ? $schedule->id : null) === (string) $schedule->id ? 'selected' : '' }}>{{ $schedule->name }}</option>
                                    @endforeach
                                </select></div>
                                <div class="ppdb-field"><label>Program Keahlian / Jurusan</label><select name="jurusan_id">
                                    <option value="">Pilih jurusan</option>
                                    @foreach($jurusans as $jurusan)
                                        <option value="{{ $jurusan->id }}" {{ (string) old('jurusan_id') === (string) $jurusan->id ? 'selected' : '' }}>{{ $jurusan->nama_jurusan }}</option>
                                    @endforeach
                                </select></div>
                            </div>
                        </section>

                        <!-- STEP 2: ALAMAT DAN KONTAK -->
                        <section class="ppdb-panel" data-step="1">
                            <div class="ppdb-section-title"><div><h3>Alamat & Kontak</h3><p>Isi alamat domisili dan informasi yang dapat dihubungi.</p></div></div>
                            <div class="ppdb-grid">
                                <div class="ppdb-field full"><label>Alamat Lengkap <span class="required">*</span></label><textarea name="alamat" required placeholder="Nama jalan, nomor rumah, RT/RW, dan keterangan alamat">{{ old('alamat') }}</textarea></div>
                                <div class="ppdb-field"><label>RT <span class="required">*</span></label><input type="text" name="rt" value="{{ old('rt') }}" required maxlength="5"></div>
                                <div class="ppdb-field"><label>RW <span class="required">*</span></label><input type="text" name="rw" value="{{ old('rw') }}" required maxlength="5"></div>
                                <div class="ppdb-field"><label>Dusun / Lingkungan</label><input type="text" name="dusun" value="{{ old('dusun') }}"></div>
                                <div class="ppdb-field"><label>Kelurahan / Desa <span class="required">*</span></label><input type="text" name="kelurahan" value="{{ old('kelurahan') }}" required></div>
                                <div class="ppdb-field"><label>Kecamatan <span class="required">*</span></label><input type="text" name="kecamatan" value="{{ old('kecamatan') }}" required></div>
                                <div class="ppdb-field"><label>Kode Pos <span class="required">*</span></label><input type="text" name="kode_pos" value="{{ old('kode_pos') }}" required maxlength="10" inputmode="numeric"></div>
                                <div class="ppdb-field"><label>Nomor HP / WhatsApp <span class="required">*</span></label><input type="tel" name="no_hp" value="{{ old('no_hp') }}" required placeholder="08xxxxxxxxxx"></div>
                                <div class="ppdb-field"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com"></div>
                            </div>
                        </section>

                        <!-- STEP 3: ORANG TUA / WALI -->
                        <section class="ppdb-panel" data-step="2">
                            <div class="ppdb-section-title"><div><h3>Data Orang Tua / Wali</h3><p>Lengkapi informasi ayah, ibu, dan wali jika ada.</p></div></div>
                            <div class="ppdb-grid">
                                <div class="ppdb-subtitle">Data Ayah</div>
                                <div class="ppdb-field"><label>Nama Ayah</label><input name="ayah_nama" value="{{ old('ayah_nama') }}"></div>
                                <div class="ppdb-field"><label>NIK Ayah</label><input name="ayah_nik" value="{{ old('ayah_nik') }}" maxlength="16" inputmode="numeric"></div>
                                <div class="ppdb-field"><label>Pendidikan Ayah</label><input name="ayah_pendidikan" value="{{ old('ayah_pendidikan') }}" placeholder="Pendidikan terakhir"></div>
                                <div class="ppdb-field"><label>Pekerjaan Ayah</label><input name="ayah_pekerjaan" value="{{ old('ayah_pekerjaan') }}"></div>
                                <div class="ppdb-field"><label>Penghasilan Ayah</label><input name="ayah_penghasilan" value="{{ old('ayah_penghasilan') }}" placeholder="Contoh: 3000000"></div>
                                <div class="ppdb-subtitle">Data Ibu</div>
                                <div class="ppdb-field"><label>Nama Ibu</label><input name="ibu_nama" value="{{ old('ibu_nama') }}"></div>
                                <div class="ppdb-field"><label>NIK Ibu</label><input name="ibu_nik" value="{{ old('ibu_nik') }}" maxlength="16" inputmode="numeric"></div>
                                <div class="ppdb-field"><label>Pendidikan Ibu</label><input name="ibu_pendidikan" value="{{ old('ibu_pendidikan') }}" placeholder="Pendidikan terakhir"></div>
                                <div class="ppdb-field"><label>Pekerjaan Ibu</label><input name="ibu_pekerjaan" value="{{ old('ibu_pekerjaan') }}"></div>
                                <div class="ppdb-field"><label>Penghasilan Ibu</label><input name="ibu_penghasilan" value="{{ old('ibu_penghasilan') }}" placeholder="Contoh: 2000000"></div>
                                <div class="ppdb-subtitle">Data Wali (opsional)</div>
                                <div class="ppdb-field"><label>Nama Wali</label><input name="wali_nama" value="{{ old('wali_nama') }}"></div>
                                <div class="ppdb-field"><label>NIK Wali</label><input name="wali_nik" value="{{ old('wali_nik') }}" maxlength="16" inputmode="numeric"></div>
                                <div class="ppdb-field"><label>Pendidikan Wali</label><input name="wali_pendidikan" value="{{ old('wali_pendidikan') }}"></div>
                                <div class="ppdb-field"><label>Pekerjaan Wali</label><input name="wali_pekerjaan" value="{{ old('wali_pekerjaan') }}"></div>
                                <div class="ppdb-field"><label>Penghasilan Wali</label><input name="wali_penghasilan" value="{{ old('wali_penghasilan') }}"></div>
                            </div>
                        </section>

                        <!-- STEP 4: FISIK DAN INFORMASI -->
                        <section class="ppdb-panel" data-step="3">
                            <div class="ppdb-section-title"><div><h3>Data Fisik & Informasi</h3><p>Informasi tambahan untuk kebutuhan administrasi sekolah.</p></div></div>
                            <div class="ppdb-grid">
                                <div class="ppdb-field"><label>Tinggi Badan (cm)</label><input type="number" name="tinggi_badan" value="{{ old('tinggi_badan') }}" min="1" max="250"></div>
                                <div class="ppdb-field"><label>Berat Badan (kg)</label><input type="number" name="berat_badan" value="{{ old('berat_badan') }}" min="1" max="300"></div>
                                <div class="ppdb-field"><label>Lingkar Kepala (cm)</label><input type="number" name="lingkar_kepala" value="{{ old('lingkar_kepala') }}" min="1" max="100"></div>
                                <div class="ppdb-field"><label>Jumlah Saudara</label><input type="number" name="jumlah_saudara" value="{{ old('jumlah_saudara') }}" min="0"></div>
                                <div class="ppdb-field"><label>Jarak ke Sekolah (km)</label><input type="number" name="jarak_sekolah" value="{{ old('jarak_sekolah') }}" min="0" step="0.1"></div>
                                <div class="ppdb-field"><label>Waktu Tempuh (jam)</label><input type="number" name="waktu_jam" value="{{ old('waktu_jam') }}" min="0"></div>
                                <div class="ppdb-field"><label>Waktu Tempuh (menit)</label><input type="number" name="waktu_menit" value="{{ old('waktu_menit') }}" min="0" max="59"></div>
                            </div>
                        </section>

                        <!-- STEP 5: PRESTASI DAN BANTUAN -->
                        <section class="ppdb-panel" data-step="4">
                            <div class="ppdb-section-title"><div><h3>Prestasi & Bantuan</h3><p>Bagian ini dapat dikosongkan jika tidak memiliki prestasi atau bantuan sosial.</p></div></div>
                            <div class="ppdb-grid">
                                <div class="ppdb-subtitle">Prestasi</div>
                                <div class="ppdb-field"><label>Nama Prestasi</label><input name="prestasi_nama" value="{{ old('prestasi_nama') }}" placeholder="Nama penghargaan/lomba"></div>
                                <div class="ppdb-field"><label>Tingkat Prestasi</label><input name="prestasi_tingkat" value="{{ old('prestasi_tingkat') }}" placeholder="Sekolah / Kecamatan / Kabupaten / dst."></div>
                                <div class="ppdb-field"><label>Tahun Prestasi</label><input type="number" name="prestasi_tahun" value="{{ old('prestasi_tahun') }}" min="2000" max="2100"></div>
                                <div class="ppdb-subtitle">Informasi Bantuan Sosial</div>
                                <div class="ppdb-field"><label>Nomor KKS</label><input name="no_kks" value="{{ old('no_kks') }}"></div>
                                <div class="ppdb-field"><label>Nomor PKH</label><input name="no_pkh" value="{{ old('no_pkh') }}"></div>
                                <div class="ppdb-field"><label>Nomor KIP</label><input name="no_kip" value="{{ old('no_kip') }}"></div>
                            </div>
                        </section>

                        <!-- STEP 6: ASAL SEKOLAH -->
                        <section class="ppdb-panel" data-step="5">
                            <div class="ppdb-section-title"><div><h3>Asal Sekolah</h3><p>Masukkan informasi sekolah asal calon peserta didik.</p></div></div>
                            <div class="ppdb-grid">
                                <div class="ppdb-field full"><label>Nama Asal Sekolah <span class="required">*</span></label><input name="asal_sekolah" value="{{ old('asal_sekolah') }}" required placeholder="Nama sekolah sebelumnya"></div>
                                <div class="ppdb-field"><label>Nomor Ujian Nasional</label><input name="no_un" value="{{ old('no_un') }}"></div>
                                <div class="ppdb-field"><label>Nomor Ijazah</label><input name="no_ijazah" value="{{ old('no_ijazah') }}"></div>
                                <div class="ppdb-field"><label>Nomor SKHUN</label><input name="no_skhun" value="{{ old('no_skhun') }}"></div>
                            </div>
                            <div class="ppdb-hint" style="margin:22px 0 0">Pastikan nama sekolah asal dan nomor dokumen akademik ditulis sesuai dokumen yang dimiliki. Jika dokumen belum diterbitkan, bagian nomor dapat dikosongkan.</div>
                        </section>

                        <!-- STEP 7: DOKUMEN -->
                        <section class="ppdb-panel" data-step="6">
                            <div class="ppdb-section-title"><div><h3>Dokumen Persyaratan</h3><p>Unggah dokumen pendukung pendaftaran. Pastikan gambar atau hasil pindai terbaca jelas.</p></div></div>
                            <div class="ppdb-hint">Format yang disarankan: PDF, JPG, JPEG, atau PNG dengan ukuran maksimal 2 MB per dokumen. Pastikan foto atau hasil pindai terbaca jelas.</div>
                            <div class="ppdb-upload-list">
                                @foreach($documents as $doc)
                                    <div class="ppdb-upload">
                                        <label>{{ $doc->name }} @if($doc->is_required)<span class="required">*</span>@else<span class="opt">(opsional)</span>@endif</label>
                                        <p>{{ $doc->description ? $doc->description . ' ' : '' }}Format {{ strtoupper(implode('/', $doc->allowed_extensions ?? [])) }}. Maksimal {{ $fmtSize($doc->max_size_kb) }}.</p>
                                        <input type="file" name="documents[{{ $doc->id }}]" accept="{{ '.' . implode(',.', $doc->allowed_extensions ?? []) }}" data-max-kb="{{ $doc->max_size_kb }}" {{ $doc->is_required ? 'required' : '' }} data-document-input>
                                        <div class="file-name" data-file-name></div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="ppdb-review">
                                <h4>Periksa kembali sebelum mengirim</h4>
                                <p>Pastikan data identitas, alamat, orang tua/wali, dan dokumen sudah benar. Setelah formulir dikirim, status pendaftaran awal akan diproses oleh petugas SPMB.</p>
                            </div>
                            <label class="ppdb-check"><input type="checkbox" name="pernyataan" value="1" {{ old('pernyataan') ? 'checked' : '' }} required><span>Saya menyatakan bahwa seluruh data yang diisi adalah benar dan dokumen yang diunggah merupakan dokumen yang sesuai.</span></label>
                        </section>
                    </div>

                    <div class="ppdb-actions">
                        <button type="button" class="ppdb-btn ppdb-btn-prev" id="ppdbPrev" disabled>← Sebelumnya</button>
                        <span class="ppdb-step-count" id="ppdbStepCount">Tahap 1 dari 7</span>
                        <button type="button" class="ppdb-btn ppdb-btn-next" id="ppdbNext">Selanjutnya →</button>
                        <button type="submit" class="ppdb-btn ppdb-btn-submit" id="ppdbSubmit" style="display:none">Kirim Pendaftaran</button>
                    </div>
                </form>
            </div>
            @endif
            <p class="ppdb-foot">Informasi pendaftaran akan digunakan untuk keperluan administrasi SPMB sekolah.</p>
        </div>
    </section>
</div>
@endsection

@section('js')
<script>
(function () {
    // Kirim lewat jQuery AJAX agar berkas yang dipilih tidak hilang saat ada error validasi
    const $alert = $('#ppdbAlert');
    const defaultSubmitText = submit.textContent;

    const form = document.getElementById('ppdbRegistrationForm');
    if (!form) return;
    const panels = Array.from(form.querySelectorAll('.ppdb-panel'));
    const indicators = Array.from(document.querySelectorAll('[data-step-indicator]'));
    const prev = document.getElementById('ppdbPrev');
    const next = document.getElementById('ppdbNext');
    const submit = document.getElementById('ppdbSubmit');
    const progress = document.getElementById('ppdbProgress');
    const count = document.getElementById('ppdbStepCount');
    const stepper = document.getElementById('ppdbStepper');
    let current = 0;

    function showStep(index) {
        current = Math.max(0, Math.min(index, panels.length - 1));
        panels.forEach((panel, i) => panel.classList.toggle('active', i === current));
        indicators.forEach((item, i) => {
            item.classList.toggle('active', i === current);
            item.classList.toggle('done', i < current);
        });
        prev.disabled = current === 0;
        next.style.display = current === panels.length - 1 ? 'none' : 'inline-block';
        submit.style.display = current === panels.length - 1 ? 'inline-block' : 'none';
        count.textContent = `Tahap ${current + 1} dari ${panels.length}`;
        progress.style.width = `${((current + 1) / panels.length) * 100}%`;
        // geser stepper agar tahap aktif selalu terlihat (layar kecil)
        const activeEl = indicators[current];
        if (stepper && activeEl) {
            stepper.scrollTo({ left: Math.max(0, activeEl.offsetLeft - (stepper.clientWidth - activeEl.offsetWidth) / 2), behavior: 'smooth' });
        }
    }

    function maxBytes(input) {
        return parseInt(input.dataset.maxKb || '2048', 10) * 1024;
    }
    function maxLabel(input) {
        const kb = parseInt(input.dataset.maxKb || '2048', 10);
        return kb >= 1024 ? (Math.round(kb / 102.4) / 10) + ' MB' : kb + ' KB';
    }

    function validateCurrentStep() {
        const fields = Array.from(panels[current].querySelectorAll('input,select,textarea'));
        for (const field of fields) {
            if (field.disabled || field.type === 'hidden') continue;
            if (!field.checkValidity()) {
                field.reportValidity();
                field.focus({ preventScroll: true });
                field.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            if (field.type === 'file' && field.files.length && field.files[0].size > maxBytes(field)) {
                alert('Ukuran dokumen melebihi batas maksimal (' + maxLabel(field) + ').');
                field.value = '';
                return false;
            }
        }
        return true;
    }

    next.addEventListener('click', function () {
        if (validateCurrentStep()) {
            showStep(current + 1);
            document.querySelector('.ppdb-shell').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        $alert.hide();
    });
    prev.addEventListener('click', function () {
        showStep(current - 1);
        document.querySelector('.ppdb-shell').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    form.querySelectorAll('[data-document-input]').forEach(input => {
        input.addEventListener('change', function () {
            const output = this.parentElement.querySelector('[data-file-name]');
            output.textContent = this.files.length ? this.files[0].name : '';
            if (this.files.length && this.files[0].size > maxBytes(this)) {
                alert('Ukuran dokumen maksimal ' + maxLabel(this) + '.');
                this.value = '';
                output.textContent = '';
            }
        });
    });
    

    function showErrors(title, messages, firstField) {
        $('#ppdbAlertTitle').text(title);
        const $list = $('#ppdbAlertList').empty();
        messages.forEach(m => $list.append($('<li>').text(m)));
        $alert.show();

        // pindah ke tahap yang berisi kolom bermasalah
        if (firstField) {
            const name = firstField.replace(/\.(\w+)/g, '[$1]');
            const el = form.querySelector('[name="' + name + '"]');
            const idx = el ? panels.findIndex(p => p.contains(el)) : -1;
            if (idx >= 0) showStep(idx);
        }
        $alert[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    $(form).on('submit', function (event) {
        event.preventDefault();
        if (!validateCurrentStep()) return;
        if (submit.disabled) return; // cegah kirim ganda

        submit.disabled = true;
        submit.textContent = 'Mengirim...';
        $alert.hide();

        $.ajax({
            url: form.action,
            type: 'POST',
            data: new FormData(form),
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).done(function (res) {
            window.location.href = res.redirect;
        }).fail(function (xhr) {
            submit.disabled = false;
            submit.textContent = defaultSubmitText;

            const res = xhr.responseJSON || {};
            if (xhr.status === 422 && res.errors && Object.keys(res.errors).length) {
                const keys = Object.keys(res.errors);
                const messages = [].concat(...keys.map(k => res.errors[k]));
                showErrors('Pendaftaran belum dapat dikirim. Periksa isian berikut:', messages, keys[0]);
            } else if (xhr.status === 419) {
                showErrors('Sesi halaman telah berakhir. Silakan muat ulang halaman, lalu isi kembali formulir.', []);
            } else {
                showErrors(res.message || 'Terjadi kesalahan saat mengirim formulir. Silakan coba lagi.', []);
            }
        });
    });

    showStep(0);
})();
(function () {
    document.querySelectorAll('[data-copy-token]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const label = btn.textContent;
            try {
                await navigator.clipboard.writeText(btn.dataset.copyToken);
                btn.textContent = 'Token tersalin';
            } catch (e) {
                btn.textContent = 'Salin manual';
            }
            setTimeout(function () { btn.textContent = label; }, 1800);
        });
    });
    // Tombol "Pilih jurusan ini" mengisi pilihan jurusan pada formulir.
    document.querySelectorAll('[data-pick-jurusan]').forEach(function (link) {
        link.addEventListener('click', function () {
            const select = document.querySelector('select[name="jurusan_id"]');
            if (select) {
                select.value = link.dataset.pickJurusan;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
    // Setelah kirim: arahkan ke token baru, atau ke formulir jika ada error validasi.
    const target = document.querySelector('.ppdb-token-box') || document.querySelector('.ppdb-alert');
    if (target) target.scrollIntoView({ block: 'center' });
})();

(function () {
    const box = document.getElementById('ppdbCountdown');
    if (!box) return;
    const target = new Date(box.dataset.target).getTime();
    const el = k => box.querySelector('[data-cd="' + k + '"]');
    function tick() {
        let diff = Math.floor((target - Date.now()) / 1000);
        if (diff <= 0) { location.reload(); return; }
        el('d').textContent = Math.floor(diff / 86400);
        el('h').textContent = String(Math.floor(diff % 86400 / 3600)).padStart(2, '0');
        el('m').textContent = String(Math.floor(diff % 3600 / 60)).padStart(2, '0');
        el('s').textContent = String(diff % 60).padStart(2, '0');
    }
    tick();
    setInterval(tick, 1000);
})();
(function () {
    const buttons = Array.from(document.querySelectorAll('[data-tab-target]'));
    if (!buttons.length) return;

    function activate(btn) {
        buttons.forEach(function (b) {
            const on = b === btn;
            b.classList.toggle('active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
            b.tabIndex = on ? 0 : -1;
        });
        document.querySelectorAll('.ppdb-tab-panel').forEach(function (panel) {
            panel.classList.toggle('active', panel.id === btn.dataset.tabTarget);
        });
        btn.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
    }

    buttons.forEach(function (btn, i) {
        btn.addEventListener('click', function () { activate(btn); });
        // navigasi keyboard: panah atas/bawah/kiri/kanan
        btn.addEventListener('keydown', function (e) {
            const keys = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 };
            if (!(e.key in keys)) return;
            e.preventDefault();
            const next = buttons[(i + keys[e.key] + buttons.length) % buttons.length];
            next.focus();
            activate(next);
        });
    });
})();
</script>
@endsection