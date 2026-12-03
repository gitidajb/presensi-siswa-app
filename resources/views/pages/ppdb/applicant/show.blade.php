<!-- BEGIN: Detail Modal Pendaftar -->
<div id="show-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl ad-dialog">
        <div class="modal-content">
            <div class="intro-y box ad-shell">
                <div class="p-5">
                    {{-- HEADER: judul + tombol aksi --}}
                    <div class="flex flex-wrap items-center gap-2 pb-4 mb-4">
                        <span class="ad-title-bar"></span>
                        <h2 class="font-medium text-lg mr-auto">Detail {{ $title }}</h2>
                        <button type="button" id="ad-btn-accept" style="display:none" onclick="ApplicantDetail.accept()" class="btn btn-success">
                            <i class="fa fa-check mr-2"></i> Terima Pendaftaran
                        </button>
                        <button type="button" id="ad-btn-reject" style="display:none" onclick="ApplicantDetail.reject()" class="btn btn-danger">
                            <i class="fa fa-times mr-2"></i> Tolak Pendaftaran
                        </button>
                        <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24">Tutup</button>
                    </div>

                    <div id="show-body">
                        <div class="text-center text-slate-500 py-10">Memuat data...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- END: Detail Modal Pendaftar -->

<style>
    /* popup terima/tolak (SweetAlert) harus selalu di atas modal detail & loading */
    .swal2-container { z-index: 100000 !important; }

    #show-confirmation-modal .ad-shell { background: #f5f6fb; }
    .dark #show-confirmation-modal .ad-shell { background: transparent; }
    @media (min-width: 1200px) {
        #show-confirmation-modal .ad-dialog { max-width: 1100px !important; width: 95vw !important; }
    }
    #show-confirmation-modal .ad {
        --ad-primary: #243a8a;
        --ad-bg: #ffffff;
        --ad-soft: #f1f2fb;
        --ad-border: #e3e6f0;
        --ad-label: #6b7280;
        --ad-text: #111827;
        --ad-muted: #9ca3af;
    }
    .dark #show-confirmation-modal .ad {
        --ad-bg: rgba(255,255,255,.04);
        --ad-soft: rgba(255,255,255,.06);
        --ad-border: rgba(255,255,255,.12);
        --ad-label: #94a3b8;
        --ad-text: #f1f5f9;
        --ad-muted: #64748b;
    }
    #show-confirmation-modal .ad-title-bar { width: 4px; height: 22px; border-radius: 4px; margin-right: 12px; background: #243a8a; }

    /* kartu */
    .ad-card { background: var(--ad-bg); border: 1px solid var(--ad-border); border-radius: 14px; padding: 20px 22px; }
    .ad-card + .ad-card { margin-top: 16px; }
    .ad-card-head { display: flex; align-items: center; gap: 10px; padding-bottom: 12px; margin-bottom: 16px; border-bottom: 1px solid var(--ad-border); }
    .ad-card-title { font-size: 16px; font-weight: 600; color: var(--ad-text); display: flex; align-items: center; gap: 10px; margin-right: auto; }
    .ad-card-title i { color: var(--ad-primary); }

    /* header profil */
    .ad-top { position: relative; overflow: hidden; margin-bottom: 16px; }
    .ad-top::before { content: ""; position: absolute; left: 0; top: 0; right: 0; height: 4px; background: linear-gradient(90deg, #243a8a, #6d83e0); }
    .ad-prof { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; }
    .ad-avatar { width: 76px; height: 76px; flex: none; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 30px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #243a8a, #6d83e0); }
    .ad-prof-body { flex: 1 1 260px; min-width: 0; }
    .ad-label-up { font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--ad-label); }
    .ad-name-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 2px; }
    .ad-name { font-size: 24px; font-weight: 700; line-height: 1.2; color: var(--ad-text); word-break: break-word; }
    .ad-sub { margin-top: 4px; font-size: 13px; color: var(--ad-label); }
    .ad-pill { font-size: 11px; font-weight: 700; padding: 3px 12px; border-radius: 9999px; white-space: nowrap; }
    .ad-st-pending  { background: #fde68a; color: #92400e; }
    .ad-st-verified { background: #bbf7d0; color: #065f46; }
    .ad-st-rejected { background: #fecdd3; color: #9f1239; }
    .ad-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; margin-top: 18px; }
    .ad-tile { display: flex; align-items: center; gap: 12px; padding: 10px 12px; min-width: 0; background: var(--ad-soft); border: 1px solid var(--ad-border); border-radius: 10px; }
    .ad-tile-ico { width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 15px; flex: none; }
    .ad-tile-val { font-size: 14px; font-weight: 600; margin-top: 1px; color: var(--ad-text); word-break: break-word; }

    /* tab */
    .ad-nav { display: flex; gap: 4px; padding: 8px; margin-bottom: 16px; overflow-x: auto; flex-wrap: nowrap; background: var(--ad-bg); border: 1px solid var(--ad-border); border-radius: 14px; scrollbar-width: thin; }
    .ad-tab { flex: none; display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; padding: 10px 16px; font-size: 13px; font-weight: 500; color: var(--ad-text); border: 0; border-radius: 8px; background: transparent; cursor: pointer; transition: background .15s; }
    .ad-tab:hover { background: var(--ad-soft); }
    .ad-tab.active { background: var(--ad-primary); color: #fff; font-weight: 600; }
    .ad-pane { display: none; }
    .ad-pane.active { display: block; animation: adFade .25s ease; }
    @keyframes adFade { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: none; } }

    /* field */
    .ad-fields { display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px 32px; }
    @media (min-width: 640px) { .ad-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .ad-fields.ad-f3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .ad-f-full { grid-column: 1 / -1; }
    .ad-label { font-size: 12.5px; color: var(--ad-label); margin-bottom: 3px; }
    .ad-value { font-size: 15px; font-weight: 600; color: var(--ad-text); word-break: break-word; }
    .ad-dash { color: var(--ad-muted); font-weight: 400; }
    .ad-link { color: var(--ad-primary); font-weight: 500; text-decoration: none; }
    .ad-link:hover { text-decoration: underline; }
    .ad-subhead { display: flex; align-items: center; gap: 10px; margin: 22px 0 14px; font-size: 13px; font-weight: 600; color: var(--ad-text); }
    .ad-subhead:first-child { margin-top: 0; }
    .ad-subhead::before { content: ""; width: 4px; height: 16px; border-radius: 4px; background: var(--ad-primary); }
    .ad-subhead::after { content: ""; flex: 1; height: 1px; background: var(--ad-border); }
    .ad-empty { text-align: center; padding: 22px; border-radius: 10px; border: 1px dashed var(--ad-border); color: var(--ad-muted); font-size: 13px; }
    .ad-note { padding: 14px 16px; border-radius: 10px; background: var(--ad-soft); border: 1px solid var(--ad-border); font-size: 14px; color: var(--ad-text); white-space: pre-line; word-break: break-word; }
    /* tab: badge jumlah */
    .ad-tab-badge { min-width: 20px; padding: 1px 7px; border-radius: 9999px; font-size: 11px; font-weight: 700; line-height: 18px; text-align: center; background: var(--ad-soft); color: var(--ad-primary); border: 1px solid var(--ad-border); }
    .ad-tab-badge.warn { background: #fde68a; color: #92400e; border-color: transparent; }
    .ad-tab.active .ad-tab-badge { background: rgba(255,255,255,.22); color: #fff; border-color: transparent; }

    /* dokumen: ringkasan kelengkapan */
    .ad-docsum { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; margin-bottom: 16px; }
    .ad-docsum-text { font-size: 13px; color: var(--ad-label); margin-right: auto; }
    .ad-docsum-text b { color: var(--ad-text); font-size: 14px; }
    .ad-bar { flex: 1 1 180px; max-width: 260px; height: 8px; border-radius: 9999px; background: var(--ad-soft); border: 1px solid var(--ad-border); overflow: hidden; }
    .ad-bar > span { display: block; height: 100%; border-radius: 9999px; background: #f59e0b; transition: width .4s ease; }
    .ad-bar.done > span { background: #10b981; }

    /* dokumen: daftar */
    .ad-doclist { display: flex; flex-direction: column; gap: 10px; }
    .ad-doc { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 14px; padding: 12px 14px; background: var(--ad-bg); border: 1px solid var(--ad-border); border-radius: 12px; transition: border-color .15s, box-shadow .15s; }
    .ad-doc:hover { border-color: var(--ad-primary); box-shadow: 0 6px 18px -12px rgba(36, 58, 138, .55); }
    .ad-doc-ico { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 19px; flex: none; }
    .ad-k-pdf  { background: #fee2e2; color: #b91c1c; }
    .ad-k-img  { background: #dbeafe; color: #1d4ed8; }
    .ad-k-file { background: #e5e7eb; color: #4b5563; }
    .ad-k-miss { background: transparent; color: #b45309; border: 1.5px dashed #f59e0b; }
    .dark .ad-k-pdf { background: rgba(248,113,113,.18); color: #fca5a5; }
    .dark .ad-k-img { background: rgba(96,165,250,.18); color: #93c5fd; }
    .dark .ad-k-file { background: rgba(148,163,184,.18); color: #cbd5e1; }
    .ad-doc-main { min-width: 0; }
    .ad-doc-name { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; font-size: 14.5px; font-weight: 600; color: var(--ad-text); }
    .ad-doc-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 2px 14px; margin-top: 3px; font-size: 12.5px; color: var(--ad-label); }
    .ad-doc-meta span { white-space: nowrap; }
    .ad-doc-meta .ad-doc-file { max-width: 100%; overflow: hidden; text-overflow: ellipsis; }
    .ad-chip { font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 9999px; white-space: nowrap; }
    .ad-chip-req { background: #e0e7ff; color: #243a8a; }
    .ad-chip-opt { background: var(--ad-soft); color: var(--ad-label); border: 1px solid var(--ad-border); }
    .ad-chip-warn { background: #fde68a; color: #92400e; }
    .ad-chip-bad { background: #fecdd3; color: #9f1239; }
    .dark .ad-chip-req { background: rgba(129,140,248,.2); color: #c7d2fe; }
    .ad-doc-act { display: flex; gap: 8px; }
    .ad-doc.is-missing { background: transparent; border-style: dashed; }
    .ad-doc.is-missing:hover { border-color: var(--ad-border); box-shadow: none; }
    .ad-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 8px 14px; font-size: 13px; font-weight: 600; line-height: 1.2; border-radius: 8px; cursor: pointer; text-decoration: none; white-space: nowrap; color: var(--ad-text, #111827); background: var(--ad-soft, #f1f2fb); border: 1px solid var(--ad-border, #e3e6f0); transition: background .15s, border-color .15s; }
    .ad-btn:hover { border-color: var(--ad-primary, #243a8a); }
    .ad-btn-primary { background: var(--ad-primary, #243a8a); border-color: var(--ad-primary, #243a8a); color: #fff; }
    .ad-btn-primary:hover { filter: brightness(1.12); }
    .ad-btn:focus-visible { outline: 3px solid rgba(109,131,224,.55); outline-offset: 2px; }
    @media (max-width: 639px) {
        .ad-doc { grid-template-columns: auto minmax(0, 1fr); padding: 12px; gap: 12px; }
        .ad-doc-act { grid-column: 1 / -1; }
        .ad-doc-act .ad-btn { flex: 1 1 0; padding: 10px 12px; }
        .ad-doc-ico { width: 40px; height: 40px; font-size: 17px; }
    }

    /* pratinjau berkas (di atas modal detail, di bawah popup SweetAlert) */
    .ad-viewer { position: fixed; inset: 0; z-index: 99990; display: flex; flex-direction: column; background: rgba(8, 12, 28, .92); animation: adFade .2s ease; }
    .ad-viewer-bar { display: flex; align-items: center; gap: 8px; padding: 10px 14px; color: #fff; background: rgba(255,255,255,.06); border-bottom: 1px solid rgba(255,255,255,.12); }
    .ad-viewer-title { flex: 1; min-width: 0; font-size: 14px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ad-viewer .ad-btn { color: #fff; background: rgba(255,255,255,.12); border-color: transparent; padding: 8px 12px; }
    .ad-viewer .ad-btn:hover { background: rgba(255,255,255,.22); }
    .ad-viewer-body { flex: 1; min-height: 0; display: flex; align-items: center; justify-content: center; padding: 14px; }
    .ad-viewer-body img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px; background: #fff; }
    .ad-viewer-body iframe { width: 100%; height: 100%; border: 0; border-radius: 8px; background: #fff; }
    @media (max-width: 639px) { .ad-viewer-bar .ad-btn span { display: none; } .ad-viewer-body { padding: 8px; } }
</style>

<script>
    // dipanggil dari tombol detail di datatable (data-tw-toggle membuka modalnya)
    function showData(id) {
        return ApplicantDetail.load(id);
    }

    var ApplicantDetail = (function () {
        var URL_DETAIL = '{{ route("ppdb.applicant.detail", ":id") }}';
        var URL_ACCEPT = '{{ route("ppdb.applicant.accept", ":id") }}';
        var URL_REJECT = '{{ route("ppdb.applicant.reject", ":id") }}';
        var current = null;   // data pendaftar yang sedang dibuka

        /* ---------- helper ---------- */
        var dash  = '<span class="ad-dash">-</span>';
        var esc   = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
        var blank = function (v) { return v === null || v === undefined || v === ''; };
        var val   = function (v) { return blank(v) ? dash : esc(v); };
        var unit  = function (v, u) { return blank(v) ? dash : esc(v) + ' ' + u; };
        var url   = function (tpl, id) { return tpl.replace(':id', encodeURIComponent(id)); };

        var dateOnly = function (v) {
            if (blank(v)) { return dash; }
            var d = new Date(String(v).substring(0, 10) + 'T00:00:00');
            return isNaN(d) ? esc(v) : esc(d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }));
        };
        var dateTime = function (v) {
            if (blank(v)) { return dash; }
            var d = new Date(v);
            return isNaN(d) ? esc(v) : esc(d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
        };

        var f = function (label, html, full) {
            return '<div class="' + (full ? 'ad-f-full' : '') + '"><div class="ad-label">' + label + '</div><div class="ad-value">' + html + '</div></div>';
        };
        var fields = function (inner, three) { return '<div class="ad-fields' + (three ? ' ad-f3' : '') + '">' + inner + '</div>'; };
        var sub    = function (t) { return '<div class="ad-subhead">' + t + '</div>'; };
        var card   = function (icon, title, inner) {
            return '<div class="ad-card"><div class="ad-card-head"><div class="ad-card-title"><i class="fa ' + icon + '"></i>' + title + '</div></div>' + inner + '</div>';
        };
        var empty = '<div class="ad-empty">Belum ada data</div>';
        var anyFilled = function (a, keys) { return keys.some(function (k) { return !blank(a[k]); }); };

        var statusPill = function (a) {
            return '<span class="ad-pill ad-st-' + esc(a.status) + '">' + val(a.status_label) + '</span>';
        };

        /* ---------- blok data orang tua / wali ---------- */
        function person(a, p) {
            var keys = ['nama', 'nik', 'tahun_lahir', 'pendidikan', 'pekerjaan', 'penghasilan'].map(function (k) { return p + '_' + k; });
            if (!anyFilled(a, keys)) { return empty; }
            return fields(
                f('Nama', val(a[p + '_nama'])) + f('NIK', val(a[p + '_nik'])) + f('Tahun Lahir', val(a[p + '_tahun_lahir'])) +
                f('Pendidikan', val(a[p + '_pendidikan'])) + f('Pekerjaan', val(a[p + '_pekerjaan'])) + f('Penghasilan', val(a[p + '_penghasilan'])), true);
        }

        /* ---------- tab ---------- */
        function tabs(list) {
            var nav = '<div class="ad-nav">', pane = '';
            list.forEach(function (t, i) {
                var active = i === 0 ? ' active' : '';
                var badge = (t.badge === undefined || t.badge === null) ? '' : '<span class="ad-tab-badge' + (t.warn ? ' warn' : '') + '">' + t.badge + '</span>';
                nav += '<button type="button" class="ad-tab' + active + '" data-ad-target="' + t.id + '"><i class="fa ' + t.icon + '"></i>' + t.title + badge + '</button>';
                pane += '<div id="ad-pane-' + t.id + '" class="ad-pane' + active + '">' + t.content + '</div>';
            });
            return nav + '</div>' + pane;
        }

        $(document).off('click.ad').on('click.ad', '.ad-tab', function () {
            var $wrap = $(this).closest('.ad'), id = $(this).data('ad-target');
            $wrap.find('.ad-tab, .ad-pane').removeClass('active');
            $(this).addClass('active');
            $wrap.find('#ad-pane-' + id).addClass('active');
        });

        /* ---------- dokumen persyaratan ---------- */
        var fmtSize = function (b) {
            if (blank(b)) { return ''; }
            b = Number(b);
            if (b < 1024) { return b + ' B'; }
            if (b < 1048576) { return Math.round(b / 1024) + ' KB'; }
            return (b / 1048576).toFixed(1) + ' MB';
        };
        var fileKind = function (d) {
            var n = String(d.original_name || '').toLowerCase(), m = String(d.mime_type || '').toLowerCase();
            if (m.indexOf('pdf') > -1 || /\.pdf$/.test(n)) { return 'pdf'; }
            if (m.indexOf('image') === 0 || /\.(jpe?g|png|gif|webp)$/.test(n)) { return 'img'; }
            return 'file';
        };
        var kindIcon  = { pdf: 'fa-file-pdf', img: 'fa-file-image', file: 'fa-file-alt' };
        var kindLabel = { pdf: 'PDF', img: 'Gambar', file: 'Berkas' };

        function docRow(d, i) {
            var k = fileKind(d);
            var uploaded = blank(d.uploaded_at) ? '' : '<span><i class="fa fa-clock mr-1"></i>' + dateTime(d.uploaded_at) + '</span>';
            var chip = d.is_required ? '<span class="ad-chip ad-chip-req">Wajib</span>' : '<span class="ad-chip ad-chip-opt">Opsional</span>';
            var actions = d.exists
                ? '<button type="button" class="ad-btn ad-btn-primary" data-ad-doc="view" data-idx="' + i + '"><i class="fa fa-eye"></i>Lihat</button>' +
                  '<a class="ad-btn" href="' + esc(d.download_url) + '"><i class="fa fa-download"></i>Unduh</a>'
                : '<span class="ad-chip ad-chip-bad">File tidak ditemukan</span>';

            return '<div class="ad-doc"><div class="ad-doc-ico ad-k-' + k + '"><i class="fa ' + kindIcon[k] + '"></i></div>' +
                '<div class="ad-doc-main"><div class="ad-doc-name">' + val(d.name) + chip + '</div>' +
                    '<div class="ad-doc-meta"><span class="ad-doc-file" title="' + esc(d.original_name) + '">' + val(d.original_name) + '</span>' +
                    '<span>' + kindLabel[k] + (blank(d.size) ? '' : ' &middot; ' + fmtSize(d.size)) + '</span>' + uploaded + '</div></div>' +
                '<div class="ad-doc-act">' + actions + '</div></div>';
        }

        function missingRow(name) {
            return '<div class="ad-doc is-missing"><div class="ad-doc-ico ad-k-miss"><i class="fa fa-exclamation-triangle"></i></div>' +
                '<div class="ad-doc-main"><div class="ad-doc-name">' + val(name) + '<span class="ad-chip ad-chip-req">Wajib</span></div>' +
                '<div class="ad-doc-meta"><span>Belum diunggah oleh pendaftar</span></div></div>' +
                '<div class="ad-doc-act"><span class="ad-chip ad-chip-warn">Belum lengkap</span></div></div>';
        }

        function documentsPane(a) {
            var docs = a.documents || [], missing = a.missing_documents || [];
            if (!docs.length && !missing.length) {
                return card('fa-folder-open', 'Dokumen Persyaratan', '<div class="ad-empty">Pendaftar belum mengunggah dokumen</div>');
            }

            var reqUploaded = docs.filter(function (d) { return d.is_required; }).length;
            var reqTotal = reqUploaded + missing.length;
            var pct = reqTotal ? Math.round(reqUploaded / reqTotal * 100) : 100;
            var summary = '<div class="ad-docsum"><div class="ad-docsum-text">' +
                (reqTotal ? 'Dokumen wajib terunggah <b>' + reqUploaded + ' dari ' + reqTotal + '</b>' : '<b>' + docs.length + '</b> dokumen diunggah') +
                '</div>' + (reqTotal ? '<div class="ad-bar' + (pct === 100 ? ' done' : '') + '" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '"><span style="width:' + pct + '%"></span></div>' : '') + '</div>';

            var rows = docs.map(docRow).join('') + missing.map(missingRow).join('');
            return card('fa-folder-open', 'Dokumen Persyaratan', summary + '<div class="ad-doclist">' + rows + '</div>');
        }

        /* pratinjau berkas */
        function closeViewer() { $('.ad-viewer').remove(); }

        function openViewer(d) {
            closeViewer();
            var k = fileKind(d);
            var $body = $('<div class="ad-viewer-body">').append(
                k === 'img' ? $('<img>').attr({ src: d.view_url, alt: d.name || '' }) : $('<iframe>').attr({ src: d.view_url, title: d.name || 'Dokumen' })
            );
            var $bar = $('<div class="ad-viewer-bar">')
                .append($('<div class="ad-viewer-title">').text((d.name || 'Dokumen') + (d.original_name ? ' - ' + d.original_name : '')))
                .append($('<a class="ad-btn" target="_blank" rel="noopener"><i class="fa fa-external-link-alt"></i><span> Tab baru</span></a>').attr('href', d.view_url))
                .append($('<a class="ad-btn"><i class="fa fa-download"></i><span> Unduh</span></a>').attr('href', d.download_url))
                .append($('<button type="button" class="ad-btn ad-viewer-close" aria-label="Tutup pratinjau"><i class="fa fa-times"></i></button>'));
            $('<div class="ad-viewer" role="dialog" aria-modal="true">').append($bar).append($body).appendTo('body');
            $('.ad-viewer-close').trigger('focus');
        }

        $(document).off('click.addoc').on('click.addoc', '[data-ad-doc="view"]', function () {
            var d = current && current.documents ? current.documents[$(this).data('idx')] : null;
            if (d) { openViewer(d); }
        }).on('click.addoc', '.ad-viewer-close', closeViewer)
          .on('click.addoc', '.ad-viewer-body', function (e) { if (e.target === this) { closeViewer(); } });

        $(document).off('keydown.addoc').on('keydown.addoc', function (e) {
            if (e.key === 'Escape' && $('.ad-viewer').length) { e.stopImmediatePropagation(); closeViewer(); }
        });

        /* ---------- render ---------- */
        function tile(icon, bg, color, label, valueHtml) {
            return '<div class="ad-tile"><div class="ad-tile-ico" style="background:' + bg + ';color:' + color + '"><i class="fa ' + icon + '"></i></div>' +
                '<div style="min-width:0"><div class="ad-label-up">' + label + '</div><div class="ad-tile-val">' + valueHtml + '</div></div></div>';
        }

        function render(a) {
            var jurusan  = a.jurusan ? a.jurusan.nama_jurusan : null;
            var gelombang = a.registration_schedule ? a.registration_schedule.name : null;
            var initial  = a.nama_lengkap ? esc(a.nama_lengkap.trim().charAt(0).toUpperCase()) : '?';
            var waktu    = (blank(a.waktu_jam) && blank(a.waktu_menit)) ? dash : esc((a.waktu_jam || 0) + ' jam ' + (a.waktu_menit || 0) + ' menit');

            /* ===== header profil ===== */
            var html = '<div class="ad">' +
                '<div class="ad-card ad-top"><div class="ad-prof">' +
                    '<div class="ad-avatar">' + initial + '</div>' +
                    '<div class="ad-prof-body">' +
                        '<div class="ad-label-up">Nama Calon Peserta Didik</div>' +
                        '<div class="ad-name-row"><div class="ad-name">' + val(a.nama_lengkap) + '</div>' + statusPill(a) + '</div>' +
                        '<div class="ad-sub">NIK: ' + val(a.nik) + ' &middot; ' + val(a.asal_sekolah) + '</div>' +
                    '</div></div>' +
                    '<div class="ad-tiles">' +
                        tile('fa-graduation-cap', '#e0e7ff', '#243a8a', 'Jurusan Pilihan', val(jurusan)) +
                        tile('fa-layer-group', '#dcfce7', '#0b6b4b', 'Gelombang', val(gelombang)) +
                        tile('fa-calendar-alt', '#dbeafe', '#1e40af', 'Tanggal Daftar', dateTime(a.created_at)) +
                        tile('fa-phone', '#fef3c7', '#92400e', 'No. HP', val(a.no_hp)) +
                    '</div>' +
                '</div>';

            /* ===== tab: data pribadi ===== */
            var pribadi = card('fa-id-card', 'Identitas Diri', fields(
                f('Nama Lengkap', val(a.nama_lengkap)) + f('Jenis Kelamin', val(a.jenis_kelamin_label)) + f('Agama', val(a.agama)) +
                f('NIK', val(a.nik)) + f('No. Kartu Keluarga', val(a.no_kk)) + f('No. Akta Kelahiran', val(a.no_akta)) +
                f('Tempat Lahir', val(a.tempat_lahir)) + f('Tanggal Lahir', dateOnly(a.tanggal_lahir)) + f('Kewarganegaraan', val(a.kewarganegaraan)), true));

            var alamat = card('fa-map-marker-alt', 'Alamat', fields(
                f('Alamat', val(a.alamat), true) +
                f('RT', val(a.rt)) + f('RW', val(a.rw)) + f('Dusun', val(a.dusun)) +
                f('Kelurahan', val(a.kelurahan)) + f('Kecamatan', val(a.kecamatan)) + f('Kode Pos', val(a.kode_pos)), true));

            var kontak = card('fa-address-book', 'Kontak', fields(
                f('No. HP', val(a.no_hp)) +
                f('Email', a.email ? '<a class="ad-link" href="mailto:' + esc(a.email) + '">' + esc(a.email) + '</a>' : dash)));

            var list = [];
            list.push({ id: 'pribadi', icon: 'fa-user', title: 'Data Pribadi', content: pribadi + alamat + kontak });

            /* ===== tab: orang tua / wali ===== */
            list.push({ id: 'ortu', icon: 'fa-users', title: 'Orang Tua / Wali',
                content: card('fa-users', 'Orang Tua / Wali',
                    sub('Ayah') + person(a, 'ayah') + sub('Ibu') + person(a, 'ibu') + sub('Wali') + person(a, 'wali')) });

            /* ===== tab: fisik & transportasi ===== */
            list.push({ id: 'fisik', icon: 'fa-ruler', title: 'Fisik & Transportasi',
                content: card('fa-ruler', 'Fisik & Transportasi',
                    sub('Data Fisik') + fields(
                        f('Tinggi Badan', unit(a.tinggi_badan, 'cm')) + f('Berat Badan', unit(a.berat_badan, 'kg')) + f('Lingkar Kepala', unit(a.lingkar_kepala, 'cm')), true) +
                    sub('Transportasi') + fields(
                        f('Jarak ke Sekolah', unit(a.jarak_sekolah, 'km')) + f('Waktu Tempuh', waktu) + f('Jumlah Saudara', val(a.jumlah_saudara)), true)) });

            /* ===== tab: prestasi & kesejahteraan ===== */
            var adaPrestasi = anyFilled(a, ['prestasi_jenis', 'prestasi_tingkat', 'prestasi_nama', 'prestasi_tahun', 'prestasi_penyelenggara']);
            var adaProgram  = anyFilled(a, ['no_kks', 'no_pkh', 'no_kip']);
            list.push({ id: 'prestasi', icon: 'fa-trophy', title: 'Prestasi & Kesejahteraan',
                content: card('fa-trophy', 'Prestasi & Program Kesejahteraan',
                    sub('Prestasi') + (adaPrestasi ? fields(
                        f('Jenis Prestasi', val(a.prestasi_jenis)) + f('Tingkat', val(a.prestasi_tingkat)) + f('Tahun', val(a.prestasi_tahun)) +
                        f('Nama Prestasi', val(a.prestasi_nama)) + f('Penyelenggara', val(a.prestasi_penyelenggara)), true) : empty) +
                    sub('Program Kesejahteraan') + (adaProgram ? fields(
                        f('No. KKS', val(a.no_kks)) + f('No. PKH', val(a.no_pkh)) + f('No. KIP', val(a.no_kip)), true) : empty)) });

            /* ===== tab: asal sekolah ===== */
            list.push({ id: 'sekolah', icon: 'fa-school', title: 'Asal Sekolah',
                content: card('fa-school', 'Asal Sekolah', fields(
                    f('Asal Sekolah', val(a.asal_sekolah), true) + f('No. UN', val(a.no_un)) + f('No. Ijazah', val(a.no_ijazah)) + f('No. SKHUN', val(a.no_skhun)), true)) });

            /* ===== tab: dokumen ===== */
            var nMissing = (a.missing_documents || []).length;
            list.push({ id: 'dokumen', icon: 'fa-folder-open', title: 'Dokumen',
                badge: (a.documents || []).length, warn: nMissing > 0, content: documentsPane(a) });

            /* ===== tab: status & catatan ===== */
            list.push({ id: 'status', icon: 'fa-clipboard-check', title: 'Status & Catatan',
                content: card('fa-clipboard-check', 'Status Pendaftaran', fields(
                    f('Status Pendaftaran', statusPill(a)) + f('Tanggal Pendaftaran', dateTime(a.created_at)) +
                    f('Terakhir Diperbarui', dateTime(a.updated_at)) + f('Jurusan Pilihan', val(jurusan)) +
                    f('Gelombang Pendaftaran', val(gelombang)) +
                    f('Catatan Admin', blank(a.catatan_admin) ? dash : '<div class="ad-note">' + esc(a.catatan_admin) + '</div>', true))) });

            return html + tabs(list) + '</div>';
        }

        /* ---------- tombol aksi di header ---------- */
        function syncButtons(a) {
            // terima: selama belum "verified"; tolak: selama belum "rejected"
            $('#ad-btn-accept').css('display', a && a.status == 'pending' ? '' : 'none');
            $('#ad-btn-reject').css('display', a && a.status == 'pending' ? '' : 'none');
        }

        function load(id) {
            current = null;
            closeViewer();
            syncButtons(null);
            $('#show-body').html('<div class="text-center text-slate-500 py-10">Memuat data...</div>');

            $.getJSON(url(URL_DETAIL, id))
                .done(function (a) {
                    current = a;
                    $('#show-body').html(render(a));
                    syncButtons(a);
                })
                .fail(function () {
                    $('#show-body').html('<div class="text-center text-danger py-10">Gagal memuat data pendaftar.</div>');
                });

            return true;
        }

        /* ---------- terima / tolak ---------- */
        function send(endpoint, note) {
            $('#loading').removeClass('hide');
            return $.ajax({
                type: 'POST',
                url: url(endpoint, current.id),
                data: { catatan_admin: note || '' },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
            }).always(function () { $('#loading').addClass('hide'); });
        }

        function done(response) {
            Swal.fire('Berhasil', response.message, 'success');
            if ($.fn.DataTable.isDataTable('#datatable')) { $('#datatable').DataTable().ajax.reload(null, false); }
            load(current.id);   // segarkan isi modal + tombol sesuai status baru
        }

        function fail(xhr) {
            var r = xhr.responseJSON || {};
            var msg = r.message || 'Terjadi kesalahan.';
            if (r.errors) { msg = Object.keys(r.errors).map(function (k) { return r.errors[k][0]; }).join('\n'); }
            Swal.fire('Gagal', msg, 'error');
        }

        function accept() {
            if (!current) { return; }
            Swal.fire({
                title: 'Terima Pendaftaran?',
                text: current.nama_lengkap + ' akan ditandai sebagai Terverifikasi.',
                icon: 'question',
                input: 'textarea',
                inputLabel: 'Catatan (opsional)',
                inputAttributes: { maxlength: 1000 },
                showCancelButton: true,
                confirmButtonColor: '#0b6b4b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Terima',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) { send(URL_ACCEPT, result.value).done(done).fail(fail); }
            });
        }

        function reject() {
            if (!current) { return; }
            Swal.fire({
                title: 'Tolak Pendaftaran?',
                text: 'Pendaftaran ' + current.nama_lengkap + ' akan ditolak.',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Alasan penolakan',
                inputPlaceholder: 'Tulis alasan penolakan...',
                inputAttributes: { maxlength: 1000 },
                inputValidator: function (v) { if (!v || !v.trim()) { return 'Alasan penolakan wajib diisi.'; } },
                showCancelButton: true,
                confirmButtonColor: '#7f1034',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Tolak',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) { send(URL_REJECT, result.value).done(done).fail(fail); }
            });
        }

        return { load: load, accept: accept, reject: reject };
    })();
</script>