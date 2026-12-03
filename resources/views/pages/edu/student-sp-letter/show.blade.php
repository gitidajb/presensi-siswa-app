<!-- BEGIN: Detail Surat Peringatan (read-only) -->
<style>
    /* =====================================================================
       Detail Surat Peringatan  -  semua selector di-scope ke #show-confirmation-modal
       ===================================================================== */
    #show-confirmation-modal { z-index: 999 !important; }
    #show-confirmation-modal .spd-dialog { width: 100%; max-width: 1080px; margin-left: auto; margin-right: auto; }
    @media (min-width: 1536px) { #show-confirmation-modal .spd-dialog { max-width: 1180px; } }

    #show-confirmation-modal .spd {
        --spd-bg: #ffffff;
        --spd-page: #f4f6fb;
        --spd-soft: #f1f4fa;
        --spd-border: #e4e8f1;
        --spd-text: #0f172a;
        --spd-label: #64748b;
        --spd-muted: #94a3b8;
        --spd-primary: #4f46e5;
        --spd-ok: #059669;
        --spd-danger: #dc2626;
        --spd-warn: #d97706;
        --spd-hero-a: #4f46e5;
        --spd-hero-b: #7c3aed;
        --spd-shadow: 0 1px 2px rgba(15,23,42,.04), 0 10px 28px -14px rgba(15,23,42,.18);
        color: var(--spd-text);
        font-family: inherit;
    }
    .dark #show-confirmation-modal .spd {
        --spd-bg: #1e2640;
        --spd-page: #161d33;
        --spd-soft: rgba(255,255,255,.05);
        --spd-border: rgba(255,255,255,.10);
        --spd-text: #f1f5f9;
        --spd-label: #94a3b8;
        --spd-muted: #64748b;
        --spd-shadow: none;
    }
    /* warna hero mengikuti level SP */
    #show-confirmation-modal .spd[data-lvl="1"] { --spd-hero-a: #f59e0b; --spd-hero-b: #f97316; }
    #show-confirmation-modal .spd[data-lvl="2"] { --spd-hero-a: #f97316; --spd-hero-b: #ef4444; }
    #show-confirmation-modal .spd[data-lvl="3"] { --spd-hero-a: #dc2626; --spd-hero-b: #7f1d1d; }
    #show-confirmation-modal .spd[data-lvl="4"] { --spd-hero-a: #7f1d1d; --spd-hero-b: #1e1b2e; }
    #show-confirmation-modal .spd[data-status="revoked"] { --spd-hero-a: #64748b; --spd-hero-b: #334155; }

    #show-confirmation-modal .spd-shell { position: relative; overflow: hidden; border-radius: 20px; background: var(--spd-page); }
    .dark #show-confirmation-modal .spd-shell { background: #161d33; }

    /* ---------- scroll area ---------- */
    #show-confirmation-modal #spd-main { display: flex; flex-direction: column; max-height: calc(100vh - 6rem); }
    #show-confirmation-modal #spd-main.hidden { display: none; }
    #show-confirmation-modal .spd-scroll { flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; }
    #show-confirmation-modal .spd-foot { flex: none; }
    #show-confirmation-modal .spd-pad { padding: 18px; }
    @media (min-width: 768px) { #show-confirmation-modal .spd-pad { padding: 24px; } }

    /* ---------- hero ---------- */
    #show-confirmation-modal .spd-hero {
        position: relative; overflow: hidden; color: #fff; padding: 22px 20px 26px;
        background: linear-gradient(135deg, var(--spd-hero-a) 0%, var(--spd-hero-b) 100%);
    }
    #show-confirmation-modal .spd-hero::before, #show-confirmation-modal .spd-hero::after {
        content: ""; position: absolute; border-radius: 9999px; pointer-events: none; background: rgba(255,255,255,.10);
    }
    #show-confirmation-modal .spd-hero::before { width: 260px; height: 260px; right: -70px; top: -110px; }
    #show-confirmation-modal .spd-hero::after  { width: 160px; height: 160px; right: 90px; bottom: -100px; background: rgba(255,255,255,.07); }
    @media (min-width: 768px) { #show-confirmation-modal .spd-hero { padding: 28px 30px 32px; } }

    #show-confirmation-modal .spd-close {
        position: absolute; top: 14px; right: 14px; z-index: 3; width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;
        border: 0; border-radius: 12px; color: #fff; background: rgba(255,255,255,.18); backdrop-filter: blur(6px); cursor: pointer; transition: background .15s, transform .1s;
    }
    #show-confirmation-modal .spd-close:hover { background: rgba(255,255,255,.32); }
    #show-confirmation-modal .spd-close:active { transform: scale(.94); }

    #show-confirmation-modal .spd-eyebrow { position: relative; z-index: 2; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding-right: 52px; font-size: 11.5px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; opacity: .92; }
    #show-confirmation-modal .spd-eyebrow i { font-size: 13px; }
    #show-confirmation-modal .spd-code { padding: 3px 11px; border-radius: 9999px; background: rgba(255,255,255,.22); letter-spacing: .06em; }
    #show-confirmation-modal .spd-number { position: relative; z-index: 2; margin-top: 10px; font-size: 22px; font-weight: 800; line-height: 1.2; letter-spacing: -.01em; word-break: break-word; }
    #show-confirmation-modal .spd-number.spd-pending { font-weight: 600; font-style: italic; opacity: .9; }
    @media (min-width: 768px) { #show-confirmation-modal .spd-number { font-size: 28px; } }
    #show-confirmation-modal .spd-sp-name { position: relative; z-index: 2; margin-top: 4px; font-size: 13.5px; opacity: .92; }

    #show-confirmation-modal .spd-chip-status {
        display: inline-flex; align-items: center; gap: 7px; padding: 5px 13px; border-radius: 9999px; font-size: 12px; font-weight: 700; letter-spacing: .02em;
        color: #fff; background: rgba(255,255,255,.22); border: 1px solid rgba(255,255,255,.35);
    }
    #show-confirmation-modal .spd-chip-status::before { content: ""; width: 8px; height: 8px; border-radius: 9999px; background: var(--dot, #fff); box-shadow: 0 0 0 3px rgba(255,255,255,.25); }
    #show-confirmation-modal .spd-hero-row { position: relative; z-index: 2; margin-top: 12px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

    /* kartu siswa di dalam hero */
    #show-confirmation-modal .spd-stu {
        position: relative; z-index: 2; margin-top: 20px; display: flex; align-items: center; gap: 14px; padding: 12px 14px;
        border-radius: 16px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); backdrop-filter: blur(6px);
    }
    #show-confirmation-modal .spd-avatar {
        width: 62px; height: 62px; flex: none; border-radius: 18px; overflow: hidden; display: flex; align-items: center; justify-content: center;
        font-size: 22px; font-weight: 800; color: #fff; background: rgba(255,255,255,.22); border: 2px solid rgba(255,255,255,.6);
    }
    #show-confirmation-modal .spd-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
    #show-confirmation-modal .spd-stu-body { min-width: 0; flex: 1; }
    #show-confirmation-modal .spd-stu-name { font-size: 18px; font-weight: 700; line-height: 1.25; word-break: break-word; }
    #show-confirmation-modal .spd-stu-meta { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 6px; }
    #show-confirmation-modal .spd-meta-chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; background: rgba(255,255,255,.2); }

    /* ---------- statistik ---------- */
    #show-confirmation-modal .spd-stats { display: grid; gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 900px) { #show-confirmation-modal .spd-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; } }
    #show-confirmation-modal .spd-stat { display: flex; gap: 12px; align-items: center; min-width: 0; padding: 14px; border-radius: 16px; background: var(--spd-bg); border: 1px solid var(--spd-border); box-shadow: var(--spd-shadow); }
    #show-confirmation-modal .spd-stat-ico { width: 42px; height: 42px; flex: none; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
    #show-confirmation-modal .spd-stat-label { font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--spd-label); }
    #show-confirmation-modal .spd-stat-val { margin-top: 2px; font-size: 16px; font-weight: 700; line-height: 1.25; overflow-wrap: break-word; }
    #show-confirmation-modal .spd-stat-val small { font-size: 12px; font-weight: 500; color: var(--spd-label); }
    #show-confirmation-modal .spd-stat-sub { margin-top: 2px; font-size: 11.5px; color: var(--spd-label); }

    /* ---------- stepper status ---------- */
    #show-confirmation-modal .spd-card { padding: 18px; border-radius: 18px; background: var(--spd-bg); border: 1px solid var(--spd-border); box-shadow: var(--spd-shadow); }
    #show-confirmation-modal .spd-card + .spd-card { margin-top: 16px; }
    @media (min-width: 768px) { #show-confirmation-modal .spd-card { padding: 20px 22px; } }
    #show-confirmation-modal .spd-card-title { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; font-size: 14.5px; font-weight: 700; }
    #show-confirmation-modal .spd-card-title i { width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; font-size: 13px; color: var(--spd-primary); background: rgba(79,70,229,.12); }
    #show-confirmation-modal .spd-card-title .spd-count { margin-left: auto; white-space: nowrap; font-size: 11.5px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; color: var(--spd-label); background: var(--spd-soft); border: 1px solid var(--spd-border); }

    #show-confirmation-modal .spd-steps { display: flex; align-items: flex-start; }
    #show-confirmation-modal .spd-step { position: relative; flex: 1 1 0; min-width: 0; text-align: center; }
    #show-confirmation-modal .spd-step::before { content: ""; position: absolute; top: 17px; left: -50%; width: 100%; height: 3px; border-radius: 3px; background: var(--spd-border); z-index: 0; }
    #show-confirmation-modal .spd-step:first-child::before { display: none; }
    #show-confirmation-modal .spd-step.done::before, #show-confirmation-modal .spd-step.now::before { background: var(--c, var(--spd-ok)); }
    #show-confirmation-modal .spd-dot { position: relative; z-index: 1; margin: 0 auto; width: 36px; height: 36px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-size: 13px; color: var(--spd-muted); background: var(--spd-bg); border: 3px solid var(--spd-border); }
    #show-confirmation-modal .spd-step.done .spd-dot { color: #fff; background: var(--c, var(--spd-ok)); border-color: var(--c, var(--spd-ok)); }
    #show-confirmation-modal .spd-step.now .spd-dot { color: #fff; background: var(--c, var(--spd-primary)); border-color: var(--c, var(--spd-primary)); box-shadow: 0 0 0 5px color-mix(in srgb, var(--c, var(--spd-primary)) 22%, transparent); }
    #show-confirmation-modal .spd-step-label { margin-top: 8px; font-size: 12px; font-weight: 600; color: var(--spd-label); }
    #show-confirmation-modal .spd-step.done .spd-step-label, #show-confirmation-modal .spd-step.now .spd-step-label { color: var(--spd-text); }

    /* ---------- layout 2 kolom ---------- */
    #show-confirmation-modal .spd-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr); align-items: start; }
    @media (min-width: 1024px) { #show-confirmation-modal .spd-grid { grid-template-columns: minmax(0, 1fr) 340px; } }
    #show-confirmation-modal .spd-grid > div > .spd-card:first-child { margin-top: 0; }
    #show-confirmation-modal .spd-stack > * + * { margin-top: 16px; }

    /* ---------- alasan & sanksi ---------- */
    #show-confirmation-modal .spd-reason { font-size: 14px; line-height: 1.7; white-space: pre-line; word-break: break-word; }
    #show-confirmation-modal .spd-sanction { margin-top: 14px; display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 14px; background: rgba(220,38,38,.08); border: 1px solid rgba(220,38,38,.22); }
    #show-confirmation-modal .spd-sanction i { flex: none; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; background: var(--spd-danger); }
    #show-confirmation-modal .spd-sanction-l { font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #b91c1c; }
    .dark #show-confirmation-modal .spd-sanction-l { color: #fca5a5; }
    #show-confirmation-modal .spd-sanction-v { font-size: 13.5px; font-weight: 700; word-break: break-word; }

    /* ---------- progress poin ---------- */
    #show-confirmation-modal .spd-meter { margin-top: 16px; }
    #show-confirmation-modal .spd-meter-top { display: flex; justify-content: space-between; gap: 10px; font-size: 12px; color: var(--spd-label); }
    #show-confirmation-modal .spd-meter-top b { color: var(--spd-text); }
    #show-confirmation-modal .spd-track { margin-top: 8px; height: 10px; border-radius: 9999px; background: var(--spd-soft); border: 1px solid var(--spd-border); overflow: hidden; }
    #show-confirmation-modal .spd-fill { height: 100%; border-radius: 9999px; background: linear-gradient(90deg, var(--spd-hero-a), var(--spd-hero-b)); transition: width .6s cubic-bezier(.2,.8,.2,1); }

    /* ---------- rincian poin ---------- */
    #show-confirmation-modal .spd-groups { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    #show-confirmation-modal .spd-gchip { display: inline-flex; align-items: center; gap: 8px; padding: 5px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; background: var(--spd-soft); border: 1px solid var(--spd-border); }
    #show-confirmation-modal .spd-gchip b { color: var(--spd-danger); }
    #show-confirmation-modal .spd-row { padding: 12px 0; border-top: 1px solid var(--spd-border); }
    #show-confirmation-modal .spd-row:first-child { border-top: 0; padding-top: 0; }
    #show-confirmation-modal .spd-row:last-child { padding-bottom: 0; }
    #show-confirmation-modal .spd-row-top { display: flex; align-items: center; gap: 10px; }
    #show-confirmation-modal .spd-row-name { min-width: 0; flex: 1; font-size: 13.5px; font-weight: 600; word-break: break-word; }
    #show-confirmation-modal .spd-row-name small { display: block; margin-top: 1px; font-size: 11.5px; font-weight: 500; color: var(--spd-label); }
    #show-confirmation-modal .spd-times { flex: none; padding: 2px 9px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; color: var(--spd-primary); background: rgba(79,70,229,.12); }
    #show-confirmation-modal .spd-pts { flex: none; min-width: 64px; text-align: right; font-size: 13.5px; font-weight: 800; color: var(--spd-danger); }
    #show-confirmation-modal .spd-mini { margin-top: 8px; height: 6px; border-radius: 9999px; background: var(--spd-soft); overflow: hidden; }
    #show-confirmation-modal .spd-mini > span { display: block; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #f59e0b, #dc2626); }
    #show-confirmation-modal .spd-total { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; padding: 12px 14px; border-radius: 14px; font-size: 13px; font-weight: 700; background: var(--spd-soft); border: 1px dashed var(--spd-border); }
    #show-confirmation-modal .spd-total b { font-size: 16px; color: var(--spd-danger); }

    /* ---------- daftar pelanggaran ---------- */
    #show-confirmation-modal .spd-vio { display: flex; gap: 12px; padding: 12px 0; border-top: 1px solid var(--spd-border); }
    #show-confirmation-modal .spd-vio:first-child { border-top: 0; padding-top: 0; }
    #show-confirmation-modal .spd-vio:last-child { padding-bottom: 0; }
    #show-confirmation-modal .spd-vio-n { flex: none; width: 28px; height: 28px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; color: var(--spd-danger); background: rgba(220,38,38,.10); }
    #show-confirmation-modal .spd-vio-t { font-size: 13.5px; font-weight: 600; line-height: 1.45; word-break: break-word; }
    #show-confirmation-modal .spd-vio-d { margin-top: 2px; font-size: 12px; color: var(--spd-label); }

    /* ---------- definisi (data siswa) ---------- */
    #show-confirmation-modal .spd-dl > div { display: flex; gap: 12px; padding: 10px 0; border-top: 1px solid var(--spd-border); }
    #show-confirmation-modal .spd-dl > div:first-child { border-top: 0; padding-top: 0; }
    #show-confirmation-modal .spd-dl > div:last-child { padding-bottom: 0; }
    #show-confirmation-modal .spd-dl dt { flex: none; width: 104px; font-size: 12px; color: var(--spd-label); }
    #show-confirmation-modal .spd-dl dd { margin: 0; min-width: 0; flex: 1; font-size: 13px; font-weight: 600; word-break: break-word; }
    #show-confirmation-modal .spd-dash { color: var(--spd-muted); font-weight: 400; }

    /* ---------- penandatangan ---------- */
    #show-confirmation-modal .spd-sign { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-top: 1px solid var(--spd-border); }
    #show-confirmation-modal .spd-sign:first-child { border-top: 0; padding-top: 0; }
    #show-confirmation-modal .spd-sign:last-child { padding-bottom: 0; }
    #show-confirmation-modal .spd-sign-av { flex: none; width: 36px; height: 36px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #6366f1, #8b5cf6); }
    #show-confirmation-modal .spd-sign-r { font-size: 11px; color: var(--spd-label); }
    #show-confirmation-modal .spd-sign-n { font-size: 13px; font-weight: 600; word-break: break-word; }

    /* ---------- dokumen & riwayat ---------- */
    #show-confirmation-modal .spd-doc { display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 14px; text-decoration: none; color: inherit; background: var(--spd-soft); border: 1px solid var(--spd-border); transition: border-color .15s, transform .1s; }
    #show-confirmation-modal .spd-doc:hover { border-color: var(--spd-primary); }
    #show-confirmation-modal .spd-doc:active { transform: scale(.99); }
    #show-confirmation-modal .spd-doc i.spd-doc-ico { flex: none; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; background: #ef4444; }
    #show-confirmation-modal .spd-doc-t { font-size: 13px; font-weight: 700; }
    #show-confirmation-modal .spd-doc-s { font-size: 11.5px; color: var(--spd-label); }
    #show-confirmation-modal .spd-empty { padding: 16px; text-align: center; border-radius: 14px; border: 1px dashed var(--spd-border); font-size: 12.5px; color: var(--spd-muted); }

    #show-confirmation-modal .spd-log { position: relative; padding-left: 4px; }
    #show-confirmation-modal .spd-log-i { position: relative; margin-left: 5px; padding: 0 0 14px 20px; border-left: 2px solid var(--spd-border); }
    #show-confirmation-modal .spd-log-i:last-child { padding-bottom: 0; border-left-color: transparent; }
    #show-confirmation-modal .spd-log-i::before { content: ""; position: absolute; left: -7px; top: 3px; width: 12px; height: 12px; border-radius: 9999px; background: var(--dot, #4f46e5); box-shadow: 0 0 0 3px var(--spd-bg); }
    #show-confirmation-modal .spd-log-t { font-size: 12.5px; font-weight: 600; }
    #show-confirmation-modal .spd-log-s { font-size: 11.5px; color: var(--spd-label); }
    #show-confirmation-modal .spd-src { display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 4px 11px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; color: var(--spd-label); background: var(--spd-soft); border: 1px solid var(--spd-border); }

    /* ---------- footer aksi ---------- */
    #show-confirmation-modal .spd-foot { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 12px; padding: 14px 18px; background: var(--spd-bg); border-top: 1px solid var(--spd-border); }
    @media (min-width: 768px) { #show-confirmation-modal .spd-foot { padding: 14px 24px; } }
    #show-confirmation-modal .spd-foot-meta { flex: 1 1 220px; min-width: 0; font-size: 11.5px; color: var(--spd-label); }
    #show-confirmation-modal .spd-foot-act { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
    #show-confirmation-modal .spd-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 40px; padding: 0 16px; font-size: 13px; font-weight: 600; text-decoration: none;
        border-radius: 12px; border: 1px solid var(--spd-border); cursor: pointer; color: var(--spd-text); background: var(--spd-bg); transition: filter .15s, transform .1s, background .15s;
    }
    #show-confirmation-modal .spd-btn:hover { filter: brightness(.96); }
    #show-confirmation-modal .spd-btn:active { transform: scale(.97); }
    #show-confirmation-modal .spd-btn-primary { color: #fff; border-color: transparent; background: linear-gradient(135deg, #4f46e5, #7c3aed); box-shadow: 0 8px 18px -8px rgba(79,70,229,.7); }
    #show-confirmation-modal .spd-btn-warn { color: #92400e; border-color: transparent; background: #fde68a; }
    #show-confirmation-modal .spd-btn-danger { color: #fff; border-color: transparent; background: #ef4444; }
    @media (max-width: 575px) {
        #show-confirmation-modal .spd-xs-hide { display: none; }
        #show-confirmation-modal .spd-foot { padding: 12px 14px; }
        #show-confirmation-modal .spd-foot-meta { display: none; }
        #show-confirmation-modal .spd-foot-act { width: 100%; margin-left: 0; flex-wrap: wrap; }
        #show-confirmation-modal .spd-foot-act .spd-btn { flex: 1 1 0; min-width: 0; padding: 0 8px; font-size: 12px; gap: 6px; }
        #show-confirmation-modal .spd-foot-act .spd-btn-primary { flex: 1 1 100%; order: -1; font-size: 13px; }
        #show-confirmation-modal #spd-main { max-height: calc(100vh - 3rem); }
        #show-confirmation-modal .spd-stats { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        #show-confirmation-modal .spd-stat { padding: 12px 14px; }
        #show-confirmation-modal .spd-dl dt { width: 88px; }
        #show-confirmation-modal .spd-stu { align-items: flex-start; }
        #show-confirmation-modal .spd-avatar { width: 52px; height: 52px; font-size: 18px; border-radius: 15px; }
        #show-confirmation-modal .spd-stu-name { font-size: 16px; }
        #show-confirmation-modal .spd-row-top { flex-wrap: wrap; }
        #show-confirmation-modal .spd-pts { min-width: 0; margin-left: auto; }
    }

    /* ---------- loading / error ---------- */
    #show-confirmation-modal .spd-skel { padding: 22px; }
    #show-confirmation-modal .spd-sk { border-radius: 14px; background: linear-gradient(90deg, rgba(148,163,184,.15) 25%, rgba(148,163,184,.30) 37%, rgba(148,163,184,.15) 63%); background-size: 400% 100%; animation: spdShimmer 1.3s ease infinite; }
    @keyframes spdShimmer { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
    #show-confirmation-modal .spd-fade { animation: spdFade .3s ease both; }
    @keyframes spdFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) {
        #show-confirmation-modal .spd-sk, #show-confirmation-modal .spd-fade, #show-confirmation-modal .spd-fill { animation: none; transition: none; }
    }
</style>

<div id="show-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl spd-dialog">
        <div class="modal-content" style="background:transparent;border:0;box-shadow:none">
            <div class="spd-shell spd" id="spd-root" data-lvl="" data-status="">

                <!-- loading -->
                <div id="spd-loading" class="spd-skel">
                    <div class="spd-sk" style="height:150px"></div>
                    <div class="spd-stats" style="margin-top:16px">
                        <div class="spd-sk" style="height:74px"></div><div class="spd-sk" style="height:74px"></div>
                        <div class="spd-sk" style="height:74px"></div><div class="spd-sk" style="height:74px"></div>
                    </div>
                    <div class="spd-sk" style="height:180px;margin-top:16px"></div>
                </div>

                <!-- error -->
                <div id="spd-error" class="hidden" style="padding:28px;text-align:center">
                    <div class="spd-empty" style="padding:28px">
                        <i class="fa fa-exclamation-circle" style="font-size:26px;color:#dc2626"></i>
                        <div style="margin-top:10px;font-size:14px;font-weight:600;color:var(--spd-text)">Gagal memuat detail surat peringatan.</div>
                        <div style="margin-top:4px">Periksa koneksi atau coba lagi.</div>
                    </div>
                    <div style="margin-top:16px;display:flex;justify-content:center;gap:8px;flex-wrap:wrap">
                        <button type="button" class="spd-btn" onclick="spdRefresh()"><i class="fa fa-redo"></i>Coba Lagi</button>
                        <button type="button" class="spd-btn" data-tw-dismiss="modal">Tutup</button>
                    </div>
                </div>

                <!-- konten -->
                <div id="spd-main" class="hidden">
                    <div class="spd-scroll" id="spd-scroll">
                        <div id="spd-body"></div>
                    </div>
                    <div class="spd-foot">
                        <div class="spd-foot-meta" id="spd-foot-meta">-</div>
                        <div class="spd-foot-act" id="spd-foot-act"></div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<!-- END: Detail Surat Peringatan -->

<script>
(function () {
    var DETAIL_URL = '{{ route($route) }}';
    var state = { id: null, seq: 0, needsSpem: false };

    /* ---------- helper ---------- */
    var esc = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
    var blank = function (v) { return v === null || v === undefined || v === ''; };
    var dash = '<span class="spd-dash">-</span>';
    var val = function (v) { return blank(v) ? dash : esc(v); };
    var num = function (n) { return Number(n || 0).toLocaleString('id-ID'); };

    var initials = function (name) {
        var p = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!p.length) { return '?'; }
        return (p[0].charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : '')).toUpperCase();
    };

    // 'Y-m-d' atau 'd/m/Y H:i' -> tanggal panjang bahasa Indonesia
    var longDate = function (v) {
        if (blank(v)) { return null; }
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v);
        if (!m) { return v; }
        return new Date(+m[1], +m[2] - 1, +m[3]).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    };

    var STATUS = {
        draft:        { label: 'Draf',        color: '#f59e0b', icon: 'fa-pen' },
        published:    { label: 'Diterbitkan', color: '#10b981', icon: 'fa-paper-plane' },
        acknowledged: { label: 'Diterima',    color: '#6366f1', icon: 'fa-check-double' },
        revoked:      { label: 'Dicabut',  color: '#ef4444', icon: 'fa-ban' }
    };

    var SOURCE = { manual: 'Input manual', job: 'Otomatis (terjadwal)', violation: 'Otomatis (dari pelanggaran)' };

    /* ---------- potongan tampilan ---------- */
    function stat(icon, bg, color, label, valueHtml, sub) {
        return '<div class="spd-stat"><div class="spd-stat-ico" style="background:' + bg + ';color:' + color + '"><i class="fa ' + icon + '"></i></div>' +
            '<div style="min-width:0"><div class="spd-stat-label">' + label + '</div><div class="spd-stat-val">' + valueHtml + '</div>' +
            (sub ? '<div class="spd-stat-sub">' + sub + '</div>' : '') + '</div></div>';
    }

    function card(icon, title, count, inner) {
        return '<div class="spd-card"><div class="spd-card-title"><i class="fa ' + icon + '"></i>' + title +
            (count != null ? '<span class="spd-count">' + count + '</span>' : '') + '</div>' + inner + '</div>';
    }

    function stepper(status) {
        var last = status === 'revoked'
            ? { key: 'revoked', label: 'Dicabut', icon: 'fa-ban', color: '#ef4444' }
            : { key: 'acknowledged', label: 'Diterima', icon: 'fa-check-double', color: '#6366f1' };
        var steps = [
            { key: 'draft', label: 'Draf', icon: 'fa-pen', color: '#f59e0b' },
            { key: 'published', label: 'Diterbitkan', icon: 'fa-paper-plane', color: '#10b981' },
            last
        ];
        var at = { draft: 0, published: 1, acknowledged: 2, revoked: 2 }[status];
        if (at === undefined) { at = 0; }

        return card('fa-stream', 'Alur Status', null, '<div class="spd-steps">' + steps.map(function (s, i) {
            var cls = i < at ? 'done' : (i === at ? 'now' : '');
            // revoked: langkah "Diterbitkan" tetap dianggap lewat, tapi bila surat batal dari draf pun tetap jelas di langkah akhir
            var icon = (cls === 'done') ? 'fa-check' : s.icon;
            return '<div class="spd-step ' + cls + '" style="--c:' + s.color + '"><div class="spd-dot"><i class="fa ' + icon + '"></i></div>' +
                '<div class="spd-step-label">' + s.label + '</div></div>';
        }).join('') + '</div>');
    }

    function pointsCard(r) {
        var d = r.point_details || {}, items = d.items || [], groups = d.groups || [];
        if (!items.length) {
            return card('fa-chart-bar', 'Rincian Poin Pelanggaran', null,
                '<div class="spd-empty">Tidak ada rincian poin pada surat ini.</div>');
        }
        var max = Math.max.apply(null, items.map(function (i) { return Number(i.points) || 0; })) || 1;

        var chips = groups.length ? '<div class="spd-groups">' + groups.map(function (g) {
            return '<span class="spd-gchip">' + esc(g.label) + '<b>' + num(g.points) + ' poin</b></span>';
        }).join('') + '</div>' : '';

        var rows = items.map(function (i) {
            var w = Math.max(6, Math.round((Number(i.points) || 0) / max * 100));
            var grp = { absensi: 'Absensi', pelanggaran: 'Pelanggaran', lainnya: 'Lainnya' }[i.group] || '';
            return '<div class="spd-row"><div class="spd-row-top">' +
                '<div class="spd-row-name">' + esc(i.label) + (grp ? '<small>' + grp + '</small>' : '') + '</div>' +
                '<span class="spd-times">' + num(i.count) + 'x</span>' +
                '<span class="spd-pts">' + num(i.points) + ' poin</span></div>' +
                '<div class="spd-mini"><span style="width:' + w + '%"></span></div></div>';
        }).join('');

        return card('fa-chart-bar', 'Rincian Poin Pelanggaran', items.length + ' jenis',
            chips + rows + '<div class="spd-total"><span>Total poin pelanggaran</span><b>' + num(d.total_points || r.total_points) + ' poin</b></div>');
    }

    function violationsCard(list) {
        if (!list || !list.length) { return ''; }
        return card('fa-gavel', 'Pelanggaran Tercantum di Surat', list.length, list.map(function (v, i) {
            var when = blank(v.occurred_at) ? '' : '<div class="spd-vio-d"><i class="fa fa-clock mr-1"></i>' + esc(longDate(v.occurred_at)) + '</div>';
            return '<div class="spd-vio"><span class="spd-vio-n">' + (i + 1) + '</span><div style="min-width:0"><div class="spd-vio-t">' + esc(v.label || v.category) + '</div>' + when + '</div></div>';
        }).join(''));
    }

    function render(r) {
        state.needsSpem = !!(r.summons && r.summons.applicable);
        var st = STATUS[r.status] || { label: r.status_label || r.status, color: '#94a3b8', icon: 'fa-circle' };
        var sp = r.sp || {}, stu = r.student || {}, per = r.period || {};
        var lvl = Number(sp.level) || 0;
        var total = Number(r.total_points) || Number((r.point_details || {}).total_points) || 0;
        var limit = Number(sp.point) || 0;
        var pct = limit > 0 ? Math.min(100, Math.round(total / limit * 100)) : 0;
        var spName = [sp.code, sp.name].filter(function (x) { return !blank(x); }).join(' - ');

        $('#spd-root').attr({ 'data-lvl': lvl, 'data-status': r.status || '' });

        /* ---- hero ---- */
        var avatar = stu.avatar_url
            ? '<img src="' + esc(stu.avatar_url) + '" alt="' + esc(stu.name) + '" onerror="this.remove()">' : '';
        var avatarHtml = '<div class="spd-avatar">' + (avatar || esc(initials(stu.name))) + '</div>';

        var hero = '<div class="spd-hero">' +
            '<button type="button" class="spd-close" data-tw-dismiss="modal" aria-label="Tutup"><i class="fa fa-times"></i></button>' +
            '<div class="spd-eyebrow"><i class="fa fa-envelope-open-text"></i>Surat Peringatan' +
                (sp.code ? '<span class="spd-code">' + esc(sp.code) + '</span>' : '') + '</div>' +
            '<div class="spd-number' + (r.letter_number ? '' : ' spd-pending') + '">' + (r.letter_number ? esc(r.letter_number) : 'Nomor surat belum diterbitkan') + '</div>' +
            (r.summons && r.summons.number ? '<div class="spd-eyebrow" style="margin-top:6px"><i class="fa fa-envelope-open-text"></i> SPEM ' + esc(r.summons.number) + (r.summons.meeting_label ? ' \u2022 Pemanggilan: ' + esc(r.summons.meeting_label) : '') + '</div>' : '') +
            (spName ? '<div class="spd-sp-name">' + esc(spName) + '</div>' : '') +
            '<div class="spd-hero-row"><span class="spd-chip-status" style="--dot:' + st.color + '">' + esc(st.label) + '</span></div>' +
            '<div class="spd-stu">' + avatarHtml + '<div class="spd-stu-body">' +
                '<div class="spd-stu-name">' + val(stu.name) + '</div>' +
                '<div class="spd-stu-meta">' +
                    (stu.nisn ? '<span class="spd-meta-chip"><i class="fa fa-id-badge"></i>NISN ' + esc(stu.nisn) + '</span>' : '') +
                    (stu.class ? '<span class="spd-meta-chip"><i class="fa fa-chalkboard"></i>' + esc(stu.class) + '</span>' : '') +
                    ((stu.major || stu.program) ? '<span class="spd-meta-chip"><i class="fa fa-graduation-cap"></i>' + esc(stu.major || stu.program) + '</span>' : '') +
                '</div></div></div>' +
        '</div>';

        /* ---- statistik ---- */
        var periodText = [per.academic_year, per.semester].filter(function (x) { return !blank(x); });
        var stats = '<div class="spd-stats">' +
            stat('fa-exclamation-triangle', 'rgba(220,38,38,.12)', '#dc2626', 'Total Poin', num(total) + ' <small>poin</small>',
                limit > 0 ? pct + '% dari batas ' + esc(sp.code || 'SP') : '') +
            stat('fa-flag-checkered', 'rgba(217,119,6,.14)', '#d97706', 'Batas ' + esc(sp.code || 'SP'), limit > 0 ? num(limit) + ' <small>poin</small>' : dash, sp.name ? esc(sp.name) : '') +
            stat('fa-calendar-alt', 'rgba(79,70,229,.12)', '#4f46e5', 'Periode', periodText.length ? esc(periodText[0]) : dash, periodText[1] ? esc(periodText[1]) : '') +
            stat('fa-calendar-check', 'rgba(5,150,105,.12)', '#059669', 'Tanggal Terbit', r.issued_at ? esc(longDate(r.issued_at)) : dash, r.city ? esc(r.city) : '') +
        '</div>';

        /* ---- kolom utama ---- */
        var reasonInner = blank(r.reason)
            ? '<div class="spd-empty">Belum ada alasan penerbitan.</div>'
            : '<div class="spd-reason">' + esc(r.reason) + '</div>';
        
        if (limit > 0) {
            reasonInner += '<div class="spd-meter"><div class="spd-meter-top"><span>Pencapaian poin terhadap batas ' + esc(sp.code || 'SP') + '</span><b>' + num(total) + ' / ' + num(limit) + '</b></div>' +
                '<div class="spd-track"><div class="spd-fill" id="spd-fill" style="width:0"></div></div></div>';
        }

        // Alasan pencabutan (dari timeline) tampil paling atas bila surat dicabut
        var revokedCard = r.status === 'revoked'
            ? card('fa-ban', 'Alasan Dicabut', null, blank(r.revoked_note)
                ? '<div class="spd-empty">Alasan pencabutan tidak dicatat.</div>'
                : '<div class="spd-reason">' + esc(r.revoked_note) + '</div>')
            : '';

        var main = revokedCard + card('fa-file-alt', 'Alasan Penerbitan', null, reasonInner) + pointsCard(r) + violationsCard(r.violations);

        /* ---- kolom samping ---- */
        var dl = '<dl class="spd-dl">' +
            '<div><dt>Kelas</dt><dd>' + val(stu.class) + '</dd></div>' +
            '<div><dt>Jurusan</dt><dd>' + val(stu.major || stu.program) + '</dd></div>' +
            '<div><dt>Wali Kelas</dt><dd>' + val(stu.homeroom_teacher) + '</dd></div>' +
            '<div><dt>Asrama</dt><dd>' + val(stu.dormitory) + '</dd></div>' +
            '<div><dt>Orang Tua / Wali</dt><dd>' + val(stu.parent_name) + '</dd></div>' +
            '<div><dt>Alamat</dt><dd>' + val(stu.address) + '</dd></div>' +
            '<div><dt>Tahun Akademik</dt><dd>' + val(per.academic_year) + '</dd></div>' +
            '<div><dt>Semester</dt><dd>' + val(per.semester) + '</dd></div>' +
        '</dl>';

        var docInner = r.document_url
            ? '<a class="spd-doc" href="' + esc(r.document_url) + '" target="_blank" rel="noopener"><i class="fa fa-file-pdf spd-doc-ico"></i>' +
                '<div style="min-width:0;flex:1"><div class="spd-doc-t">Dokumen Surat</div><div class="spd-doc-s">Ketuk untuk membuka berkas</div></div>' +
                '<i class="fa fa-external-link-alt" style="color:var(--spd-muted)"></i></a>'
            : '<div class="spd-empty">Belum ada dokumen terlampir.</div>';

        var sg = r.signatories || {};
        var signList = [
            ['Wali Kelas', sg.homeroom_teacher],
            ['Orang Tua / Wali', sg.parent],
            ['Kesiswaan', sg.student_affairs],
            ['Guru BK / Konselor', sg.counselor],
            ['Kepala Sekolah', sg.principal]
        ].filter(function (x) { return !blank(x[1]); });
        var signInner = signList.length ? signList.map(function (x) {
            return '<div class="spd-sign"><span class="spd-sign-av">' + esc(initials(x[1])) + '</span><div style="min-width:0"><div class="spd-sign-r">' + x[0] + '</div><div class="spd-sign-n">' + esc(x[1]) + '</div></div></div>';
        }).join('') : '<div class="spd-empty">Data penandatangan tidak tersedia.</div>';

        var logs = [];
        if (r.updated_at && r.updated_at !== r.created_at) { logs.push({ t: 'Data diperbarui', s: [r.updated_by, r.updated_at], dot: '#10b981' }); }
        if (r.created_at) { logs.push({ t: 'Surat dibuat', s: [r.created_by, r.created_at], dot: '#4f46e5' }); }
        var logInner = '<div class="spd-log">' + logs.map(function (l) {
            return '<div class="spd-log-i" style="--dot:' + l.dot + '"><div class="spd-log-t">' + l.t + '</div><div class="spd-log-s">' +
                esc(l.s.filter(function (x) { return !blank(x); }).join(' \u2022 ')) + '</div></div>';
        }).join('') + '</div>' +
            (r.source ? '<span class="spd-src"><i class="fa fa-robot"></i>' + esc(SOURCE[r.source] || r.source) + '</span>' : '');

        // Timeline status: dibuat / diterbitkan / diterima / dicabut, lengkap dengan catatan alasan
        var tl = r.timeline || [];
        var tlInner = tl.length ? '<div class="spd-log">' + tl.map(function (t) {
            var c = (STATUS[t.status] || {}).color || '#94a3b8';
            return '<div class="spd-log-i" style="--dot:' + c + '"><div class="spd-log-t">' + esc(t.status_label || t.status) + '</div>' +
                '<div class="spd-log-s">' + esc([t.by, t.at].filter(function (x) { return !blank(x); }).join(' \u2022 ')) + '</div>' +
                (blank(t.note) ? '' : '<div class="spd-log-s" style="margin-top:4px;white-space:pre-line">' + esc(t.note) + '</div>') + '</div>';
        }).join('') + '</div>' : '<div class="spd-empty">Belum ada riwayat status.</div>';

        var side = '<div class="spd-stack">' +
            card('fa-user-graduate', 'Data Siswa', null, dl) +
            card('fa-paperclip', 'Dokumen', null, docInner) +
            card('fa-signature', 'Penandatangan', null, signInner) +
            card('fa-stream', 'Riwayat Status', tl.length || null, tlInner) +
            card('fa-history', 'Riwayat Data', null, logInner) + '</div>';

        var legacy = r.has_snapshot ? '' :
            '<div class="spd-card" style="margin-bottom:16px;border-color:rgba(217,119,6,.35);background:rgba(245,158,11,.08)"><div style="display:flex;gap:10px;align-items:flex-start;font-size:12.5px">' +
            '<i class="fa fa-info-circle" style="color:#d97706;margin-top:2px"></i><div>Surat ini tidak memiliki snapshot data, sehingga sebagian isinya diambil dari data terkini.</div></div></div>';

        $('#spd-body').html(
            hero +
            '<div class="spd-pad spd-fade">' + legacy + stats +
                '<div style="margin-top:16px">' + stepper(r.status) + '</div>' +
                '<div class="spd-grid" style="margin-top:16px"><div class="spd-stack">' + main + '</div>' + side + '</div>' +
            '</div>'
        );

        // animasi progress bar
        setTimeout(function () { $('#spd-fill').css('width', pct + '%'); }, 120);

        /* ---- footer ---- */
        $('#spd-foot-meta').text('Dibuat' + (r.created_by ? ' oleh ' + r.created_by : '') + (r.created_at ? ' \u2022 ' + r.created_at : ''));

        // Tombol: Terbitkan | Batalkan | Tutup | Cetak Surat
        //  - Terbitkan & Batalkan hanya untuk draf; surat yang sudah bukan draf tidak dapat diubah.
        //  - Cetak Surat hanya untuk surat berstatus published.
        var acts = (r.can_publish ? '<button type="button" class="spd-btn spd-btn-primary" data-spd="publish"><i class="fa fa-paper-plane"></i>Terbitkan</button>' : '') +
            (r.can_revoke ? '<button type="button" class="spd-btn spd-btn-danger" data-spd="revoke"><i class="fa fa-ban"></i>Batalkan</button>' : '') +
            '<button type="button" class="spd-btn" data-tw-dismiss="modal"><i class="fa fa-times"></i>Tutup</button>' +
            (r.summons && r.summons.can_print ? '<a class="spd-btn" href="' + esc(r.summons.print_url) + '" target="_blank" rel="noopener" title="Surat Pemanggilan Wali"><i class="fa fa-envelope-open-text"></i><span>Cetak<span class="spd-xs-hide"> SPEM</span></span></a>' : '') +
            (r.can_print ? '<a class="spd-btn spd-btn-warn" href="' + esc(r.print_url) + '" target="_blank" rel="noopener"><i class="fa fa-print"></i><span>Cetak<span class="spd-xs-hide"> Surat</span></span></a>' : '');
        $('#spd-foot-act').html(acts);
    }

    /* ---------- muat data ---------- */
    function load(id) {
        var seq = ++state.seq;
        state.id = id;
        $('#spd-main, #spd-error').addClass('hidden');
        $('#spd-loading').removeClass('hidden');

        $.ajax({
            type: 'GET',
            dataType: 'json',
            headers: { 'Accept': 'application/json' },
            url: DETAIL_URL + '/' + id + '/show',
            success: function (r) {
                if (seq !== state.seq) { return; }
                render(r);
                $('#spd-loading, #spd-error').addClass('hidden');
                $('#spd-main').removeClass('hidden');
                $('#spd-scroll').scrollTop(0);
            },
            error: function () {
                if (seq !== state.seq) { return; }
                $('#spd-loading, #spd-main').addClass('hidden');
                $('#spd-error').removeClass('hidden');
            }
        });
    }

    // dipanggil dari tombol detail di datatable (data-tw-toggle membuka modalnya)
    window.showData = function (id) { load(id); return true; };

    // segarkan detail bila modal sedang terbuka (mis. setelah surat diterbitkan)
    window.spdRefresh = function () { if (state.id) { load(state.id); } };

    // tombol "Terbitkan" memakai alur yang sama dengan tombol di daftar (fungsi terbit() di halaman index)
    $(document).off('click.spd').on('click.spd', '[data-spd="publish"]', function () {
        if (typeof window.terbit === 'function' && state.id) { window.terbit(state.id, state.needsSpem); }
    });

    // tombol "Batalkan" (draf -> dicabut + alasan), fungsi batalkan() ada di halaman index
    $(document).off('click.spdrevoke').on('click.spdrevoke', '[data-spd="revoke"]', function () {
        if (typeof window.batalkan === 'function' && state.id) { window.batalkan(state.id); }
    });
})();
</script>