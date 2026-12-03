<!-- BEGIN: Detail Modal (read-only) -->
    <div id="show-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl sd-dialog">
            <div class="modal-content">
                <div class="intro-y box sd-shell">
                    <div class="p-5">
                        <div class="sd-bar">
                            <div class="sd-bar-title">
                                <span class="sd-bar-ico"><i class="fa fa-user-graduate"></i></span>
                                <div class="sd-bar-text">
                                    <h2 class="sd-bar-h">Detail {{ $title }}</h2>
                                    <div class="sd-bar-sub" id="sd-title-sub">Profil, pelanggaran &amp; prestasi</div>
                                </div>
                            </div>

                            <div class="sd-bar-right">
                                <div class="sd-filters">
                                    <div class="sd-fil">
                                        <label class="sd-fil-label" for="sd-f-academic"><i class="fa fa-calendar-alt"></i>Tahun Akademik</label>
                                        <select id="sd-f-academic" multiple data-placeholder="Semua" disabled></select>
                                    </div>
                                    <div class="sd-fil">
                                        <label class="sd-fil-label" for="sd-f-semester"><i class="fa fa-layer-group"></i>Semester</label>
                                        <select id="sd-f-semester" multiple data-placeholder="Semua" disabled></select>
                                    </div>
                                    <div class="sd-fil">
                                        <label class="sd-fil-label" for="sd-f-class"><i class="fa fa-chalkboard"></i>Kelas</label>
                                        <select id="sd-f-class" multiple data-placeholder="Semua" disabled></select>
                                    </div>
                                    <button type="button" id="sd-f-reset" class="sd-reset" title="Kembalikan ke default (tahun akademik, semester aktif &amp; kelas terakhir)" disabled>
                                        <i class="fa fa-undo"></i><span>Reset</span>
                                    </button>
                                </div>
                                <button type="button" data-tw-dismiss="modal" class="sd-close" aria-label="Tutup"><i class="fa fa-times"></i><span>Tutup</span></button>
                            </div>
                        </div>

                        <div id="show-body">
                            <div class="text-center text-slate-500 py-10">Memuat data...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- END: Detail Modal -->

    <style>
    /* #show-confirmation-modal .sd-dialog { max-width: 1240px; } */
    #show-confirmation-modal .sd-shell { background: #f5f6fb; }
    .dark #show-confirmation-modal .sd-shell { background: transparent; }
    @media (min-width: 1200px) {
        #show-confirmation-modal .sd-dialog {
            max-width: 95vw !important;
            width: 95vw !important;
        }
    }

    /* Layar desktop besar */
    @media (min-width: 1600px) {
        #show-confirmation-modal .sd-dialog {
            max-width: 1500px !important;
        }
    }
    #show-confirmation-modal .sd {
        --sd-primary: #243a8a;
        --sd-danger: #7f1034;
        --sd-success: #0b6b4b;
        --sd-bg: #ffffff;
        --sd-soft: #f1f2fb;
        --sd-border: #e3e6f0;
        --sd-label: #6b7280;
        --sd-text: #111827;
        --sd-muted: #9ca3af;
    }
    .dark #show-confirmation-modal .sd {
        --sd-bg: rgba(255,255,255,.04);
        --sd-soft: rgba(255,255,255,.06);
        --sd-border: rgba(255,255,255,.12);
        --sd-label: #94a3b8;
        --sd-text: #f1f5f9;
        --sd-muted: #64748b;
    }
    /* ---------- header modal: judul + filter + tutup ---------- */
    #show-confirmation-modal .sd-bar {
        --b-primary: #243a8a; --b-border: #e3e6f0; --b-bg: #ffffff; --b-soft: #f1f2fb; --b-text: #111827; --b-label: #6b7280;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 24px;
        padding: 14px 18px; margin-bottom: 18px; background: var(--b-bg); border: 1px solid var(--b-border); border-radius: 16px;
        box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 6px 18px -8px rgba(36,58,138,.12);
    }
    .dark #show-confirmation-modal .sd-bar {
        --b-border: rgba(255,255,255,.12); --b-bg: rgba(255,255,255,.04); --b-soft: rgba(255,255,255,.06); --b-text: #f1f5f9; --b-label: #94a3b8;
        box-shadow: none;
    }
    #show-confirmation-modal .sd-bar-title { display: flex; align-items: center; gap: 14px; min-width: 0; }
    #show-confirmation-modal .sd-bar-ico {
        width: 46px; height: 46px; flex: none; display: flex; align-items: center; justify-content: center; font-size: 19px; color: #fff;
        border-radius: 14px; background: linear-gradient(135deg, #243a8a 0%, #5b73d8 100%); box-shadow: 0 6px 14px -6px rgba(36,58,138,.6);
    }
    #show-confirmation-modal .sd-bar-h { margin: 0; font-size: 19px; font-weight: 700; letter-spacing: -.01em; line-height: 1.2; color: var(--b-text); }
    #show-confirmation-modal .sd-bar-sub { margin-top: 3px; font-size: 12.5px; color: var(--b-label); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 320px; }
    #show-confirmation-modal .sd-bar-right { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: flex-end; gap: 12px 14px; flex: 1 1 auto; }

    #show-confirmation-modal .sd-filters { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: flex-end; gap: 10px; flex: 1 1 auto; }
    #show-confirmation-modal .sd-fil { width: 210px; max-width: 100%; min-width: 0; }
    #show-confirmation-modal .sd-fil-label {
        display: flex; align-items: center; gap: 6px; margin: 0 0 5px 2px; font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--b-label);
    }
    #show-confirmation-modal .sd-fil-label i { color: var(--b-primary); font-size: 11px; }
    .dark #show-confirmation-modal .sd-fil-label i { color: #8da2f5; }
    #show-confirmation-modal .sd-fil select { width: 100%; min-height: 40px; font-size: 13px; }

    /* select2 multi-select: pill modern, chip terpilih ringkas satu baris */
    #show-confirmation-modal .sd-fil .select2-container { width: 100% !important; }
    #show-confirmation-modal .sd-fil .select2-selection--multiple {
        min-height: 40px; height: 40px; padding: 0 8px; overflow: hidden; display: flex; align-items: center;
        background: var(--b-soft); border: 1px solid var(--b-border); border-radius: 10px; transition: border-color .15s, box-shadow .15s, background .15s;
    }
    #show-confirmation-modal .sd-fil .select2-container--focus .select2-selection--multiple,
    #show-confirmation-modal .sd-fil .select2-container--open .select2-selection--multiple {
        background: var(--b-bg); border-color: #6d83e0; box-shadow: 0 0 0 3px rgba(109,131,224,.18);
    }
    #show-confirmation-modal .sd-fil .select2-selection__rendered { display: flex !important; flex-wrap: nowrap !important; align-items: center; gap: 4px; margin: 0 !important; padding: 0 !important; overflow: hidden; width: 100%; }
    #show-confirmation-modal .sd-fil .select2-selection__choice {
        flex: none; display: inline-flex; align-items: center; gap: 4px; margin: 0 !important; padding: 2px 8px !important; font-size: 12px; font-weight: 600;
        color: #243a8a !important; background: #e0e7ff !important; border: 0 !important; border-radius: 9999px !important; max-width: 120px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .dark #show-confirmation-modal .sd-fil .select2-selection__choice { color: #c7d2fe !important; background: rgba(109,131,224,.25) !important; }
    #show-confirmation-modal .sd-fil .select2-selection__choice__remove { position: static !important; margin: 0 !important; padding: 0 !important; border: 0 !important; background: none !important; color: inherit !important; opacity: .6; font-weight: 700; }
    #show-confirmation-modal .sd-fil .select2-selection__choice__remove:hover { opacity: 1; }
    #show-confirmation-modal .sd-fil .select2-search--inline { flex: 1 1 24px; min-width: 24px; margin: 0; }
    #show-confirmation-modal .sd-fil .select2-search__field { margin: 0 !important; height: 24px; font-size: 13px; color: var(--b-text); background: transparent; border: 0 !important; box-shadow: none !important; }
    #show-confirmation-modal .sd-fil .select2-search__field::placeholder { color: var(--b-label); opacity: 1; }
    #show-confirmation-modal .sd-fil .select2-container--disabled .select2-selection--multiple { opacity: .6; cursor: progress; }
    #show-confirmation-modal .sd-fil .select2-selection__clear { display: none; }

    /* dropdown (menempel ke modal) */
    #show-confirmation-modal .select2-dropdown { border: 1px solid #e3e6f0; border-radius: 12px; overflow: hidden; box-shadow: 0 16px 32px -12px rgba(16,24,40,.28); z-index: 2000; }
    #show-confirmation-modal .select2-results__option { padding: 9px 12px; font-size: 13px; }
    #show-confirmation-modal .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #e0e7ff; color: #243a8a; }
    #show-confirmation-modal .select2-container--default .select2-results__option[aria-selected=true] { background: #243a8a; color: #fff; font-weight: 600; }
    #show-confirmation-modal .select2-container--default .select2-results__option[aria-selected=true]::after { content: "\f00c"; font-family: "Font Awesome 5 Free", "Font Awesome 6 Free", FontAwesome; font-weight: 900; float: right; font-size: 11px; }

    #show-confirmation-modal .sd-reset, #show-confirmation-modal .sd-close {
        height: 40px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 0 14px; font-size: 13px; font-weight: 600;
        border-radius: 10px; cursor: pointer; transition: background .15s, color .15s, border-color .15s, transform .05s;
    }
    #show-confirmation-modal .sd-reset { color: var(--b-primary); background: transparent; border: 1px dashed #aab6ee; }
    .dark #show-confirmation-modal .sd-reset { color: #8da2f5; border-color: rgba(141,162,245,.5); }
    #show-confirmation-modal .sd-reset:hover:not(:disabled) { background: #e0e7ff; border-style: solid; }
    #show-confirmation-modal .sd-reset:disabled { opacity: .45; cursor: not-allowed; }
    #show-confirmation-modal .sd-close { color: var(--b-text); background: var(--b-bg); border: 1px solid var(--b-border); }
    #show-confirmation-modal .sd-close:hover { background: #fee2e2; color: #9f1239; border-color: #fecdd3; }
    #show-confirmation-modal .sd-close:active, #show-confirmation-modal .sd-reset:active:not(:disabled) { transform: scale(.97); }

    @media (max-width: 1199px) {
        #show-confirmation-modal .sd-bar-right { width: 100%; justify-content: space-between; }
        #show-confirmation-modal .sd-filters { justify-content: flex-start; }
    }
    @media (max-width: 767px) {
        #show-confirmation-modal .sd-bar { padding: 12px; }
        #show-confirmation-modal .sd-fil { width: 100%; }
        #show-confirmation-modal .sd-filters { width: 100%; }
        #show-confirmation-modal .sd-reset, #show-confirmation-modal .sd-close { flex: 1 1 0; }
        #show-confirmation-modal .sd-bar-sub { max-width: 220px; }
    }

    /* ---------- kartu dasar ---------- */
    .sd-card { background: var(--sd-bg); border: 1px solid var(--sd-border); border-radius: 14px; padding: 20px 22px; }
    .sd-card + .sd-card { margin-top: 16px; }
    .sd-card-head { display: flex; align-items: center; gap: 10px; padding-bottom: 12px; margin-bottom: 16px; border-bottom: 1px solid var(--sd-border); }
    .sd-card-title { font-size: 17px; font-weight: 600; color: var(--sd-text); display: flex; align-items: center; gap: 10px; margin-right: auto; }
    .sd-card-title i { color: var(--sd-primary); }
    .sd-card-note { font-size: 12px; color: var(--sd-label); }

    /* ---------- header profil ---------- */
    .sd-top { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; margin-bottom: 16px; }
    .sd-photo { position: relative; width: 210px; flex: none; }
    .sd-photo-img { width: 200px; height: 250px; border-radius: 10px; overflow: hidden; background: #e5e7eb; }
    .sd-photo-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .sd-photo-badge {
        position: absolute; left: 50%; bottom: -10px; transform: translateX(-50%); white-space: nowrap;
        font-size: 11px; font-weight: 600; padding: 3px 14px; border-radius: 9999px; color: #fff; border: 2px solid var(--sd-bg);
    }
    .sd-info { flex: 1 1 320px; min-width: 0; }
    .sd-name-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .sd-name { font-size: 26px; font-weight: 700; line-height: 1.2; color: var(--sd-text); word-break: break-word; }
    .sd-pill { font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 9999px; }
    .sd-line { margin-top: 8px; font-size: 13px; color: var(--sd-label); display: flex; flex-wrap: wrap; gap: 4px 18px; }
    .sd-line b { color: var(--sd-text); font-weight: 600; }
    .sd-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-start; max-width: 520px; }
    .sd-btn {
        display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; font-size: 13px; font-weight: 600;
        border-radius: 8px; border: 1px solid var(--sd-border); background: var(--sd-bg); color: var(--sd-text); cursor: pointer; transition: filter .15s;
    }
    .sd-btn:hover { filter: brightness(.96); }
    .sd-btn-danger  { background: var(--sd-danger);  border-color: var(--sd-danger);  color: #fff; }
    .sd-btn-success { background: var(--sd-success); border-color: var(--sd-success); color: #fff; }

    .sd-st-Aktif    { background: #bbf7d0; color: #065f46; }
    .sd-st-NonAktif { background: #e5e7eb; color: #374151; }
    .sd-st-Mutasi   { background: #fde68a; color: #92400e; }
    .sd-st-Lulus    { background: #dbeafe; color: #1e40af; }
    .sd-badge-Aktif    { background: #0b6b4b; }
    .sd-badge-NonAktif { background: #6b7280; }
    .sd-badge-Mutasi   { background: #b45309; }
    .sd-badge-Lulus    { background: #1d4ed8; }
    .sd-pill-info { background: #e0e7ff; color: #3730a3; }

    /* ---------- header: 2 card (info siswa + kartu siswa) ---------- */
    .sd-head { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; margin-bottom: 16px; align-items: stretch; }
    @media (min-width: 1024px) { .sd-head { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); } }
    .sd-head .sd-card + .sd-card { margin-top: 0; }
    .sd-head .sd-top { margin-bottom: 0; padding-bottom: 10px; }

    /* ---------- card info siswa (gaya mengikuti kartu statistik) ---------- */
    .sd-card-info { position: relative; overflow: hidden; display: flex; flex-direction: column; }
    .sd-card-info::before { content: ""; position: absolute; left: 0; top: 0; right: 0; height: 4px; background: linear-gradient(90deg, #243a8a, #6d83e0); }
    .sd-prof { flex: 1 1 auto; display: flex; flex-wrap: wrap; gap: 18px; align-items: flex-start; }
    .sd-prof-photo { position: relative; width: 208px; flex: none; padding: 4px; border-radius: 18px; background: linear-gradient(135deg, #243a8a, #6d83e0); }
    .sd-prof-photo .sd-photo-img { width: 200px; height: 250px; border-radius: 14px; border: 3px solid var(--sd-bg); }
    .sd-prof-photo .sd-photo-badge { bottom: -12px; }
    .sd-prof-body { flex: 1 1 200px; min-width: 0; }
    .sd-prof-name { font-size: 24px; font-weight: 700; line-height: 1.2; margin-top: 6px; color: var(--sd-text); word-break: break-word; }
    .sd-prof-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 16px; }
    .sd-tile { display: flex; align-items: center; gap: 12px; padding: 10px 12px; min-width: 0; background: var(--sd-soft); border: 1px solid var(--sd-border); border-radius: 10px; }
    .sd-tile-ico { width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 15px; flex: none; }
    .sd-tile-label { font-size: 10.5px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--sd-label); }
    .sd-tile-val { font-size: 14px; font-weight: 600; margin-top: 1px; color: var(--sd-text); word-break: break-word; }
    .sd-prof-foot { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin-top: 22px; padding-top: 14px; border-top: 1px solid var(--sd-border); font-size: 12px; color: var(--sd-text); }
    .sd-prof-foot > div { margin-top: 0 !important; }
    .sd-kartu-ctrl { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .sd-sel { height: 36px; padding: 0 10px; font-size: 13px; border-radius: 8px; border: 1px solid var(--sd-border); background: var(--sd-bg); color: var(--sd-text); max-width: 180px; }
    .sd-btn:disabled { opacity: .55; cursor: not-allowed; }
    .sd-kartu-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 14px; }
    @media (min-width: 560px) { .sd-kartu-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .sd-kartu-cap { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--sd-label); margin-bottom: 6px; }
    .sd-kartu-frame { position: relative; width: 100%; aspect-ratio: 85.6 / 53.98; overflow: hidden; border-radius: 10px; background: var(--sd-soft); box-shadow: 0 1px 4px rgba(0,0,0,.18); }
    .sd-kartu-if { position: absolute; top: 0; left: 0; border: 0; transform-origin: top left; background: transparent; pointer-events: none; }
    .sd-kartu-msg { margin-top: 12px; font-size: 12.5px; color: #9f1239; }
    .sd-kartu-msg:empty { display: none; }

    /* ---------- keterangan filter aktif & history point ---------- */
    .sd-filter-note { margin: -4px 0 16px; padding: 8px 14px; font-size: 12.5px; border-radius: 8px; background: #e0e7ff; color: #3730a3; display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; }
    .sd-hist-tags { display: flex; flex-wrap: wrap; gap: 8px; }
    .sd-hist-sub { display: block; font-size: 12px; color: var(--sd-label); font-weight: 400; margin-top: 2px; }
    .sd-hist-pts { font-weight: 700; white-space: nowrap; }
    .sd-hist-pos { color: #0b6b4b; }
    .sd-hist-neg { color: #9f1239; }
    .sd-src { display: inline-block; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 9999px; background: var(--sd-soft); color: var(--sd-text); border: 1px solid var(--sd-border); white-space: nowrap; }

    /* ---------- pagination history point ---------- */
    .sd-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px 16px; margin-top: 14px; font-size: 12.5px; color: var(--sd-label); }
    .sd-pager-ctrl { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .sd-pg { min-width: 34px; height: 34px; padding: 0 10px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 1px solid var(--sd-border); background: var(--sd-bg); color: var(--sd-text); cursor: pointer; }
    .sd-pg:hover:not(:disabled):not(.active) { background: var(--sd-soft); }
    .sd-pg.active { background: var(--sd-primary); border-color: var(--sd-primary); color: #fff; cursor: default; }
    .sd-pg:disabled { opacity: .45; cursor: not-allowed; }
    .sd-pg-gap { padding: 0 4px; color: var(--sd-muted); }
    .sd-hist-loading { opacity: .5; pointer-events: none; transition: opacity .15s; }

    /* ---------- kartu statistik ---------- */
    .sd-stats { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
    @media (min-width: 768px) { .sd-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .sd-stat { background: var(--sd-bg); border: 1px solid var(--sd-border); border-radius: 14px; padding: 18px 20px; }
    .sd-stat-top { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 12px; border-bottom: 1px solid var(--sd-border); }
    .sd-stat-label { font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--sd-label); }
    .sd-stat-value { font-size: 32px; font-weight: 700; line-height: 1.2; margin-top: 6px; }
    .sd-stat-value small { font-size: 15px; font-weight: 400; color: var(--sd-label); margin-left: 4px; }
    .sd-stat-ico { width: 52px; height: 52px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex: none; }
    .sd-stat-foot { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-top: 12px; font-size: 12px; color: var(--sd-text); }
    .sd-tag { font-size: 12px; font-weight: 600; padding: 3px 10px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 6px; }
    .sd-bar { border-radius: 9999px; background: #dbe0f3; overflow: hidden; margin-top: 12px; }
    .sd-bar > span { display: block; height: 100%; border-radius: 9999px; background: var(--sd-primary); }

    /* ---------- tab ---------- */
    .sd-nav {
        display: flex; gap: 4px; padding: 8px; margin-bottom: 16px; overflow-x: auto; flex-wrap: nowrap;
        background: var(--sd-bg); border: 1px solid var(--sd-border); border-radius: 14px; scrollbar-width: thin;
    }
    .sd-tab {
        flex: none; display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; padding: 10px 16px;
        font-size: 13px; font-weight: 500; color: var(--sd-text); border: 0; border-radius: 8px; background: transparent; cursor: pointer; transition: background .15s;
    }
    .sd-tab:hover { background: var(--sd-soft); }
    .sd-tab.active { background: var(--sd-primary); color: #fff; font-weight: 600; }
    .sd-count { font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center; }
    .sd-count-neg { background: #fecdd3; color: #9f1239; }
    .sd-count-pos { background: #86efac; color: #065f46; }
    .sd-count-info { background: #c7d2fe; color: #3730a3; }

    .sd-pane { display: none; }
    .sd-pane.active { display: block; animation: sdFade .25s ease; }
    @keyframes sdFade { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: none; } }

    /* ---------- layout 2 kolom ---------- */
    .sd-cols { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; align-items: start; }
    @media (min-width: 1024px) { .sd-cols { grid-template-columns: minmax(0, 1fr) 380px; } }
    .sd-cols .sd-card + .sd-card { margin-top: 16px; }

    /* ---------- field ---------- */
    .sd-fields { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 18px 32px; }
    @media (min-width: 640px) { .sd-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .sd-fields.sd-f3 { }
    @media (min-width: 1024px) { .sd-fields.sd-f3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .sd-f-full { grid-column: 1 / -1; }
    .sd-label { font-size: 12.5px; color: var(--sd-label); margin-bottom: 3px; }
    .sd-value { font-size: 15px; font-weight: 600; color: var(--sd-text); word-break: break-word; }
    .sd-dash { color: var(--sd-muted); font-weight: 400; }
    .sd-sub { display: flex; align-items: center; gap: 10px; margin: 22px 0 14px; font-size: 13px; font-weight: 600; color: var(--sd-text); }
    .sd-sub:first-child { margin-top: 0; }
    .sd-sub::before { content: ""; width: 4px; height: 16px; border-radius: 4px; background: var(--sd-primary); }
    .sd-sub::after  { content: ""; flex: 1; height: 1px; background: var(--sd-border); }
    .sd-empty { text-align: center; padding: 22px; border-radius: 10px; border: 1px dashed var(--sd-border); color: var(--sd-muted); font-size: 13px; }
    .sd-wa { font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 4px; background: #e0e7ff; color: #3730a3; margin-left: 8px; }
    .sd-mini-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 14px; }
    @media (min-width: 640px) { .sd-mini-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .sd-mini { background: var(--sd-soft); border: 1px solid var(--sd-border); border-radius: 8px; padding: 14px 16px; }
    .sd-mini .sd-label { margin-bottom: 8px; }
    .sd-mini-val { font-size: 22px; font-weight: 700; color: var(--sd-text); line-height: 1.2; }
    .sd-mini-sub { font-size: 12.5px; margin-top: 4px; color: var(--sd-label); }

    /* ---------- kartu catatan (pelanggaran / prestasi) ---------- */
    .sd-rec { background: var(--sd-soft); border: 1px solid var(--sd-border); border-radius: 8px; padding: 14px 16px; }
    .sd-rec + .sd-rec { margin-top: 12px; }
    .sd-rec-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
    .sd-rec-title { font-size: 14px; font-weight: 600; color: var(--sd-text); }
    .sd-rec-desc { font-size: 13px; color: var(--sd-label); margin: 8px 0 10px; padding-bottom: 10px; border-bottom: 1px solid var(--sd-border); }
    .sd-rec-foot { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; color: var(--sd-text); }
    .sd-pts { font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 4px; color: #fff; white-space: nowrap; }
    .sd-pts-neg { background: #7f1034; }
    .sd-pts-pos { background: #0b6b4b; }
    .sd-ok { color: #0b6b4b; font-weight: 500; display: inline-flex; align-items: center; gap: 6px; }
    .sd-more { display: block; text-align: center; margin-top: 16px; font-size: 13px; font-weight: 600; color: var(--sd-primary); cursor: pointer; background: none; border: 0; width: 100%; }
    .sd-more:hover { text-decoration: underline; }

    /* ---------- log ---------- */
    .sd-log { position: relative; padding-left: 4px; }
    .sd-log-item { position: relative; padding: 0 0 16px 22px; border-left: 2px solid var(--sd-border); margin-left: 5px; }
    .sd-log-item:last-child { border-left-color: transparent; padding-bottom: 0; }
    .sd-log-item::before { content: ""; position: absolute; left: -7px; top: 3px; width: 12px; height: 12px; border-radius: 50%; background: var(--dot, #0b6b4b); }
    .sd-log-time { font-size: 12px; color: var(--sd-label); }
    .sd-log-text { font-size: 14px; font-weight: 500; color: var(--sd-text); }

    /* ---------- tabel ---------- */
    .sd-table-wrap { overflow-x: auto; border: 1px solid var(--sd-border); border-radius: 10px; }
    .sd-table { width: 100%; border-collapse: collapse; font-size: 13px; color: var(--sd-text); }
    .sd-table th { text-align: left; padding: 10px 14px; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--sd-label); background: var(--sd-soft); border-bottom: 1px solid var(--sd-border); }
    .sd-table td { padding: 10px 14px; border-bottom: 1px solid var(--sd-border); }
    .sd-table tr:last-child td { border-bottom: 0; }
    .sd-link { color: var(--sd-primary); font-weight: 500; text-decoration: none; }
    .sd-link:hover { text-decoration: underline; }

    /* ---------- dokumen terkait pelanggaran (berita acara & surat peringatan) ---------- */
    .sd-sp-pill { display: inline-flex; align-items: center; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; background: #fde68a; color: #92400e; border: 0; cursor: pointer; }
    .sd-sp-pill:hover { filter: brightness(.95); }
    .sd-sp-revoked { text-decoration: line-through; opacity: .6; }
    .sd-docs { margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--sd-border); }
    .sd-docs-title { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--sd-label); margin-bottom: 4px; }
    .sd-doc { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 12px; padding: 7px 0; font-size: 12.5px; color: var(--sd-text); }
    .sd-doc + .sd-doc { border-top: 1px solid var(--sd-border); }
    .sd-doc-main { display: inline-flex; align-items: center; gap: 8px; min-width: 0; word-break: break-word; }
    .sd-doc-main i { color: var(--sd-primary); }
    .sd-doc-meta { font-size: 12px; color: var(--sd-label); }
    .sd-doc-end { margin-left: auto; display: inline-flex; align-items: center; flex-wrap: wrap; gap: 4px 12px; }
    </style>

    <script>
    // dipanggil dari tombol detail di datatable (data-tw-toggle membuka modalnya)
    // Default: tahun akademik aktif, semester aktif & kelas terakhir siswa (ditentukan server).
    // Filter di header modal (multi-select) memuat ulang data dengan pilihan user.
    var sdState = { id: null, seq: 0, filling: false, timer: null };
    var SD_LOADING = '<div class="text-center text-slate-500 py-10">Memuat data...</div>';

    function sdSelects() { return $('#sd-f-academic, #sd-f-semester, #sd-f-class'); }
    function sdBusy(b) { sdSelects().prop('disabled', b); $('#sd-f-reset').prop('disabled', b); }

    function sdInitSelect2() {
        if (!$.fn.select2) { return; }
        sdSelects().each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) { return; }
            $(this).select2({
                width: '100%',
                placeholder: $(this).data('placeholder') || 'Semua',
                closeOnSelect: false,
                dropdownParent: $('#show-confirmation-modal')
            });
        });
    }

    function sdFill($sel, list, selected) {
        var sel = (selected || []).map(Number);
        $sel.empty();
        (list || []).forEach(function (o) {
            $sel.append(new Option(o.name, o.id, false, sel.indexOf(Number(o.id)) > -1));
        });
        $sel.prop('disabled', false);
    }

    function sdFillFilters(df) {
        if (!df) { return; }
        sdState.filling = true;
        sdInitSelect2();
        sdFill($('#sd-f-academic'), df.options.academic_years, df.selected.academic_year_id);
        sdFill($('#sd-f-semester'), df.options.semesters, df.selected.semester_id);
        sdFill($('#sd-f-class'), df.options.classes, df.selected.class_id);
        sdSelects().trigger('change.select2');
        sdState.filling = false;
    }

    function sdParams() {
        return {
            custom: 1,
            academic_year_id: $('#sd-f-academic').val() || [],
            semester_id: $('#sd-f-semester').val() || [],
            class_id: $('#sd-f-class').val() || []
        };
    }

    function sdLoad(params, keepTab) {
        var seq = ++sdState.seq;
        sdBusy(true);
        if (!keepTab) { $('#show-body').html(SD_LOADING); }

        $.getJSON('{{ route('std.student') }}/' + sdState.id + '/edit', $.extend({ history_per_page: StudentDetail.histPer() }, params || {}))
            .done(function (s) {
                if (seq !== sdState.seq) { return; }
                sdFillFilters(s.detail_filter);
                sdBusy(false);
                $('#sd-title-sub').text([s.name, s.class_room_latest && s.class_room_latest.class ? s.class_room_latest.class.name : ''].filter(Boolean).join(' \u00b7 ') || 'Profil, pelanggaran & prestasi');
                $('#show-body').html(StudentDetail.render(s));
                if (keepTab) { $('#show-body .sd-tab[data-sd-target="' + keepTab + '"]').trigger('click'); }
                StudentDetail.afterRender(s.id);
            })
            .fail(function () {
                if (seq !== sdState.seq) { return; }
                sdBusy(false);
                $('#show-body').html('<div class="text-center text-danger py-10">Gagal memuat data siswa.</div>');
            });
    }

    function showData(id) {
        sdState.id = id;
        sdBusy(true);
        $('#sd-title-sub').text('Memuat data...');
        $('#show-body').html(SD_LOADING);
        sdLoad({}, null);   // tanpa 'custom' => default dari server
        return true;
    }

    // reset -> kembali ke default server (tahun akademik aktif, semester aktif, kelas terakhir)
    $(document).off('click.sdreset').on('click.sdreset', '#sd-f-reset', function () {
        if (!sdState.id || $(this).prop('disabled')) { return; }
        clearTimeout(sdState.timer);
        sdLoad({}, $('#show-body .sd-tab.active').attr('data-sd-target') || null);
    });

    // ganti pilihan filter -> muat ulang (ditunda sebentar agar beberapa pilihan beruntun hanya 1 request)
    $(document).off('change.sdfilter').on('change.sdfilter', '#sd-f-academic, #sd-f-semester, #sd-f-class', function () {
        if (sdState.filling || !sdState.id) { return; }
        clearTimeout(sdState.timer);
        sdState.timer = setTimeout(function () {
            var tab = $('#show-body .sd-tab.active').attr('data-sd-target') || null;
            sdLoad(sdParams(), tab);
        }, 250);
    });

    /*
     * Hook tombol aksi di header. Isi sesuai kebutuhan, contoh:
     * window.StudentDetailActions.print = function (id) { window.open('/std/student/' + id + '/rekomendasi'); };
     */
    window.StudentDetailActions = window.StudentDetailActions || {};

    var StudentDetail = (function () {
        var SP1_LIMIT = 50; // batas poin pelanggaran menuju SP1
        var POINTED = ['approve', 'dibina', 'selesai'];   // status pelanggaran yang poinnya sudah masuk ke siswa
        var ACH_POINTED = ['approve', 'selesai'];          // status prestasi yang poinnya sudah masuk ke siswa (lihat StudentAchievementServices::postPoints)
        var VIO_STATUS = { dibuat: 'Dibuat', ditinjau: 'Ditinjau', approve: 'Approve', reject: 'Reject', dibina: 'Dibina', selesai: 'Selesai' };

        var esc  = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
        var dash = '';
        var blank = function (v) { return v === null || v === undefined || v === ''; };
        var val  = function (v) { return blank(v) ? dash : esc(v); };
        var yn   = function (v) { return blank(v) ? dash : ((v === true || v == 1) ? 'Ya' : 'Tidak'); };
        var gender = function (v) { return v === 'L' ? 'Laki-laki' : (v === 'P' ? 'Perempuan' : dash); };
        var toDate = function (v) { return new Date(String(v).replace(' ', 'T')); };
        var date = function (v) {
            if (!v) { return dash; }
            var d = toDate(v);
            return isNaN(d) ? esc(v) : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        };
        var shortDate = function (v) {
            if (!v) { return '-'; }
            var d = toDate(v);
            return isNaN(d) ? esc(v) : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        };
        var age = function (v) {
            if (!v) { return ''; }
            var b = toDate(v); if (isNaN(b)) { return ''; }
            var n = new Date(), a = n.getFullYear() - b.getFullYear();
            if (n.getMonth() < b.getMonth() || (n.getMonth() === b.getMonth() && n.getDate() < b.getDate())) { a--; }
            return ' (' + a + ' Tahun)';
        };
        var withUnit = function (v, unit) { return blank(v) ? dash : esc(v) + ' ' + unit; };
        var by    = function (arr, k) { var o = {}; (arr || []).forEach(function (r) { o[r[k]] = r; }); return o; };
        var first = function (arr) { return (arr || [])[0] || null; };
        var empty = '<div class="sd-empty">Belum ada data.</div>';

        var ACH_STATUS = { dibuat: 'Dibuat', ditinjau: 'Ditinjau', approve: 'Approve', reject: 'Reject', selesai: 'Selesai' };

        var statusKey = function (st) { return st === 'Non Aktif' ? 'NonAktif' : (st || 'Aktif'); };

        /* ---- builder dasar ---- */
        var f  = function (l, h, full) { return '<div class="' + (full ? 'sd-f-full' : '') + '"><div class="sd-label">' + l + '</div><div class="sd-value">' + h + '</div></div>'; };
        var fields = function (inner, three) { return '<div class="sd-fields' + (three ? ' sd-f3' : '') + '">' + inner + '</div>'; };
        var sub  = function (t) { return '<div class="sd-sub">' + t + '</div>'; };
        var card = function (icon, title, note, inner) {
            return '<div class="sd-card"><div class="sd-card-head"><div class="sd-card-title"><i class="fa ' + icon + '"></i>' + title + '</div>' +
                (note || '') + '</div>' + inner + '</div>';
        };

        /* ---- blok per relasi (urutan field = form add/edit) ---- */
        function address(a) {
            if (!a) { return empty; }
            var rtrw = (a.rt || a.rw) ? 'RT ' + val(a.rt) + ' / RW ' + val(a.rw) : dash;
            return fields(
                f('Alamat Jalan', val(a.address), true) + f('RT / RW', rtrw) + f('Dusun / Kampung', val(a.dusun)) + f('Desa / Kelurahan', val(a.village)) +
                f('Kecamatan', val(a.district)) + f('Kabupaten / Kota', val(a.regency)) + f('Provinsi', val(a.province)) +
                f('Kode Pos', val(a.postal_code)) + f('Latitude', val(a.latitude)) + f('Longitude', val(a.longitude)) +
                f('Catatan', val(a.notes), true), true);
        }

        function parent(p) {
            if (!p) { return empty; }
            return fields(
                f('Nama', val(p.name)) + f('NIK', val(p.nik)) + f('Tanggal Lahir', date(p.birth_date)) + f('Tahun Lahir', val(p.birth_year)) +
                f('Pendidikan', val(p.education)) + f('Pekerjaan', val(p.occupation)) + f('Penghasilan', val(p.income)) + f('Status', val(p.status)) +
                f('Alamat', val(p.address), true) + f('Catatan', val(p.notes), true), true);
        }

        function documents(list) {
            if (!list || !list.length) { return empty; }
            var rows = list.map(function (d) {
                var link = d.file_url ? '<a class="sd-link" target="_blank" rel="noopener" href="' + esc(d.file_url) + '"><i class="fa fa-external-link-alt mr-1"></i>' + esc(d.file_name || 'Lihat file') + '</a>' : dash;
                return '<tr><td style="white-space:nowrap">' + val(d.document_type) + '</td><td>' + val(d.document_number) + '</td><td>' + val(d.status) + '</td><td>' + link + '</td><td>' + val(d.notes) + '</td></tr>';
            }).join('');
            return '<div class="sd-table-wrap"><table class="sd-table"><thead><tr><th>Jenis</th><th>Nomor</th><th>Status</th><th>File</th><th>Catatan</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
        }

        /* ---- riwayat asrama (relasi boardings + boarding) ---- */
        function boardingHistory(list) {
            if (!list || !list.length) { return empty; }
            var rows = list.map(function (b) {
                var name = b.boarding ? b.boarding.name : null;
                var tone = b.status === 'Aktif' ? 'color:#0b6b4b;font-weight:600' : 'color:#64748b';
                return '<tr><td style="white-space:nowrap">' + val(name) + '</td><td>' + val(b.room) + '</td><td>' + date(b.entered_at) + '</td><td>' + date(b.exited_at) +
                    '</td><td style="' + tone + '">' + val(b.status) + '</td></tr>';
            }).join('');
            return '<div class="sd-table-wrap"><table class="sd-table"><thead><tr><th>Asrama</th><th>Kamar</th><th>Masuk</th><th>Keluar</th><th>Status</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
        }

        /* ---- pelanggaran (relasi violations + category) ---- */
        var vioPoint = function (v) { return Math.abs(Number((v.category || {}).point) || 0); };
        var vioCounted = function (v) { return POINTED.indexOf(v.status) > -1; };

        /* ---- prestasi (relasi achievements + category.achievementSeverity) ---- */
        var achPoint = function (a) { return Math.abs(Number((a.category || {}).point) || 0); };
        var achCounted = function (a) { return ACH_POINTED.indexOf(a.status) > -1; };

        // withDocs = true -> sertakan link bukti prestasi (dipakai di tab Catatan Prestasi)
        function achievementCard(a, withDocs) {
            var c = a.category || {}, sev = c.achievement_severity || {}, counted = achCounted(a);
            var evidence = a.evidence_path
                ? '<div class="sd-docs"><div class="sd-doc"><span class="sd-doc-main"><i class="fa fa-paperclip"></i>Bukti Prestasi</span>' +
                  '<span class="sd-doc-end"><a class="sd-link" target="_blank" rel="noopener" href="{{ asset("storage") }}/' + esc(a.evidence_path) + '"><i class="fa fa-external-link-alt mr-1"></i>Lihat Bukti</a></span></div></div>'
                : '';

            return '<div class="sd-rec"><div class="sd-rec-top"><div class="sd-rec-title">' + val(c.name) +
                (blank(sev.name) ? '' : ' <span class="sd-pill sd-pill-info" style="margin-left:6px">' + esc(sev.name) + '</span>') + '</div>' +
                '<span class="sd-pts sd-pts-pos"' + (counted ? '' : ' style="background:#9ca3af"') + '>' + (counted ? '+' : '') + achPoint(a) + ' Poin</span></div>' +
                '<div class="sd-rec-desc">' + val(a.description) + '</div>' +
                '<div class="sd-rec-foot"><span>' + shortDate(a.occurred_at) + '</span>' +
                '<span>Status: ' + esc(ACH_STATUS[a.status] || a.status || '-') + '</span></div>' +
                (withDocs ? evidence : '') + '</div>';
        }

        /* ---- history point (edu_student_point_transactions) ---- */
        var dateTime = function (v) {
            if (!v) { return dash; }
            var d = toDate(v);
            return isNaN(d) ? esc(v) : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        };

        function historyCard(h) {
            h = h || {};
            var sm = h.summary || {}, items = h.items || [];
            var note = '<div class="sd-hist-tags">' +
                '<span class="sd-tag" style="background:#86efac;color:#065f46">+' + (sm.reward || 0) + ' Prestasi</span>' +
                '<span class="sd-tag" style="background:#fecdd3;color:#9f1239">-' + (sm.violation || 0) + ' Pelanggaran</span>' +
                '<span class="sd-tag" style="background:#e0e7ff;color:#3730a3">Net ' + ((sm.net || 0) > 0 ? '+' : '') + (sm.net || 0) + '</span></div>';

            if (!items.length) { return card('fa-history', 'History Point', note, empty); }

            var rows = items.map(function (t) {
                var pos = t.points_delta > 0;
                var period = [t.academic_year, t.semester, t.class].filter(function (x) { return !blank(x); }).map(esc).join(' &middot; ') || dash;
                var desc = blank(t.description) ? '' : '<span class="sd-hist-sub">' + esc(t.description) + '</span>';
                return '<tr><td style="white-space:nowrap">' + dateTime(t.occurred_at) + '</td>' +
                    '<td><span class="sd-src">' + esc(t.source_label) + '</span></td>' +
                    '<td>' + val(t.title) + desc + '</td>' +
                    '<td>' + period + '</td>' +
                    '<td class="sd-hist-pts ' + (pos ? 'sd-hist-pos' : 'sd-hist-neg') + '" style="text-align:right">' + (pos ? '+' : '') + esc(t.points_delta) + '</td></tr>';
            }).join('');

            return card('fa-history', 'History Point', note,
                '<div class="sd-table-wrap"><table class="sd-table"><thead><tr><th>Waktu</th><th>Sumber</th><th>Keterangan</th><th>Periode</th><th style="text-align:right">Poin</th></tr></thead><tbody>' + rows + '</tbody></table></div>' +
                historyPager(h.pagination));
        }

        /* ---- pagination History Point (server-side) ---- */
        var histPer = 10;   // baris per halaman, dipertahankan selama modal terbuka
        var histReq = 0;    // penanda request terbaru, respons lama diabaikan

        function pageList(cur, last) {
            var out = [], add = function (x) { out.push(x); };
            for (var p = 1; p <= last; p++) {
                if (p === 1 || p === last || Math.abs(p - cur) <= 1) { add(p); }
                else if (out[out.length - 1] !== '...') { add('...'); }
            }
            return out;
        }

        function historyPager(pg) {
            if (!pg || !pg.total) { return ''; }
            var cur = pg.page, last = pg.last_page;
            var perSel = '<select class="sd-sel p-1" data-sd-role="hist-per" title="Baris per halaman">' +
                [10, 25, 50, 100].map(function (n) { return '<option value="' + n + '"' + (n === pg.per_page ? ' selected' : '') + '>' + n + ' / hal</option>'; }).join('') + '</select>';
            var btns = '<button type="button" class="sd-pg" data-sd-hist-page="' + (cur - 1) + '"' + (cur <= 1 ? ' disabled' : '') + '><i class="fa fa-chevron-left"></i></button>' +
                pageList(cur, last).map(function (p) {
                    return p === '...' ? '<span class="sd-pg-gap">&hellip;</span>'
                        : '<button type="button" class="sd-pg' + (p === cur ? ' active' : '') + '" data-sd-hist-page="' + p + '">' + p + '</button>';
                }).join('') +
                '<button type="button" class="sd-pg" data-sd-hist-page="' + (cur + 1) + '"' + (cur >= last ? ' disabled' : '') + '><i class="fa fa-chevron-right"></i></button>';
            return '<div class="sd-pager"><div>Menampilkan ' + pg.from + '&ndash;' + pg.to + ' dari ' + pg.total + ' transaksi</div>' +
                '<div class="sd-pager-ctrl">' + perSel + btns + '</div></div>';
        }

        // ambil 1 halaman History Point saja; filter tahun akademik/semester/kelas mengikuti dropdown di header modal
        function loadHistory(page, per) {
            var $pane = $('#sd-pane-history');
            if (!$pane.length || !sdState.id) { return; }
            histPer = per || histPer;
            var token = ++histReq;
            $pane.addClass('sd-hist-loading');

            $.getJSON('{{ route('std.student') }}/' + sdState.id + '/edit',
                $.extend({}, sdParams(), { only: 'history', history_page: page, history_per_page: histPer }))
                .done(function (h) {
                    if (token !== histReq) { return; }
                    $pane.html(historyCard(h));
                })
                .fail(function () {
                    if (token !== histReq) { return; }
                    $pane.prepend('<div class="sd-kartu-msg">Gagal memuat history point.</div>');
                })
                .always(function () { if (token === histReq) { $pane.removeClass('sd-hist-loading'); } });
        }

        /* ---- card 2 header: kartu siswa (preview depan/belakang + download) ---- */
        var URL_CARD_PREVIEW = '{{ route("std.student.card.preview", ["id" => "__ID__"]) }}';
        var cardReq = 0;   // penanda request terbaru, respons lama diabaikan

        function cardPanel(id) {
            return '<div class="sd-card sd-kartu" data-student="' + esc(id) + '">' +
                '<div class="sd-card-head"><div class="sd-card-title"><i class="fa fa-id-card"></i>Kartu Siswa</div>' +
                    '</div>' +
                '<div data-sd-role="body"><div class="sd-empty">Memuat kartu...</div></div>' +
                '<div class="sd-kartu-msg" data-sd-role="msg"></div>' +
            '</div>';
        }

        // perkecil iframe (ukuran asli kartu dalam mm) agar pas dengan lebar card
        function fitCards(wrap) {
            wrap.find('.sd-kartu-frame').each(function () {
                var $if = $(this).find('.sd-kartu-if');
                if (!$if.length || !$if[0].offsetWidth) { return; }
                $if.css('transform', 'scale(' + ($(this).width() / $if[0].offsetWidth) + ')');
            });
        }

        function cardSide(label, html, d) {
            var $side = $('<div>').append($('<div class="sd-kartu-cap">').text(label));
            if (!html) { return $side.append('<div class="sd-empty">Tidak ada desain.</div>'); }
            var $if = $('<iframe class="sd-kartu-if" scrolling="no" sandbox="">').attr({ srcdoc: html, title: 'Kartu ' + label })
                .css({ width: d.width_mm + 'mm', height: d.height_mm + 'mm' });
            return $side.append($('<div class="sd-kartu-frame">').append($if));
        }

        function loadCard(wrap, id, templateId) {
            var $k = wrap.find('.sd-kartu'), $body = $k.find('[data-sd-role="body"]'),
                $dl = $k.find('[data-sd-role="download"]'), $tpl = $k.find('[data-sd-role="template"]'),
                token = ++cardReq;

            $dl.prop('disabled', true);
            $k.find('[data-sd-role="msg"]').empty();
            $body.html('<div class="sd-empty">Memuat kartu...</div>');

            $.getJSON(linkTo(URL_CARD_PREVIEW, id), templateId ? { template_id: templateId } : {})
                .done(function (res) {
                    if (token !== cardReq) { return; }
                    var d = res.data || {};

                    $tpl.empty();
                    (d.templates || []).forEach(function (t) { $tpl.append($('<option>').val(t.id).text(t.name)); });
                    $tpl.val(d.template_id).toggle((d.templates || []).length > 1);
                    $k.data('template', d.template_id);

                    $body.empty().append($('<div class="sd-kartu-grid">')
                        .append(cardSide('', d.front, d)).append(cardSide('', d.back, d)));
                    fitCards(wrap);
                    setTimeout(function () { fitCards(wrap); }, 350);   // modal bisa masih animasi saat data tiba
                    $dl.prop('disabled', !(d.front || d.back));
                })
                .fail(function (xhr) {
                    if (token !== cardReq) { return; }
                    var m = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memuat kartu siswa.';
                    $body.html('<div class="sd-empty">' + esc(m) + '</div>');
                });
        }

        // unduh kartu 1 siswa lewat endpoint yang sama dengan menu Cetak Kartu Siswa
        function downloadCard(wrap) {
            var $k = wrap.find('.sd-kartu'), $btn = $k.find('[data-sd-role="download"]'), $msg = $k.find('[data-sd-role="msg"]'),
                fileType = $k.find('[data-sd-role="filetype"]').val(), templateId = $k.data('template');
            if (!templateId || $btn.prop('disabled')) { return; }

            var body = new URLSearchParams();
            body.append('student_ids[]', $k.data('student'));
            body.append('template_id', templateId);
            body.append('file_type', fileType);
            if (fileType === 'pdf') { body.append('paper_type', 'CR80'); }   // 1 kartu per halaman, ukuran asli kartu

            var label = $btn.find('span');
            $btn.prop('disabled', true); label.text('Memproses...'); $msg.empty();

            fetch('{{ route("std.student.card.print") }}', {
                method: 'POST', cache: 'no-store',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: body
            }).then(function (res) {
                var type = res.headers.get('Content-Type') || '';
                if (res.ok && type.indexOf('application/json') === -1) {
                    var m = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(res.headers.get('Content-Disposition') || '');
                    var name = m ? decodeURIComponent(m[1]) : (fileType === 'pdf' ? 'kartu-siswa.pdf' : 'kartu-siswa.zip');
                    return res.blob().then(function (blob) {
                        var url = URL.createObjectURL(blob), a = document.createElement('a');
                        a.href = url; a.download = name; document.body.appendChild(a); a.click(); document.body.removeChild(a);
                        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
                    });
                }
                return res.json().then(function (json) {
                    var msg = json.message || 'Terjadi kesalahan saat membuat kartu siswa';
                    if (res.status === 422 && json.errors) { msg = Object.values(json.errors)[0][0]; }
                    throw new Error(msg);
                });
            }).catch(function (err) {
                $msg.text((err && err.name !== 'SyntaxError' && err.message) || 'Terjadi kesalahan saat membuat kartu siswa');
            }).then(function () {
                $btn.prop('disabled', false); label.text('Download');
            });
        }

        /* ---- link berita acara & surat peringatan ---- */
        var URL_MINUTE = '{{ route("edu.student-violation.minute", ["id" => "__ID__"]) }}';   // cetak berita acara (id = id berita acara)
        var URL_SP     = '{{ route("edu.student-sp-letter.letter", ["id" => "__ID__"]) }}';   // cetak surat peringatan (id = id surat)

        var linkTo = function (tpl, id) { return tpl.replace('__ID__', encodeURIComponent(id)); };
        var printLink = function (href) {
            return '<a class="sd-link" target="_blank" rel="noopener" href="' + esc(href) + '"><i class="fa fa-print mr-1"></i>Cetak</a>';
        };

        // link berita acara terbaru milik pelanggaran (relasi counselingMinutesLatest); kosong bila belum ada
        function minuteLink(v) {
            var m = v.counseling_minutes_latest;
            if (!m) { return ''; }
            var href = linkTo(URL_MINUTE, m.id);
            return '<div class="sd-docs"><div class="sd-doc"><span class="sd-doc-main"><i class="fa fa-file-alt"></i>Berita Acara: ' +
                '<a class="sd-link" target="_blank" rel="noopener" href="' + esc(href) + '">' + (blank(m.document_number) ? '#' + esc(m.id) : esc(m.document_number)) + '</a></span>' +
                '<span class="sd-doc-end">' + printLink(href) + '</span></div></div>';
        }

        // withDocs = true -> sertakan daftar link berita acara (dipakai di tab Catatan Pelanggaran)
        function violationCard(v, withDocs) {
            var c = v.category || {}, counted = vioCounted(v);
            return '<div class="sd-rec"><div class="sd-rec-top"><div class="sd-rec-title">' + val(c.name) + '</div>' +
                '<span class="sd-pts sd-pts-neg"' + (counted ? '' : ' style="background:#9ca3af"') + '>' + (counted ? '-' : '') + vioPoint(v) + ' Poin</span></div>' +
                '<div class="sd-rec-desc">' + val(v.description) + '</div>' +
                '<div class="sd-rec-foot"><span>' + shortDate(v.occurred_at) + '</span>' +
                '<span>Status: ' + esc(VIO_STATUS[v.status] || v.status || '-') + '</span></div>' +
                (withDocs ? minuteLink(v) : '') + '</div>';
        }

        /* ---- surat peringatan (relasi spLetters + spRule): nomor surat, keterangan SP, link cetak ---- */
        function spLetterRow(l) {
            var r = l.sp_rule || {};
            var rule = [r.code, r.name].filter(function (x) { return !blank(x); }).map(esc).join(' - ');
            return '<div class="sd-doc"><span class="sd-doc-main"><i class="fa fa-envelope"></i>' +
                '<a class="sd-link" target="_blank" rel="noopener" href="' + esc(linkTo(URL_SP, l.id)) + '">' + (blank(l.letter_number) ? 'Surat Peringatan #' + esc(l.id) : esc(l.letter_number)) + '</a></span>' +
                '<span class="sd-doc-meta">' + (rule || '-') + '</span>' +
                '<span class="sd-doc-end">' + printLink(linkTo(URL_SP, l.id)) + '</span></div>';
        }

        // info SP di card header (SP1, SP2, ...). Draft belum diterbitkan sehingga tidak dihitung; yang dicabut dicoret.
        // Klik badge -> pindah ke tab Catatan Pelanggaran (detail ada di sana).
        function spBadges(list) {
            var issued = (list || []).filter(function (l) { return l.status !== 'draft'; }).sort(function (a, b) {
                return String(a.issued_at || '').localeCompare(String(b.issued_at || '')) || (a.id - b.id);
            });
            if (!issued.length) { return ''; }
            var pills = issued.map(function (l) {
                var r = l.sp_rule || {};
                var name = !blank(r.code) ? r.code : (!blank(r.sp_level) ? 'SP' + r.sp_level : 'SP');
                var tip = [l.letter_number, r.name, l.status === 'revoked' ? 'Dicabut' : ''].filter(function (x) { return !blank(x); }).join(' - ');
                return '<button type="button" class="sd-sp-pill' + (l.status === 'revoked' ? ' sd-sp-revoked' : '') + '" data-sd-goto="pelanggaran" title="' + esc(tip) + '">' + esc(name) + '</button>';
            });
            return '<div style="margin-top:6px"><b>Surat Peringatan:</b> <span style="display:inline-flex;flex-wrap:wrap;gap:6px;vertical-align:middle">' + pills.join('') + '</span></div>';
        }

        // hanya tampil bila siswa memiliki surat peringatan
        function spLettersCard(list) {
            if (!list || !list.length) { return ''; }
            return card('fa-envelope', 'Surat Peringatan',
                '<span class="sd-tag" style="background:#fde68a;color:#92400e">' + list.length + ' Surat</span>',
                list.map(function (l) { return spLetterRow(l); }).join(''));
        }

        function tile(icon, icoStyle, label, valueHtml) {
            return '<div class="sd-tile"><div class="sd-tile-ico" style="background:' + icoStyle.bg + ';color:' + icoStyle.color + '"><i class="fa ' + icon + '"></i></div>' +
                '<div style="min-width:0"><div class="sd-tile-label">' + label + '</div><div class="sd-tile-val">' + valueHtml + '</div></div></div>';
        }

        function stat(label, valueHtml, unit, ico, icoStyle, foot) {
            return '<div class="sd-stat"><div class="sd-stat-top"><div><div class="sd-stat-label">' + label + '</div>' +
                '<div class="sd-stat-value" style="color:' + icoStyle.color + '">' + valueHtml + '<small>' + unit + '</small></div></div>' +
                '<div class="sd-stat-ico" style="background:' + icoStyle.bg + ';color:' + icoStyle.color + '"><i class="fa ' + ico + '"></i></div></div>' + foot + '</div>';
        }

        // susun tab: [{ id, icon, title, badge, content }]
        function tabs(list) {
            var nav = '<div class="sd-nav">', pane = '';
            list.forEach(function (t, i) {
                var active = i === 0 ? ' active' : '';
                nav += '<button type="button" class="sd-tab' + active + '" data-sd-target="sd-pane-' + t.id + '"><i class="fa ' + t.icon + '"></i>' + t.title + (t.badge || '') + '</button>';
                pane += '<div id="sd-pane-' + t.id + '" class="sd-pane' + active + '">' + t.content + '</div>';
            });
            return nav + '</div>' + pane;
        }

        function goTab(wrap, id) {
            wrap.find('.sd-tab').removeClass('active');
            wrap.find('.sd-pane').removeClass('active');
            wrap.find('[data-sd-target="sd-pane-' + id + '"]').addClass('active');
            wrap.find('#sd-pane-' + id).addClass('active');
        }

        $(document).off('click.sd').on('click.sd', '.sd-tab', function () {
            goTab($(this).closest('.sd'), String($(this).data('sd-target')).replace('sd-pane-', ''));
        }).on('click.sd', '[data-sd-goto]', function () {
            goTab($(this).closest('.sd'), $(this).data('sd-goto'));
        }).on('click.sd', '[data-sd-role="download"]', function () {
            downloadCard($(this).closest('.sd'));
        }).on('click.sd', '[data-sd-hist-page]', function () {
            if ($(this).prop('disabled') || $(this).hasClass('active')) { return; }
            loadHistory(Number($(this).data('sd-hist-page')));
        });

        $(document).off('change.sd').on('change.sd', '[data-sd-role="template"]', function () {
            var $wrap = $(this).closest('.sd');
            loadCard($wrap, $wrap.find('.sd-kartu').data('student'), $(this).val());
        }).on('change.sd', '[data-sd-role="hist-per"]', function () {
            loadHistory(1, Number($(this).val()));
        });

        $(window).off('resize.sd').on('resize.sd', function () { fitCards($('#show-body .sd')); });

        function openEdit(id) {
            try { tailwind.Modal.getOrCreateInstance(document.querySelector('#show-confirmation-modal')).hide(); } catch (e) {}
            setTimeout(function () {
                if (typeof editData === 'function') { editData(id); }
                try { tailwind.Modal.getOrCreateInstance(document.querySelector('#edit-confirmation-modal')).show(); } catch (e) {}
            }, 300);
        }

        function action(name, id) {
            var fn = window.StudentDetailActions[name];
            if (typeof fn === 'function') { fn(id); } else { alert('Fitur ini belum tersedia.'); }
        }

        // teks filter aktif (tahun akademik, semester, kelas) dari pilihan di header modal
        function filterLabels(df) {
            if (!df) { return []; }
            var out = [];
            [['academic_year_id', 'academic_years', 'Tahun Akademik'], ['semester_id', 'semesters', 'Semester'], ['class_id', 'classes', 'Kelas']].forEach(function (g) {
                var ids = (df.selected[g[0]] || []).map(Number);
                var names = (df.options[g[1]] || []).filter(function (o) { return ids.indexOf(Number(o.id)) > -1; }).map(function (o) { return o.name; });
                if (names.length) { out.push(g[2] + ' ' + names.join(', ')); }
            });
            return out;
        }

        function render(s) {
            
            var addr = by(s.addresses, 'address_type'), par = by(s.parents, 'relationship');
            var edu = first(s.educations), reg = first(s.registrations), mea = first(s.measurements),
                tra = first(s.transportations), ast = first(s.assistances);
            var enr = (s.enrollments || []).filter(function (e) { return e.is_current; })[0] || first(s.enrollments);
            var bank = (s.bank_accounts || []).filter(function (b) { return b.is_primary; })[0] || first(s.bank_accounts);
            var avatar = s.avatar_url || '{{ asset("storage/avatar/user.png") }}';
            var dateCol = { 'Aktif': 'actived_at', 'Non Aktif': 'inactived_at', 'Mutasi': 'mutated_at', 'Lulus': 'graduated_at' };
            var sk = statusKey(s.status);
            var kelas = s.class_room_latest ? esc(s.class_room_latest.class.name) : val(s.current_classroom);
            var jurusan = s.jurusan ? val(s.jurusan.nama_jurusan) + (s.jurusan.kode_jurusan ? ' (' + esc(s.jurusan.kode_jurusan) + ')' : '') : dash;
            var tahunAjaran = enr ? (enr.academic_year ? (enr.academic_year.name || enr.academic_year_id) : enr.academic_year_id) : null;

            var vio = s.violations || [];
            var ach = s.achievements || [];
            // total poin: mengikuti filter daftar siswa (tahun akademik / semester / kelas); tanpa filter = rekap terbaru
            var lp = s.point_summary || s.latest_point || {};
            var vioPts = Number(lp.violation_points) || 0;      // poin pelanggaran
            var achPts = Number(lp.reward_points) || 0;         // poin prestasi
            var hist = s.point_history || { summary: {}, items: [] };
            var filterText = filterLabels(s.detail_filter);
            var net = achPts - vioPts;
            var pct = (vioPts + achPts) > 0 ? Math.round(achPts / (vioPts + achPts) * 100) : 0;
            var grade = net >= 60 ? ['Sangat Terpuji', 'A'] : net >= 30 ? ['Terpuji', 'B'] : net >= 0 ? ['Cukup', 'C'] : ['Perlu Pembinaan', 'D'];

            /* ================= HEADER ================= */
            var html = '<div class="sd"><div class="sd-head">' +
                '<div class="sd-card"><div class="sd-card-head"><div class="sd-card-title"><i class="fa fa-user"></i>Info Siswa</div></div>' +
                '<div class="sd-prof">' +
                    '<div class="sd-prof-photo"><div class="sd-photo-img"><img width="100%" alt="Avatar" src="' + esc(avatar) + '"></div>' +
                        '<span class="sd-photo-badge sd-badge-' + sk + '">' + val(s.status) + '</span></div>' +
                    '<div class="sd-prof-body">' +
                        '<div class="sd-stat-label">Nama Siswa</div>' +
                        '<div class="sd-prof-name">' + val(s.name) + '</div>' +
                        '<div class="sd-prof-grid">' +
                            tile('fa-id-badge', { bg: '#e0e7ff', color: '#243a8a' }, 'NISN', val(s.nisn)) +
                            tile('fa-hashtag', { bg: '#dcfce7', color: '#0b6b4b' }, 'NIS', val(s.nipd)) +
                            tile('fa-chalkboard', { bg: '#fef3c7', color: '#92400e' }, 'Kelas', kelas) +
                            tile('fa-calendar-alt', { bg: '#dbeafe', color: '#1e40af' }, 'Tahun', val(tahunAjaran)) +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '</div>' +
                cardPanel(s.id) +
                '</div>';

            /* ================= STATISTIK ================= */
            html += '<div class="sd-stats">' +
                stat('Pelanggaran Disiplin', vioPts, 'Poin', 'fa-exclamation-triangle', { color: '#7f1034', bg: '#fecdd3' },
                    '<div class="sd-stat-foot"><span class="sd-tag" style="background:#fecdd3;color:#9f1239"><i class="fa fa-flag"></i>' + vio.length + ' Catatan</span><span>Batas SP1: ' + SP1_LIMIT + ' Poin</span></div>') +
                stat('Prestasi &amp; Penghargaan', '+' + achPts, 'Poin', 'fa-trophy', { color: '#0b6b4b', bg: '#86efac' },
                    '<div class="sd-stat-foot"><span class="sd-tag" style="background:#86efac;color:#065f46"><i class="fa fa-check-circle"></i>' + ach.length + ' Rekam Prestasi</span><span>Predikat: -</span></div>') +
                stat('Net Skor Kedisiplinan', (net > 0 ? '+' : '') + net, 'Poin Net', 'fa-chart-line', { color: '#243a8a', bg: '#e0e7ff' },
                    '<div class="sd-bar"><span style="width:' + pct + '%"></span></div>' +
                    '<div class="sd-stat-foot"><span style="color:#243a8a;font-weight:600">' + grade[0] + ' (Grade ' + grade[1] + ')</span></div>') +
                '</div>';

            if (filterText.length) {
                html += '<div class="sd-filter-note"><i class="fa fa-filter"></i><span>Poin, catatan pelanggaran, catatan prestasi &amp; history point ditampilkan untuk: <b>' +
                    filterText.map(esc).join(' &middot; ') + '</b></span></div>';
            }

            /* ================= TAB 1: BIODATA (std_students) ================= */
            var identitas = card('fa-id-card', 'Informasi Identitas Diri', '', fields(
                f('Nama Lengkap', val(s.name)) + f('Kelas', kelas) + f('Jurusan', jurusan) + f('Jenis Kelamin', gender(s.gender)) +
                f('NISN', val(s.nisn)) + f('NIK', val(s.nik)) + f('NIPD / NIS', val(s.nipd)) +
                f('No. Pendaftaran', val(s.registration_number)) + f('No. Kartu Keluarga', val(s.family_card_number)) + f('No. Akta Kelahiran', val(s.birth_certificate_number)) +
                f('Tempat Lahir', val(s.birth_place)) + f('Tanggal Lahir', s.birth_date ? date(s.birth_date) + esc(age(s.birth_date)) : dash) + f('Agama', val(s.religion)) +
                f('Kebutuhan Khusus', val(s.special_needs)) + f('Anak ke-', val(s.birth_order)) + f('Jumlah Saudara', val(s.siblings_count)) +
                f('Keterangan Saudara', val(s.siblings_description)) + f('Status Siswa', val(s.status)) + f('Tanggal ' + esc(s.status || 'Status'), date(s[dateCol[s.status]])) +
                f('Catatan', val(s.notes), true), true));

            var kontak = card('fa-address-book', 'Kontak', '', fields(
                f('Email', s.email ? '<a class="sd-link" href="mailto:' + esc(s.email) + '">' + esc(s.email) + '</a>' : dash) +
                f('No. Telepon', val(s.phone)) +
                f('No. HP / WA', val(s.mobile) + (s.mobile ? '<span class="sd-wa">WA Aktif</span>' : '')), true));

            var sideVio = card('fa-gavel', 'Pelanggaran Terbaru',
                '<span class="sd-tag" style="background:#fecdd3;color:#9f1239">' + vioPts + ' Poin</span>',
                (vio.length ? vio.slice(0, 2).map(function (v) { return violationCard(v, false); }).join('') +
                    '<button type="button" class="sd-more" data-sd-goto="pelanggaran">Lihat Seluruh Catatan Pelanggaran (' + vio.length + ') <i class="fa fa-arrow-right ml-1"></i></button>' : empty));

            var sideAch = card('fa-trophy', 'Prestasi Terbaru',
                '<span class="sd-tag" style="background:#86efac;color:#065f46">+' + achPts + ' Poin</span>',
                (ach.length ? ach.slice(0, 2).map(function (a) { return achievementCard(a, false); }).join('') +
                    '<button type="button" class="sd-more" data-sd-goto="prestasi">Lihat Seluruh Catatan Prestasi (' + ach.length + ') <i class="fa fa-arrow-right ml-1"></i></button>' : empty));

            var logs = [
                { time: s.updated_at, text: 'Data siswa diperbarui', dot: '#0b6b4b' },
                { time: s.created_at, text: 'Data siswa dibuat', dot: '#243a8a' }
            ];
            var sideLog = card('fa-history', 'Log Aktivitas Terbaru', '', '<div class="sd-log">' + logs.filter(function (l) { return l.time; }).map(function (l) {
                var d = toDate(l.time);
                var t = !isNaN(d) ? d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
                return '<div class="sd-log-item" style="--dot:' + l.dot + '"><div class="sd-log-time">' + esc(t) + '</div><div class="sd-log-text">' + val(l.text) + '</div></div>';
            }).join('') + '</div>');

            var list = [];

            list.push({ id: 'biodata', icon: 'fa-user', title: 'Biodata',
                content: '<div class="sd-cols"><div>' + identitas + kontak + '</div><div>' + sideVio + sideAch + sideLog + '</div></div>' });

            /* ================= TAB 2: CATATAN PELANGGARAN (edu_student_violations) ================= */
            list.push({ id: 'pelanggaran', icon: 'fa-exclamation-triangle', title: 'Catatan Pelanggaran',
                badge: ' <span class="sd-count sd-count-neg">' + vio.length + '</span>',
                content: spLettersCard(s.sp_letters) +
                    card('fa-gavel', 'Catatan Pelanggaran', '<span class="sd-tag" style="background:#fecdd3;color:#9f1239">Total: ' + vioPts + ' Poin</span>',
                        vio.length ? vio.map(function (v) { return violationCard(v, true); }).join('') : empty) });

            /* ================= TAB: CATATAN PRESTASI (edu_student_achievements) ================= */
            list.push({ id: 'prestasi', icon: 'fa-trophy', title: 'Catatan Prestasi',
                badge: ' <span class="sd-count sd-count-pos">' + ach.length + '</span>',
                content: card('fa-trophy', 'Catatan Prestasi', '<span class="sd-tag" style="background:#86efac;color:#065f46">Total: +' + achPts + ' Poin</span>',
                    ach.length ? ach.map(function (a) { return achievementCard(a, true); }).join('') : empty) });

            /* ================= TAB: HISTORY POINT (edu_student_point_transactions) ================= */
            list.push({ id: 'history', icon: 'fa-history', title: 'History Point',
                badge: ' <span class="sd-count sd-count-info">' + (hist.summary.total || 0) + '</span>',
                content: historyCard(hist) });

            /* ================= TAB 2: ALAMAT (std_student_addresses) ================= */
            list.push({ id: 'alamat', icon: 'fa-map-marker-alt', title: 'Alamat',
                content: card('fa-map-marker-alt', 'Alamat', '',
                    sub('Alamat Tempat Tinggal (Domisili)') + address(addr.domicile) +
                    sub('Alamat Sesuai Pendaftaran / KK') + address(addr.registration)) });

            /* ================= TAB 3: ORANG TUA / WALI (std_student_parents) ================= */
            list.push({ id: 'ortu', icon: 'fa-users', title: 'Orang Tua / Wali',
                content: card('fa-users', 'Orang Tua / Wali', '',
                    sub('Ayah Kandung') + parent(par.father) + sub('Ibu Kandung') + parent(par.mother) + sub('Wali') + parent(par.guardian)) });

            /* ================= TAB 4: PENDIDIKAN (std_student_educations + akademik) ================= */
            list.push({ id: 'pendidikan', icon: 'fa-school', title: 'Pendidikan',
                content: card('fa-school', 'Pendidikan', '',
                    sub('Sekolah Asal') +
                    (edu ? fields(f('Nama Sekolah Asal', val(edu.school_name)) + f('Jenjang', val(edu.education_level)) + f('Tahun Lulus', val(edu.graduation_year)) +
                        f('Alamat Sekolah Asal', val(edu.school_address), true) + f('Catatan', val(edu.notes), true), true) : empty) +
                    sub('Data Akademik') +
                    fields(f('No. SKHUN', val(s.skhun_number)) + f('No. Peserta Ujian', val(s.exam_participant_number)) + f('No. Ijazah', val(s.diploma_number)), true)) });

            /* ================= TAB 5: ROMBEL & PENDAFTARAN (enrollments + registrations) ================= */
            list.push({ id: 'rombel', icon: 'fa-clipboard-list', title: 'Rombel &amp; Pendaftaran',
                content: card('fa-clipboard-list', 'Rombel &amp; Pendaftaran', '',
                    sub('Rombel Saat Ini') +
                    (enr ? fields(f('Tahun Ajaran', val(tahunAjaran)) + f('Rombel', val(kelas)) + f('Status Rombel', val(enr.status)) +
                        f('Tanggal Masuk', date(enr.enrolled_at)) + f('Tanggal Selesai', date(enr.ended_at)) + f('Catatan', val(enr.notes), true), true) : empty) +
                    sub('Pendaftaran') +
                    (reg ? fields(f('Tanggal Pendaftaran', date(reg.registration_date)) + f('Panitia', val(reg.committee)) +
                        f('Pilihan Jurusan 1', val(reg.major_choice_1)) + f('Pilihan Jurusan 2', val(reg.major_choice_2)) + f('Catatan', val(reg.notes), true), true) : empty)) });

            /* ================= TAB 6: FISIK & TRANSPORTASI (measurements + transportations) ================= */
            list.push({ id: 'fisik', icon: 'fa-ruler', title: 'Fisik &amp; Transportasi',
                content: card('fa-ruler', 'Fisik &amp; Transportasi', '',
                    sub('Pengukuran') +
                    (mea ? fields(f('Tinggi Badan', withUnit(mea.height_cm, 'cm')) + f('Berat Badan', withUnit(mea.weight_kg, 'kg')) +
                        f('Lingkar Kepala', withUnit(mea.head_circumference_cm, 'cm')) + f('Tanggal Pengukuran', date(mea.measurement_date)) +
                        f('Catatan', val(mea.notes), true), true) : empty) +
                    sub('Tempat Tinggal &amp; Transportasi') +
                    (tra ? fields(f('Tinggal Bersama', val(tra.living_arrangement)) + f('Alat Transportasi', val(tra.transportation)) +
                        f('Jarak ke Sekolah', withUnit(tra.distance_to_school_km, 'km')) + f('Waktu Tempuh', val(tra.travel_time)) +
                        f('Catatan', val(tra.notes), true), true) : empty) +
                    sub('Koordinat Lokasi Siswa') +
                    fields(f('Latitude', val(s.latitude)) + f('Longitude', val(s.longitude)), true)) });

            /* ================= TAB 7: BANTUAN & BANK (assistances + bank_accounts) ================= */
            list.push({ id: 'bantuan', icon: 'fa-hand-holding-heart', title: 'Bantuan &amp; Bank',
                content: card('fa-hand-holding-heart', 'Bantuan &amp; Bank', '',
                    sub('Bantuan') +
                    (ast ? fields(f('Penerima KPS', yn(ast.is_kps_recipient)) + f('No. KPS', val(ast.kps_number)) + f('No. KKS', val(ast.kks_number)) +
                        f('Penerima KIP', yn(ast.is_kip_recipient)) + f('No. KIP', val(ast.kip_number)) + f('Nama di KIP', val(ast.kip_name)) +
                        f('Layak PIP', yn(ast.is_pip_eligible)) + f('Alasan Layak PIP', val(ast.pip_eligibility_reason)) +
                        f('Catatan', val(ast.notes), true), true) : empty) +
                    sub('Rekening Bank') +
                    (bank ? fields(f('Nama Bank', val(bank.bank_name)) + f('No. Rekening', val(bank.account_number)) + f('Atas Nama', val(bank.account_holder)) +
                        f('Catatan', val(bank.notes), true), true) : empty)) });

            /* ================= TAB 8: ASRAMA (std_student_boardings) ================= */
            var brdRows = s.boardings || [];
            var brd = brdRows.filter(function (b) { return b.status === 'Aktif'; })[0] || first(brdRows);
            list.push({ id: 'asrama', icon: 'fa-home', title: 'Asrama',
                content: card('fa-home', 'Asrama', '',
                    sub('Asrama Saat Ini') +
                    (brdRows.length ? fields(f('Asrama', val(brd.boarding && brd.boarding.name)) + f('Jenis', val(brd.boarding && brd.boarding.type)) + f('Kamar', val(brd.room)) +
                        f('Status', val(brd.status)) + f('Tanggal Masuk', date(brd.entered_at)) + f('Tanggal Keluar', date(brd.exited_at)) +
                        f('Catatan', val(brd.notes), true), true) : empty) +
                    sub('Riwayat Asrama') + boardingHistory(brdRows)) });

            /* ================= TAB 9: DOKUMEN (std_student_documents) ================= */
            list.push({ id: 'dokumen', icon: 'fa-file-alt', title: 'Dokumen',
                content: card('fa-file-alt', 'Dokumen', '', documents(s.documents)) });

            return html + tabs(list) + '</div>';
        }

        // dipanggil setelah HTML detail masuk ke DOM: muat preview kartu siswa (card 2)
        function afterRender(id) { loadCard($('#show-body .sd'), id); }

        return { render: render, afterRender: afterRender, edit: openEdit, action: action, histPer: function () { return histPer; } };
    })();
    </script>