@once
<style>
  /* ===== Form Tambah / Edit Presensi Otomatis (prefix aaf-) ===== */
  .aaf-head { display: flex; align-items: center; gap: 14px; padding-bottom: 16px; margin-bottom: 18px; border-bottom: 1px solid rgba(148,163,184,.25); }
  .aaf-head-ico { width: 46px; height: 46px; flex: none; display: flex; align-items: center; justify-content: center; border-radius: 14px; color: #fff; font-size: 18px; background: linear-gradient(135deg, #f59e0b, #ea580c); box-shadow: 0 6px 14px rgba(234,88,12,.25); }
  .aaf-head h2 { margin: 0; font-size: 17px; font-weight: 700; line-height: 1.25; }
  .aaf-head p { margin: 2px 0 0; font-size: 12.5px; color: #64748b; }

  .aaf-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
  @media (min-width: 1024px) { .aaf-grid { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 20px; } .modal .modal-dialog.modal-xl{width: 1200px !important} }
  .aaf-sec { border: 1px solid rgba(148,163,184,.3); border-radius: 14px; padding: 16px; }
  .aaf-sec + .aaf-sec { margin-top: 14px; }
  .aaf-sec-title { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-size: 11.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
  .aaf-sec-title i { color: #f59e0b; }
  .aaf-sec .form-label { font-size: 12.5px; font-weight: 600; }
  .aaf-opt { font-weight: 400; font-size: 11.5px; color: #94a3b8; }

  /* pilihan status presensi: kartu radio berwarna */
  .aaf-status { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .aaf-status label { position: relative; margin: 0; cursor: pointer; }
  .aaf-status input { position: absolute; opacity: 0; pointer-events: none; }
  .aaf-status-card { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1.5px solid rgba(148,163,184,.35); border-radius: 12px; transition: border-color .15s, background .15s, box-shadow .15s; }
  .aaf-status-ico { width: 30px; height: 30px; flex: none; display: flex; align-items: center; justify-content: center; border-radius: 9px; font-size: 13px; color: var(--c); background: var(--bg); }
  .aaf-status-card b { display: block; font-size: 13px; line-height: 1.2; }
  .aaf-status-card small { font-size: 11px; color: #64748b; }
  .aaf-status input:checked + .aaf-status-card { border-color: var(--c); background: var(--bg); box-shadow: 0 0 0 3px var(--ring); }
  .aaf-status input:focus-visible + .aaf-status-card { outline: 2px solid var(--c); outline-offset: 2px; }

  /* hari aktif: pill toggle */
  .aaf-days { display: flex; flex-wrap: wrap; gap: 6px; }
  .aaf-day { position: relative; margin: 0; cursor: pointer; }
  .aaf-day input { position: absolute; opacity: 0; pointer-events: none; }
  .aaf-day span { display: inline-flex; align-items: center; justify-content: center; min-width: 48px; padding: 6px 12px; border: 1.5px solid rgba(148,163,184,.4); border-radius: 9999px; font-size: 12.5px; font-weight: 600; color: #64748b; user-select: none; transition: all .15s; }
  .aaf-day input:checked + span { background: #f59e0b; border-color: #f59e0b; color: #fff; }
  .aaf-day input:focus-visible + span { outline: 2px solid #f59e0b; outline-offset: 2px; }
  .aaf-quick { padding: 0; border: 0; background: none; font-size: 11.5px; font-weight: 600; color: #d97706; cursor: pointer; }
  .aaf-quick + .aaf-quick { margin-left: 10px; }

  /* switch aktif */
  .aaf-switch { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0; cursor: pointer; }
  .aaf-switch input { position: absolute; opacity: 0; pointer-events: none; }
  .aaf-switch b { display: block; font-size: 13px; }
  .aaf-switch small { font-size: 11.5px; color: #64748b; }
  .aaf-switch-track { position: relative; width: 42px; height: 24px; flex: none; border-radius: 9999px; background: rgba(148,163,184,.55); transition: background .2s; }
  .aaf-switch-track::after { content: ""; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: transform .2s; }
  .aaf-switch input:checked + .aaf-switch-track { background: #16a34a; }
  .aaf-switch input:checked + .aaf-switch-track::after { transform: translateX(18px); }
  .aaf-switch input:focus-visible + .aaf-switch-track { outline: 2px solid #16a34a; outline-offset: 2px; }

  /* pemilih siswa: tabel checklist */
  .aaf-sp-bar { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
  @media (min-width: 640px) { .aaf-sp-bar { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } }
  .aaf-sp-tabs { display: flex; gap: 4px; margin-top: 12px; padding: 3px; border-radius: 10px; background: rgba(148,163,184,.16); }
  .aaf-sp-tab { flex: 1; padding: 6px 10px; border: 0; border-radius: 8px; background: transparent; font-size: 12.5px; font-weight: 600; color: #64748b; cursor: pointer; transition: all .15s; }
  .aaf-sp-tab.active { background: rgba(245,158,11,.16); color: #d97706; }
  .aaf-sp-count { display: inline-block; min-width: 20px; margin-left: 4px; padding: 0 6px; border-radius: 9999px; background: #f59e0b; color: #fff; font-size: 11px; font-weight: 700; text-align: center; }
  .aaf-sp-wrap { margin-top: 12px; max-height: 380px; overflow: auto; border: 1px solid rgba(148,163,184,.3); border-radius: 12px; }
  .aaf-sp-table { width: 100%; border-collapse: separate; border-spacing: 0; }
  .aaf-sp-table th, .aaf-sp-table td { padding: 9px 12px; border-bottom: 1px solid rgba(148,163,184,.2); font-size: 13px; text-align: left; vertical-align: middle; }
  .aaf-sp-table thead th { position: sticky; top: 0; z-index: 1; font-size: 11.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #64748b; background: #f1f5f9; }
  .dark .aaf-sp-table thead th { background: #1e293b; }
  .aaf-sp-table tbody tr:last-child td { border-bottom: 0; }
  .aaf-sp-row { cursor: pointer; }
  .aaf-sp-row:hover { background: rgba(245,158,11,.06); }
  .aaf-sp-row.is-on { background: rgba(245,158,11,.11); }
  .aaf-check { width: 17px; height: 17px; accent-color: #f59e0b; cursor: pointer; }
  .aaf-sp-person { display: flex; align-items: center; gap: 10px; }
  .aaf-avatar { width: 34px; height: 34px; flex: none; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 12px; font-weight: 700; color: #fff; background: hsl(var(--h, 30), 62%, 46%); }
  .aaf-sp-name { font-weight: 600; line-height: 1.25; }
  .aaf-sp-sub { font-size: 11.5px; color: #64748b; }
  .aaf-chip { display: inline-block; padding: 2px 9px; border-radius: 9999px; background: rgba(100,116,139,.15); font-size: 11.5px; font-weight: 600; white-space: nowrap; }
  .aaf-sp-empty { padding: 36px 16px; text-align: center; font-size: 13px; color: #64748b; }
  .aaf-sp-empty i { display: block; margin-bottom: 8px; font-size: 26px; opacity: .5; }
  .aaf-sp-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 8px; font-size: 12px; color: #64748b; }
  .aaf-link { padding: 0; border: 0; background: none; font-size: 12px; font-weight: 600; color: #dc2626; cursor: pointer; }

  .aaf-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; padding-top: 16px; border-top: 1px solid rgba(148,163,184,.25); }
</style>
@endonce
