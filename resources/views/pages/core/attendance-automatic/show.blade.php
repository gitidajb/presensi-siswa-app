<!-- BEGIN: Detail Modal (read-only) -->
<div id="show-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl aa-dialog">
    <div class="modal-content aa-content">
      <div class="intro-y box aa-shell">

        <button type="button" data-tw-dismiss="modal" class="aa-close" aria-label="Tutup">
          <i class="fa fa-times"></i>
        </button>

        <div id="aa-body">
          <div class="aa-state"><i class="fa fa-circle-notch fa-spin"></i><span>Memuat data...</span></div>
        </div>

      </div>
    </div>
  </div>
</div>

<style>
  /* ===== Presensi Otomatis - detail (prefix aa-) ===== */
  #show-confirmation-modal {
    --aa-primary: #4f46e5;
    --aa-primary-2: #7c3aed;
    --aa-bg: #f6f7fb;
    --aa-card: #ffffff;
    --aa-line: #e8eaf2;
    --aa-text: #1e2235;
    --aa-muted: #6b7190;
    --aa-ok: #059669;
    --aa-ok-bg: #d1fae5;
    --aa-off: #64748b;
    --aa-off-bg: #e2e8f0;
  }
  .dark #show-confirmation-modal {
    --aa-bg: transparent;
    --aa-card: rgba(255,255,255,.04);
    --aa-line: rgba(255,255,255,.10);
    --aa-text: #e8eaf6;
    --aa-muted: #a3a9c7;
    --aa-ok: #34d399;
    --aa-ok-bg: rgba(52,211,153,.15);
    --aa-off: #cbd5e1;
    --aa-off-bg: rgba(148,163,184,.18);
  }
  #show-confirmation-modal { z-index: 999 !important; }

  #show-confirmation-modal .aa-dialog { width: 100%; max-width: 1040px; margin: 0 auto; }
  #show-confirmation-modal .aa-content { border-radius: 20px; overflow: hidden; background: transparent; }
  #show-confirmation-modal .aa-shell { position: relative; background: var(--aa-bg); border-radius: 20px; overflow: hidden; color: var(--aa-text); }

  #show-confirmation-modal .aa-close {
    position: absolute; top: 14px; right: 14px; z-index: 5;
    width: 38px; height: 38px; border-radius: 12px; border: 0; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(255,255,255,.18); color: #fff; backdrop-filter: blur(6px);
    transition: background .15s, transform .15s;
  }
  #show-confirmation-modal .aa-close:hover { background: rgba(255,255,255,.32); transform: rotate(90deg); }

  /* Hero */
  #show-confirmation-modal .aa-hero {
    position: relative; overflow: hidden; color: #fff;
    padding: 28px 28px 74px;
    background: linear-gradient(135deg, var(--aa-primary) 0%, var(--aa-primary-2) 100%);
  }
  #show-confirmation-modal .aa-hero::before,
  #show-confirmation-modal .aa-hero::after {
    content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.10); pointer-events: none;
  }
  #show-confirmation-modal .aa-hero::before { width: 240px; height: 240px; right: -70px; top: -90px; }
  #show-confirmation-modal .aa-hero::after  { width: 160px; height: 160px; left: -50px; bottom: -80px; background: rgba(255,255,255,.07); }
  #show-confirmation-modal .aa-hero-row { position: relative; z-index: 1; display: flex; gap: 16px; align-items: flex-start; padding-right: 44px; }
  #show-confirmation-modal .aa-ico {
    flex: 0 0 auto; width: 56px; height: 56px; border-radius: 16px; font-size: 22px;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(255,255,255,.2); backdrop-filter: blur(6px);
  }
  #show-confirmation-modal .aa-eyebrow { font-size: 12px; letter-spacing: .08em; text-transform: uppercase; opacity: .8; }
  #show-confirmation-modal .aa-title { margin: 2px 0 8px; font-size: clamp(20px, 3.2vw, 28px); line-height: 1.2; font-weight: 700; word-break: break-word; }
  #show-confirmation-modal .aa-desc { margin: 10px 0 0; font-size: 14px; line-height: 1.6; opacity: .92; max-width: 70ch; }

  #show-confirmation-modal .aa-badge {
    display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px;
    font-size: 12px; font-weight: 600;
  }
  #show-confirmation-modal .aa-badge::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
  #show-confirmation-modal .aa-badge.on  { background: var(--aa-ok-bg);  color: var(--aa-ok); }
  #show-confirmation-modal .aa-badge.off { background: var(--aa-off-bg); color: var(--aa-off); }

  /* Stat cards: overlap hero */
  #show-confirmation-modal .aa-stats {
    position: relative; z-index: 2; margin: -48px 20px 0;
    display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px;
  }
  #show-confirmation-modal .aa-stat {
    background: var(--aa-card); border: 1px solid var(--aa-line); border-radius: 16px; padding: 14px 16px;
    box-shadow: 0 8px 24px -12px rgba(30,34,53,.25); min-width: 0;
  }
  #show-confirmation-modal .aa-stat-label { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--aa-muted); }
  #show-confirmation-modal .aa-stat-label i { color: var(--aa-primary); }
  #show-confirmation-modal .aa-stat-val { margin-top: 6px; font-size: 22px; font-weight: 700; line-height: 1.2; }
  #show-confirmation-modal .aa-stat-val.sm { font-size: 14px; font-weight: 600; word-break: break-word; }
  #show-confirmation-modal .aa-stat-sub { margin-top: 2px; font-size: 11px; color: var(--aa-muted); word-break: break-word; }

  /* Info pengaturan: status presensi, periode, hari aktif */
  #show-confirmation-modal .aa-info {
    margin: 12px 20px 0;
    display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px;
  }
  #show-confirmation-modal .aa-stbadge {
    display: inline-flex; align-items: center; padding: 3px 12px; border-radius: 999px;
    font-size: 13px; font-weight: 700;
  }
  #show-confirmation-modal .aa-stbadge.hadir  { background: rgba(5,150,105,.14);  color: #059669; }
  #show-confirmation-modal .aa-stbadge.lambat { background: rgba(234,88,12,.14);  color: #ea580c; }
  #show-confirmation-modal .aa-stbadge.izin   { background: rgba(217,119,6,.16);  color: #d97706; }
  #show-confirmation-modal .aa-stbadge.bebas  { background: rgba(79,70,229,.12);  color: var(--aa-primary); }
  .dark #show-confirmation-modal .aa-stbadge.bebas { color: #a5b4fc; }
  #show-confirmation-modal .aa-days { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
  #show-confirmation-modal .aa-day {
    font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 8px;
    background: var(--aa-off-bg); color: var(--aa-muted); opacity: .65;
  }
  #show-confirmation-modal .aa-day.on { background: rgba(79,70,229,.12); color: var(--aa-primary); opacity: 1; }
  .dark #show-confirmation-modal .aa-day.on { background: rgba(129,140,248,.18); color: #a5b4fc; }

  /* Section */
  #show-confirmation-modal .aa-section { padding: 22px 20px 24px; }
  #show-confirmation-modal .aa-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
  #show-confirmation-modal .aa-sec-title { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; }
  #show-confirmation-modal .aa-count { font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 999px; background: var(--aa-off-bg); color: var(--aa-muted); }
  #show-confirmation-modal .aa-search { position: relative; flex: 1 1 240px; max-width: 340px; }
  #show-confirmation-modal .aa-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--aa-muted); font-size: 13px; }
  #show-confirmation-modal .aa-search input {
    width: 100%; height: 40px; padding: 0 14px 0 38px; border-radius: 12px; font-size: 14px;
    background: var(--aa-card); border: 1px solid var(--aa-line); color: var(--aa-text); outline: none;
    transition: border-color .15s, box-shadow .15s;
  }
  #show-confirmation-modal .aa-search input:focus { border-color: var(--aa-primary); box-shadow: 0 0 0 3px rgba(79,70,229,.15); }

  /* Participant grid */
  #show-confirmation-modal .aa-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
  #show-confirmation-modal .aa-person {
    display: flex; align-items: center; gap: 12px; min-width: 0; padding: 12px 14px;
    background: var(--aa-card); border: 1px solid var(--aa-line); border-radius: 14px;
    transition: transform .15s, box-shadow .15s, border-color .15s;
  }
  #show-confirmation-modal .aa-person:hover { transform: translateY(-2px); border-color: var(--aa-primary); box-shadow: 0 10px 22px -14px rgba(79,70,229,.55); }
  #show-confirmation-modal .aa-avatar {
    flex: 0 0 auto; width: 44px; height: 44px; border-radius: 14px; overflow: hidden;
    display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px; color: #fff;
    background: linear-gradient(135deg, var(--aa-primary), var(--aa-primary-2));
  }
  #show-confirmation-modal .aa-avatar img { width: 100%; height: 100%; object-fit: cover; }
  #show-confirmation-modal .aa-pinfo { min-width: 0; flex: 1 1 auto; }
  #show-confirmation-modal .aa-pname { font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #show-confirmation-modal .aa-pmeta { margin-top: 2px; font-size: 12px; color: var(--aa-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #show-confirmation-modal .aa-chip {
    flex: 0 0 auto; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 8px;
    background: rgba(79,70,229,.10); color: var(--aa-primary);
  }
  .dark #show-confirmation-modal .aa-chip { background: rgba(129,140,248,.18); color: #a5b4fc; }

  /* Footer / empty / loading */
  #show-confirmation-modal .aa-more { display: flex; justify-content: center; margin-top: 16px; }
  #show-confirmation-modal .aa-more button {
    padding: 9px 20px; border-radius: 12px; border: 1px solid var(--aa-line); background: var(--aa-card);
    color: var(--aa-text); font-size: 13px; font-weight: 600; cursor: pointer; transition: border-color .15s, color .15s;
  }
  #show-confirmation-modal .aa-more button:hover { border-color: var(--aa-primary); color: var(--aa-primary); }
  #show-confirmation-modal .aa-state, #show-confirmation-modal .aa-empty {
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px;
    padding: 48px 16px; color: var(--aa-muted); font-size: 14px; text-align: center;
  }
  #show-confirmation-modal .aa-state i { font-size: 24px; color: var(--aa-primary); }
  #show-confirmation-modal .aa-empty i { font-size: 30px; opacity: .5; }

  /* Panel tambah siswa */
  #show-confirmation-modal .aa-add {
    display: flex; gap: 10px; align-items: flex-start; margin-bottom: 16px; padding: 12px;
    background: var(--aa-card); border: 1px dashed var(--aa-primary); border-radius: 14px;
  }
  #show-confirmation-modal .aa-add-sel { flex: 1 1 auto; min-width: 0; }
  #show-confirmation-modal .aa-add-btn {
    flex: 0 0 auto; height: 40px; padding: 0 18px; border: 0; border-radius: 12px; cursor: pointer;
    display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #fff;
    background: linear-gradient(135deg, var(--aa-primary), var(--aa-primary-2));
    transition: opacity .15s, transform .15s;
  }
  #show-confirmation-modal .aa-add-btn:hover { transform: translateY(-1px); }
  #show-confirmation-modal .aa-add-btn[disabled] { opacity: .6; cursor: progress; transform: none; }
  #show-confirmation-modal .aa-add .select2-container { width: 100% !important; }
  #show-confirmation-modal .aa-add .select2-selection { min-height: 40px; border-radius: 12px; }
  #show-confirmation-modal .aa-add-class { width: 100%; height: 40px; margin-bottom: 8px; border-radius: 12px; }

  /* Tombol hapus siswa */
  #show-confirmation-modal .aa-del {
    flex: 0 0 auto; width: 32px; height: 32px; border: 0; border-radius: 10px; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; font-size: 13px;
    background: rgba(239,68,68,.10); color: #ef4444; transition: background .15s, color .15s;
  }
  #show-confirmation-modal .aa-del:hover { background: #ef4444; color: #fff; }

  /* ===== Responsive ===== */
  @media (max-width: 991px) {
    #show-confirmation-modal .aa-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #show-confirmation-modal .aa-info { grid-template-columns: 1fr; }
  }
  @media (max-width: 575px) {
    #show-confirmation-modal .aa-hero { padding: 22px 16px 70px; }
    #show-confirmation-modal .aa-hero-row { flex-direction: column; gap: 12px; padding-right: 0; }
    #show-confirmation-modal .aa-ico { width: 48px; height: 48px; font-size: 19px; border-radius: 14px; }
    #show-confirmation-modal .aa-stats { margin: -44px 12px 0; gap: 10px; }
    #show-confirmation-modal .aa-info { margin: 10px 12px 0; gap: 10px; }
    #show-confirmation-modal .aa-stat { padding: 12px; }
    #show-confirmation-modal .aa-stat-val { font-size: 19px; }
    #show-confirmation-modal .aa-section { padding: 18px 12px 20px; }
    #show-confirmation-modal .aa-search { max-width: none; flex-basis: 100%; }
    #show-confirmation-modal .aa-grid { grid-template-columns: 1fr; }
    #show-confirmation-modal .aa-add { flex-direction: column; }
    #show-confirmation-modal .aa-add-sel { width: 100%; }
    #show-confirmation-modal .aa-add-btn { width: 100%; justify-content: center; }
    #show-confirmation-modal .aa-close { top: 10px; right: 10px; }
  }
  @media (prefers-reduced-motion: reduce) {
    #show-confirmation-modal * { transition: none !important; }
  }
</style>

<script>
  (function () {
    var PAGE_SIZE = 24;
    var CAN_ADD = @json(\App\Support\Rbac::can('create'));
    var CAN_DELETE = @json(\App\Support\Rbac::can('delete'));
    var BASE = '{{ route($route) }}';
    var CLASSES = @json($classes ?? []);   // [{id, name}] dari controller index
    var CSRF = $('meta[name="csrf-token"]').attr('content');
    var state = { id: null, students: [], filtered: [], shown: 0, q: '' };

    function esc(v) {
      return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    }

    function initials(name) {
      var p = String(name || '?').trim().split(/\s+/);
      return ((p[0] || '?')[0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
    }

    function personCard(s) {
      var avatar = s.avatar_url
        ? '<img src="' + esc(s.avatar_url) + '" alt="" loading="lazy" onerror="this.parentNode.textContent=\'' + esc(initials(s.name)) + '\'">'
        : esc(initials(s.name));
      var meta = [s.nisn ? 'NISN ' + s.nisn : null, s.nipd ? 'NIPD ' + s.nipd : null].filter(Boolean).join(' · ') || '-';
      return '' +
        '<div class="aa-person">' +
          '<span class="aa-avatar">' + avatar + '</span>' +
          '<div class="aa-pinfo">' +
            '<div class="aa-pname" title="' + esc(s.name) + '">' + esc(s.name) + '</div>' +
            '<div class="aa-pmeta">' + esc(meta) + '</div>' +
          '</div>' +
          (s.class_name ? '<span class="aa-chip">' + esc(s.class_name) + '</span>' : '') +
          (CAN_DELETE ? '<button type="button" class="aa-del" data-id="' + esc(s.id) + '" data-name="' + esc(s.name) + '" title="Hapus dari daftar" aria-label="Hapus ' + esc(s.name) + '"><i class="fa fa-trash"></i></button>' : '') +
        '</div>';
    }

    function applyFilter() {
      var q = state.q.toLowerCase().trim();
      state.filtered = !q ? state.students.slice() : state.students.filter(function (s) {
        return [s.name, s.nisn, s.nipd, s.class_name].join(' ').toLowerCase().indexOf(q) !== -1;
      });
      $('#aa-count').text(state.filtered.length);
    }

    function renderList(reset) {
      var $grid = $('#aa-grid');
      if (reset) { $grid.empty(); state.shown = 0; }

      if (!state.filtered.length) {
        $('#aa-more').html('');
        $('#aa-empty').toggle(true).find('span').text(state.students.length ? 'Tidak ada siswa yang cocok.' : 'Belum ada siswa di daftar ini.');
        return;
      }
      $('#aa-empty').toggle(false);

      var next = state.filtered.slice(state.shown, state.shown + PAGE_SIZE);
      $grid.append(next.map(personCard).join(''));
      state.shown += next.length;

      var left = state.filtered.length - state.shown;
      $('#aa-more').html(left > 0
        ? '<button type="button" id="aa-more-btn">Tampilkan lebih banyak (' + left + ')</button>'
        : '');
    }

    function initAddSelect() {
      var $sel = $('#aa-add-select');
      if (!$sel.length) return;
      $sel.select2({
        placeholder: 'Cari & pilih siswa untuk ditambahkan',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#show-confirmation-modal'),
        ajax: {
          url: '{{ route("core.attendance-automatic.students") }}',
          dataType: 'json',
          delay: 250,
          data: function (params) { return { q: params.term || '', exclude_automatic: state.id, class_id: $('#aa-add-class').val() || '' }; },
          processResults: function (data) { return { results: data.results }; }
        }
      });
    }

    var STATUS_INFO = {
      'Hadir':  { cls: 'hadir',  sub: 'Check in & check out otomatis' },
      'Lambat': { cls: 'lambat', sub: 'Check in pada batas toleransi, check out otomatis' },
      'Izin':   { cls: 'izin',   sub: 'Dicatat izin, tanpa check in/out' },
      'Bebas':  { cls: 'bebas',  sub: 'Dicatat bebas, tanpa check in/out' }
    };
    var ALL_DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    function infoCards(d) {
      var st = STATUS_INFO[d.status] || STATUS_INFO['Hadir'];
      var active = (d.active_days && d.active_days.length) ? d.active_days : ALL_DAYS;
      var hasDate = !!(d.start_date || d.end_date);
      var days = ALL_DAYS.map(function (day) {
        return '<span class="aa-day' + (active.indexOf(day) !== -1 ? ' on' : '') + '">' + esc(day) + '</span>';
      }).join('');

      return '<div class="aa-info">' +
        '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-clipboard-check"></i>Status Presensi</div>' +
          '<div class="aa-stat-val sm"><span class="aa-stbadge ' + st.cls + '">' + esc(d.status || 'Hadir') + '</span></div>' +
          '<div class="aa-stat-sub">' + esc(st.sub) + '</div></div>' +
        '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-calendar-alt"></i>Periode</div>' +
          '<div class="aa-stat-val sm">' + esc(d.period || 'Tanpa batas tanggal') + '</div>' +
          '<div class="aa-stat-sub">' + (hasDate ? 'Berlaku hanya pada rentang tanggal ini' : 'Berlaku terus-menerus') + '</div></div>' +
        '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-calendar-week"></i>Hari Aktif</div>' +
          '<div class="aa-days">' + days + '</div></div>' +
      '</div>';
    }

    function render(d) {
      state.id = d.id;
      state.students = d.students || [];

      var badge = d.is_active
        ? '<span class="aa-badge on">Aktif</span>'
        : '<span class="aa-badge off">Nonaktif</span>';

      var addPanel = CAN_ADD
        ? '<div class="aa-add">' +
            '<div class="aa-add-sel">' +
              '<select id="aa-add-class" class="form-select aa-add-class" aria-label="Filter kelas"><option value="">Semua kelas</option>' +
                CLASSES.map(function (c) { return '<option value="' + esc(c.id) + '">' + esc(c.name) + '</option>'; }).join('') +
              '</select>' +
              '<select id="aa-add-select" multiple></select>' +
            '</div>' +
            '<button type="button" id="aa-add-btn" class="aa-add-btn"><i class="fa fa-plus"></i><span>Tambah</span></button>' +
          '</div>'
        : '';

      var html = '' +
        '<div class="aa-hero">' +
          '<div class="aa-hero-row">' +
            '<span class="aa-ico"><i class="fa fa-user-check"></i></span>' +
            '<div>' +
              '<div class="aa-eyebrow">Presensi Otomatis</div>' +
              '<h2 class="aa-title">' + esc(d.name) + '</h2>' + badge +
              (d.description ? '<p class="aa-desc">' + esc(d.description) + '</p>' : '') +
            '</div>' +
          '</div>' +
        '</div>' +

        '<div class="aa-stats">' +
          '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-users"></i>Total Peserta</div><div class="aa-stat-val">' + esc(d.total) + '</div><div class="aa-stat-sub">Siswa terdaftar</div></div>' +
          '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-user-check"></i>Siswa Aktif</div><div class="aa-stat-val">' + esc(d.total_active) + '</div><div class="aa-stat-sub">Berstatus Aktif</div></div>' +
          '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-calendar-plus"></i>Dibuat</div><div class="aa-stat-val sm">' + esc(d.created_at || '-') + '</div><div class="aa-stat-sub">' + esc(d.created_by ? 'oleh ' + d.created_by : '') + '</div></div>' +
          '<div class="aa-stat"><div class="aa-stat-label"><i class="fa fa-clock"></i>Diperbarui</div><div class="aa-stat-val sm">' + esc(d.updated_at || '-') + '</div><div class="aa-stat-sub">' + esc(d.updated_by ? 'oleh ' + d.updated_by : '') + '</div></div>' +
        '</div>' +

        infoCards(d) +

        '<div class="aa-section">' +
          addPanel +
          '<div class="aa-toolbar">' +
            '<div class="aa-sec-title"><i class="fa fa-user-graduate"></i>Daftar Siswa <span class="aa-count" id="aa-count">' + esc(d.total) + '</span></div>' +
            '<label class="aa-search"><i class="fa fa-search"></i><input type="search" id="aa-search" placeholder="Cari nama, NISN, atau kelas" autocomplete="off" value="' + esc(state.q) + '"></label>' +
          '</div>' +
          '<div class="aa-grid" id="aa-grid"></div>' +
          '<div class="aa-empty" id="aa-empty" style="display:none"><i class="fa fa-user-slash"></i><span>Tidak ada siswa yang cocok.</span></div>' +
          '<div class="aa-more" id="aa-more"></div>' +
        '</div>';

      $('#aa-body').html(html);
      initAddSelect();
      applyFilter();
      renderList(true);
    }

    function load(id, silent) {
      if (!silent) {
        state.q = '';
        $('#aa-body').html('<div class="aa-state"><i class="fa fa-circle-notch fa-spin"></i><span>Memuat data...</span></div>');
      }
      $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: { 'Accept': 'application/json' },
        url: BASE + '/' + id + '/show',
        success: render,
        error: function () {
          $('#aa-body').html('<div class="aa-state"><i class="fa fa-exclamation-triangle"></i><span>Gagal memuat data. Silakan coba lagi.</span></div>');
        }
      });
    }

    function refreshAfterChange() {
      load(state.id, true);
      if ($.fn.DataTable.isDataTable('#datatable')) {
        $('#datatable').DataTable().ajax.reload(null, false);
      }
    }

    function errMessage(xhr) {
      var j = xhr && xhr.responseJSON;
      if (j && j.errors) { return Object.values(j.errors)[0][0]; }
      return (j && j.message) || 'Terjadi kesalahan.';
    }

    // Tampilkan lebih banyak
    $(document).on('click', '#aa-more-btn', function () { renderList(false); });

    // Pencarian client-side
    $(document).on('input', '#aa-search', function () {
      state.q = $(this).val();
      applyFilter();
      renderList(true);
    });

    // Tambah siswa
    $(document).on('click', '#aa-add-btn', function () {
      var ids = $('#aa-add-select').val() || [];
      if (!ids.length) {
        Swal.fire({ icon: 'info', title: 'Pilih siswa dulu', text: 'Pilih minimal satu siswa untuk ditambahkan.', confirmButtonText: 'Mengerti' });
        return;
      }
      var $btn = $(this).prop('disabled', true).find('span').text('Menyimpan...').end();
      $.ajax({
        type: 'POST',
        url: BASE + '/' + state.id + '/persons',
        data: { student_ids: ids },
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        success: function (res) {
          if (res.status) {
            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1400, showConfirmButton: false });
            refreshAfterChange();
          } else {
            Swal.fire('Gagal', res.message, 'error');
            $btn.prop('disabled', false).find('span').text('Tambah');
          }
        },
        error: function (xhr) {
          Swal.fire('Gagal', errMessage(xhr), 'error');
          $btn.prop('disabled', false).find('span').text('Tambah');
        }
      });
    });

    // Hapus siswa
    $(document).on('click', '#show-confirmation-modal .aa-del', function () {
      var studentId = $(this).data('id');
      var name = $(this).data('name');
      Swal.fire({
        title: 'Hapus dari daftar?',
        text: name + ' akan dikeluarkan dari daftar presensi otomatis ini.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        $.ajax({
          type: 'DELETE',
          url: BASE + '/' + state.id + '/persons/' + studentId,
          headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
          success: function (res) {
            if (res.status) { refreshAfterChange(); }
            else { Swal.fire('Gagal', res.message, 'error'); }
          },
          error: function (xhr) { Swal.fire('Gagal', errMessage(xhr), 'error'); }
        });
      });
    });

    window.showData = function (id) { load(id, false); };
  })();
</script>
<!-- END: Detail Modal -->