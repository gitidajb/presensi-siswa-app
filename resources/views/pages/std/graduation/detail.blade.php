<!-- BEGIN: Detail Kelulusan (khusus siswa lulus, berbeda dengan detail siswa aktif) -->
<div id="graduate-detail-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl gd-dialog">
        <div class="modal-content">
            <div class="intro-y box gd-shell">
                <div class="p-5">
                    <div class="flex items-center pb-4 mb-4">
                        <span class="gd-title-bar"></span>
                        <h2 class="font-medium text-lg mr-auto">Detail Kelulusan Siswa</h2>
                        <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24">Tutup</button>
                    </div>

                    <div id="graduate-detail-body">
                        <div class="text-center text-slate-500 py-10">Memuat data...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- END: Detail Kelulusan -->

<style>
    #graduate-detail-modal .gd-shell { background: #f3f7f4; }
    .dark #graduate-detail-modal .gd-shell { background: transparent; }
    @media (min-width: 1200px) {
        #graduate-detail-modal .gd-dialog { max-width: 1100px !important; width: 95vw !important; }
    }
    #graduate-detail-modal .gd {
        --gd-primary: #0b6b4b;
        --gd-bg: #ffffff;
        --gd-soft: #eef6f1;
        --gd-border: #dbe7df;
        --gd-label: #6b7280;
        --gd-text: #111827;
        --gd-muted: #9ca3af;
        --gd-danger: #b91c1c;
        --gd-warn: #b45309;
    }
    .dark #graduate-detail-modal .gd {
        --gd-bg: rgba(255,255,255,.04);
        --gd-soft: rgba(255,255,255,.06);
        --gd-border: rgba(255,255,255,.12);
        --gd-label: #94a3b8;
        --gd-text: #f1f5f9;
        --gd-muted: #64748b;
    }
    #graduate-detail-modal .gd-title-bar { width: 4px; height: 22px; border-radius: 4px; margin-right: 12px; background: #0b6b4b; }

    /* banner kelulusan */
    .gd-banner { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; gap: 18px; align-items: center; padding: 22px; border-radius: 14px; color: #fff; background: linear-gradient(120deg, #064e3b, #0b6b4b 55%, #16a37a); }
    .gd-avatar { width: 84px; height: 84px; flex: none; border-radius: 18px; overflow: hidden; border: 3px solid rgba(255,255,255,.7); background: #e5e7eb; }
    .gd-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gd-banner-body { flex: 1 1 260px; min-width: 0; }
    .gd-stamp { display: inline-flex; align-items: center; gap: 8px; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; padding: 4px 12px; border-radius: 9999px; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.45); }
    .gd-name { font-size: 24px; font-weight: 700; line-height: 1.2; margin-top: 6px; word-break: break-word; }
    .gd-banner-sub { margin-top: 4px; font-size: 13px; opacity: .9; display: flex; flex-wrap: wrap; gap: 4px 18px; }
    .gd-grad { text-align: right; flex: none; }
    .gd-grad-label { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
    .gd-grad-date { font-size: 18px; font-weight: 700; margin-top: 2px; }

    /* ringkasan */
    .gd-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-top: 16px; }
    .gd-tile { padding: 14px 16px; border-radius: 12px; background: var(--gd-bg); border: 1px solid var(--gd-border); border-left-width: 4px; }
    .gd-tile-label { font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--gd-label); }
    .gd-tile-val { margin-top: 4px; font-size: 24px; font-weight: 700; color: var(--gd-text); }
    .gd-tile-sub { font-size: 12px; color: var(--gd-label); margin-top: 2px; }
    .gd-t-vio { border-left-color: #dc2626; } .gd-t-ach { border-left-color: #16a34a; } .gd-t-sp { border-left-color: #d97706; } .gd-t-cls { border-left-color: #2563eb; }

    /* tab */
    .gd-nav { display: flex; gap: 4px; padding: 8px; margin: 16px 0; overflow-x: auto; flex-wrap: nowrap; background: var(--gd-bg); border: 1px solid var(--gd-border); border-radius: 14px; scrollbar-width: thin; }
    .gd-tab { flex: none; display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; padding: 10px 16px; font-size: 13px; font-weight: 500; color: var(--gd-text); border: 0; border-radius: 8px; background: transparent; cursor: pointer; }
    .gd-tab:hover { background: var(--gd-soft); }
    .gd-tab.active { background: var(--gd-primary); color: #fff; font-weight: 600; }
    .gd-count { font-size: 11px; font-weight: 700; padding: 1px 8px; border-radius: 9999px; background: var(--gd-soft); color: var(--gd-primary); }
    .gd-tab.active .gd-count { background: rgba(255,255,255,.25); color: #fff; }
    .gd-pane { display: none; }
    .gd-pane.active { display: block; animation: gdFade .25s ease; }
    @keyframes gdFade { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: none; } }

    /* kartu & field */
    .gd-card { background: var(--gd-bg); border: 1px solid var(--gd-border); border-radius: 14px; padding: 20px 22px; }
    .gd-card + .gd-card { margin-top: 16px; }
    .gd-card-title { font-size: 16px; font-weight: 600; color: var(--gd-text); margin-bottom: 14px; display: flex; align-items: center; gap: 10px; }
    .gd-card-title i { color: var(--gd-primary); }
    .gd-fields { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px 28px; }
    @media (min-width: 640px) { .gd-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .gd-fields.gd-f3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .gd-f-full { grid-column: 1 / -1; }
    .gd-label { font-size: 12.5px; color: var(--gd-label); margin-bottom: 3px; }
    .gd-value { font-size: 15px; font-weight: 600; color: var(--gd-text); word-break: break-word; }
    .gd-dash { color: var(--gd-muted); font-weight: 400; }
    .gd-empty { text-align: center; padding: 26px; border-radius: 10px; border: 1px dashed var(--gd-border); color: var(--gd-muted); font-size: 13px; }
    .gd-link { color: var(--gd-primary); font-weight: 500; text-decoration: none; }
    .gd-link:hover { text-decoration: underline; }

    /* timeline riwayat */
    .gd-rec { background: var(--gd-bg); border: 1px solid var(--gd-border); border-left: 4px solid var(--gd-muted); border-radius: 12px; padding: 16px 18px; }
    .gd-rec + .gd-rec { margin-top: 14px; }
    .gd-rec.vio { border-left-color: #dc2626; } .gd-rec.ach { border-left-color: #16a34a; } .gd-rec.sp { border-left-color: #d97706; }
    .gd-rec-top { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; }
    .gd-rec-title { font-size: 15px; font-weight: 600; color: var(--gd-text); margin-right: auto; }
    .gd-rec-desc { margin-top: 8px; font-size: 14px; color: var(--gd-text); white-space: pre-line; word-break: break-word; }
    .gd-rec-meta { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 4px 18px; font-size: 12px; color: var(--gd-label); }
    .gd-pill { font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; white-space: nowrap; }
    .gd-pts { font-size: 12px; font-weight: 700; padding: 3px 12px; border-radius: 9999px; color: #fff; }
    .gd-pts-neg { background: #dc2626; } .gd-pts-pos { background: #16a34a; } .gd-pts-off { background: #9ca3af; }
    .gd-st-dibuat { background: #e2e8f0; color: #475569; } .gd-st-ditinjau { background: #dbeafe; color: #1d4ed8; }
    .gd-st-approve { background: #dcfce7; color: #15803d; } .gd-st-reject { background: #fee2e2; color: #b91c1c; }
    .gd-st-dibina { background: #fef3c7; color: #b45309; } .gd-st-selesai { background: #ccfbf1; color: #0f766e; }
    .gd-st-info { background: #e0e7ff; color: #3730a3; }

    .gd-sub { margin: 14px 0 8px; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--gd-label); }
    .gd-hist { margin: 0; padding: 0 0 0 14px; list-style: none; border-left: 2px solid var(--gd-border); }
    .gd-hist li { position: relative; padding: 0 0 12px 14px; font-size: 13px; color: var(--gd-text); }
    .gd-hist li::before { content: ""; position: absolute; left: -22px; top: 4px; width: 10px; height: 10px; border-radius: 50%; background: var(--gd-primary); border: 2px solid var(--gd-bg); }
    .gd-hist-time { font-size: 12px; color: var(--gd-label); margin-left: 6px; }
    .gd-hist-note { margin-top: 3px; font-size: 12.5px; color: var(--gd-label); white-space: pre-line; }
    .gd-minute { margin-top: 8px; padding: 12px 14px; border-radius: 10px; background: var(--gd-soft); border: 1px solid var(--gd-border); font-size: 13px; color: var(--gd-text); }
    .gd-minute b { font-weight: 600; }

    .gd-table-wrap { overflow-x: auto; }
    .gd-table { width: 100%; border-collapse: collapse; font-size: 13.5px; color: var(--gd-text); }
    .gd-table th { text-align: left; padding: 10px 12px; font-size: 12px; color: var(--gd-label); border-bottom: 1px solid var(--gd-border); white-space: nowrap; }
    .gd-table td { padding: 10px 12px; border-bottom: 1px solid var(--gd-border); vertical-align: top; }
</style>

<script>
    // dipanggil dari tombol di datatable "Daftar Siswa Lulus" (data-tw-toggle membuka modalnya)
    function showGraduate(id) {
        return GraduateDetail.load(id);
    }

    var GraduateDetail = (function () {
        var URL_DETAIL = '{{ route("std.student.graduation.detail", ":id") }}';
        var URL_MINUTE = '{{ route("edu.student-violation.minute", ["id" => "__ID__"]) }}';   // cetak berita acara (id = id berita acara)
        var URL_SP     = '{{ route("edu.student-sp-letter.letter", ["id" => "__ID__"]) }}';   // cetak surat peringatan
        var STORAGE    = '{{ asset("storage") }}/';

        var VIO_STATUS = { dibuat: 'Dibuat', ditinjau: 'Ditinjau', approve: 'Approve', reject: 'Reject', dibina: 'Dibina', selesai: 'Selesai' };
        var ACH_STATUS = { dibuat: 'Dibuat', ditinjau: 'Ditinjau', approve: 'Approve', reject: 'Reject', selesai: 'Selesai' };
        var SP_STATUS  = { draft: 'Draft', published: 'Terbit', acknowledged: 'Diterima', revoked: 'Dicabut' };
        var MIN_STATUS = { scheduled: 'Terjadwal', in_progress: 'Berlangsung', completed: 'Selesai', escalated: 'Dieskalasi' };
        var VIO_COUNTED = ['approve', 'dibina', 'selesai'];
        var ACH_COUNTED = ['approve', 'selesai'];
        var PARENT_LABEL = { father: 'Ayah', mother: 'Ibu', guardian: 'Wali' };

        /* ---------- helper ---------- */
        var dash  = '<span class="gd-dash">-</span>';
        var esc   = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
        var blank = function (v) { return v === null || v === undefined || v === ''; };
        var val   = function (v) { return blank(v) ? dash : esc(v); };
        var link  = function (tpl, id) { return tpl.replace('__ID__', encodeURIComponent(id)); };
        var toDate = function (v) { return new Date(String(v).replace(' ', 'T')); };
        var date = function (v) {
            if (blank(v)) { return dash; }
            var d = toDate(v);
            return isNaN(d) ? esc(v) : esc(d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }));
        };
        var dateTime = function (v) {
            if (blank(v)) { return '-'; }
            var d = toDate(v);
            return isNaN(d) ? esc(v) : esc(d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
        };
        var f = function (label, html, full) {
            return '<div class="' + (full ? 'gd-f-full' : '') + '"><div class="gd-label">' + label + '</div><div class="gd-value">' + html + '</div></div>';
        };
        var fields = function (inner, three) { return '<div class="gd-fields' + (three ? ' gd-f3' : '') + '">' + inner + '</div>'; };
        var card = function (icon, title, inner) {
            return '<div class="gd-card"><div class="gd-card-title"><i class="fa ' + icon + '"></i>' + title + '</div>' + inner + '</div>';
        };
        var empty = function (t) { return '<div class="gd-empty">' + t + '</div>'; };
        var pill = function (status, labels) { return '<span class="gd-pill gd-st-' + esc(status) + '">' + esc(labels[status] || status || '-') + '</span>'; };
        // url = URL dari server (mengikuti MEDIA_DISK, mis. Google Drive); tanpa url dipakai path lokal di storage
        var evidenceLink = function (path, label, url) {
            return blank(path) ? '' : '<a class="gd-link" target="_blank" rel="noopener" href="' + esc(!blank(url) ? url : STORAGE + path) + '"><i class="fa fa-paperclip mr-1"></i>' + label + '</a>';
        };
        var period = function (r) {
            var t = [r.academic_year, r.semester].filter(function (x) { return !blank(x); }).join(' / ');
            return blank(t) ? '' : '<span>Periode: ' + esc(t) + '</span>';
        };

        /* ---------- histori status (timeline) ---------- */
        function history(list) {
            if (!list || !list.length) { return '<div class="gd-hist-note">Belum ada histori status.</div>'; }
            return '<ul class="gd-hist">' + list.map(function (h) {
                var notes = [];
                if (!blank(h.system_note)) { notes.push(esc(h.system_note)); }
                if (!blank(h.note)) { notes.push(esc(h.note)); }
                var ev = evidenceLink(h.evidence_path, 'Bukti', h.evidence_url);
                return '<li><b>' + esc(h.status) + '</b><span class="gd-hist-time">' + dateTime(h.at) + (blank(h.by) ? '' : ' &middot; ' + esc(h.by)) + '</span>' +
                    (notes.length ? '<div class="gd-hist-note">' + notes.join('<br>') + '</div>' : '') +
                    (ev ? '<div class="gd-hist-note">' + ev + '</div>' : '') + '</li>';
            }).join('') + '</ul>';
        }

        /* ---------- pelanggaran ---------- */
        function minutes(list) {
            if (!list || !list.length) { return ''; }
            return '<div class="gd-sub">Berita Acara Pembinaan (' + list.length + ')</div>' + list.map(function (m) {
                return '<div class="gd-minute"><b>' + val(m.document_number) + '</b> &middot; ' + dateTime(m.session_at) + ' &middot; ' + esc(MIN_STATUS[m.status] || m.status || '-') +
                    (blank(m.problem_description) ? '' : '<div style="margin-top:6px"><b>Masalah:</b> ' + esc(m.problem_description) + '</div>') +
                    (blank(m.counseling_result) ? '' : '<div style="margin-top:4px"><b>Hasil:</b> ' + esc(m.counseling_result) + '</div>') +
                    (blank(m.action_agreement) ? '' : '<div style="margin-top:4px"><b>Kesepakatan:</b> ' + esc(m.action_agreement) + '</div>') +
                    '<div style="margin-top:6px"><a class="gd-link" target="_blank" rel="noopener" href="' + esc(link(URL_MINUTE, m.id)) + '"><i class="fa fa-print mr-1"></i>Cetak Berita Acara</a></div></div>';
            }).join('');
        }

        function violationRec(v) {
            var counted = VIO_COUNTED.indexOf(v.status) > -1;
            return '<div class="gd-rec vio"><div class="gd-rec-top"><div class="gd-rec-title">' + val(v.category) +
                (blank(v.severity) ? '' : ' <span class="gd-pill gd-st-info" style="margin-left:6px">' + esc(v.severity) + '</span>') + '</div>' +
                pill(v.status, VIO_STATUS) + '<span class="gd-pts ' + (counted ? 'gd-pts-neg' : 'gd-pts-off') + '">' + (counted ? '-' : '') + esc(v.point) + ' Poin</span></div>' +
                '<div class="gd-rec-desc">' + val(v.description) + '</div>' +
                (blank(v.action_taken) ? '' : '<div class="gd-rec-desc"><b>Tindakan:</b> ' + esc(v.action_taken) + '</div>') +
                '<div class="gd-rec-meta"><span>' + dateTime(v.occurred_at) + '</span>' + period(v) + (blank(v.category_code) ? '' : '<span>Kode: ' + esc(v.category_code) + '</span>') + '<span>' + evidenceLink(v.evidence_path, 'Bukti Pelanggaran', v.evidence_url) + '</span></div>' +
                '<div class="gd-sub">Histori Status (' + (v.statuses || []).length + ')</div>' + history(v.statuses) +
                minutes(v.minutes) + '</div>';
        }

        /* ---------- prestasi ---------- */
        function achievementRec(a) {
            var counted = ACH_COUNTED.indexOf(a.status) > -1;
            return '<div class="gd-rec ach"><div class="gd-rec-top"><div class="gd-rec-title">' + val(a.category) +
                (blank(a.severity) ? '' : ' <span class="gd-pill gd-st-info" style="margin-left:6px">' + esc(a.severity) + '</span>') + '</div>' +
                pill(a.status, ACH_STATUS) + '<span class="gd-pts ' + (counted ? 'gd-pts-pos' : 'gd-pts-off') + '">' + (counted ? '+' : '') + esc(a.point) + ' Poin</span></div>' +
                '<div class="gd-rec-desc">' + val(a.description) + '</div>' +
                '<div class="gd-rec-meta"><span>' + dateTime(a.occurred_at) + '</span>' + period(a) + (blank(a.category_code) ? '' : '<span>Kode: ' + esc(a.category_code) + '</span>') + '<span>' + evidenceLink(a.evidence_path, 'Bukti Prestasi') + '</span></div>' +
                '<div class="gd-sub">Histori Status (' + (a.statuses || []).length + ')</div>' + history(a.statuses) + '</div>';
        }

        /* ---------- surat peringatan ---------- */
        function spRec(l) {
            return '<div class="gd-rec sp"><div class="gd-rec-top"><div class="gd-rec-title">' + val(l.rule_code) + ' &middot; ' + val(l.letter_number) + '</div>' +
                '<span class="gd-pill gd-st-dibina">' + esc(SP_STATUS[l.status] || l.status || '-') + '</span></div>' +
                (blank(l.rule_description) ? '' : '<div class="gd-rec-desc">' + esc(l.rule_description) + '</div>') +
                (blank(l.reason) ? '' : '<div class="gd-rec-desc"><b>Alasan:</b> ' + esc(l.reason) + '</div>') +
                '<div class="gd-rec-meta"><span>Terbit: ' + date(l.issued_at) + '</span>' + period(l) +
                '<span><a class="gd-link" target="_blank" rel="noopener" href="' + esc(link(URL_SP, l.id)) + '"><i class="fa fa-print mr-1"></i>Cetak Surat</a></span></div></div>';
        }

        function list(items, render, emptyText) {
            return items && items.length ? items.map(render).join('') : empty(emptyText);
        }

        /* ---------- tab ---------- */
        function tabs(items) {
            var nav = '<div class="gd-nav">', pane = '';
            items.forEach(function (t, i) {
                var active = i === 0 ? ' active' : '';
                nav += '<button type="button" class="gd-tab' + active + '" data-gd-target="' + t.id + '"><i class="fa ' + t.icon + '"></i>' + t.title +
                    (t.count == null ? '' : ' <span class="gd-count">' + t.count + '</span>') + '</button>';
                pane += '<div id="gd-pane-' + t.id + '" class="gd-pane' + active + '">' + t.content + '</div>';
            });
            return nav + '</div>' + pane;
        }

        $(document).off('click.gd').on('click.gd', '.gd-tab', function () {
            var $wrap = $(this).closest('.gd'), id = $(this).data('gd-target');
            $wrap.find('.gd-tab, .gd-pane').removeClass('active');
            $(this).addClass('active');
            $wrap.find('#gd-pane-' + id).addClass('active');
        });

        function tile(cls, label, value, sub) {
            return '<div class="gd-tile ' + cls + '"><div class="gd-tile-label">' + label + '</div><div class="gd-tile-val">' + value + '</div>' +
                (sub ? '<div class="gd-tile-sub">' + sub + '</div>' : '') + '</div>';
        }

        /* ---------- render ---------- */
        function render(d) {
            var s = d.student, m = d.summary;
            var avatar = s.avatar_url || (STORAGE + 'avatar/user.png');
            var gender = s.gender === 'L' ? 'Laki-laki' : (s.gender === 'P' ? 'Perempuan' : null);
            var addr = s.address;

            var html = '<div class="gd">' +
                '<div class="gd-banner">' +
                    '<div class="gd-avatar"><img alt="Foto" src="' + esc(avatar) + '"></div>' +
                    '<div class="gd-banner-body">' +
                        '<span class="gd-stamp"><i class="fa fa-graduation-cap"></i>Lulus</span>' +
                        '<div class="gd-name">' + val(s.name) + '</div>' +
                        '<div class="gd-banner-sub"><span>NIS: ' + val(s.nipd) + '</span><span>NISN: ' + val(s.nisn) + '</span><span>Kelas terakhir: ' + val(s.last_class) + '</span></div>' +
                    '</div>' +
                    '<div class="gd-grad"><div class="gd-grad-label">Tanggal Lulus</div><div class="gd-grad-date">' + date(s.graduated_at) + '</div></div>' +
                '</div>' +
                '<div class="gd-tiles">' +
                    tile('gd-t-vio', 'Pelanggaran', esc(m.violation_total), 'Total poin tercatat: ' + esc(m.violation_points)) +
                    tile('gd-t-ach', 'Prestasi', esc(m.achievement_total), 'Total poin tercatat: ' + esc(m.achievement_points)) +
                    tile('gd-t-sp', 'Surat Peringatan', esc(m.sp_total), 'Seluruh SP selama bersekolah') +
                    tile('gd-t-cls', 'Riwayat Kelas', esc((d.classes || []).length), 'Kelas yang pernah diikuti') +
                '</div>';

            var parents = (s.parents || []).filter(function (p) { return !blank(p.name); });

            var biodata =
                card('fa-id-card', 'Identitas', fields(
                    f('Nama Lengkap', val(s.name)) + f('Jenis Kelamin', val(gender)) + f('Agama', val(s.religion)) +
                    f('NIK', val(s.nik)) + f('Kode', val(s.code)) + f('Asal Sekolah', val(s.school_origin)) +
                    f('Tempat Lahir', val(s.birth_place)) + f('Tanggal Lahir', date(s.birth_date)) + f('No. Telp', val(s.mobile)) +
                    f('Email', val(s.email), true), true)) +
                card('fa-map-marker-alt', 'Alamat', addr ? fields(
                    f('Alamat', val(addr.address), true) +
                    f('RT / RW', (addr.rt || addr.rw) ? esc(addr.rt || '-') + ' / ' + esc(addr.rw || '-') : dash) + f('Desa / Kelurahan', val(addr.village)) + f('Kecamatan', val(addr.district)) +
                    f('Kabupaten / Kota', val(addr.regency)) + f('Provinsi', val(addr.province)), true) : empty('Belum ada data alamat.')) +
                card('fa-users', 'Orang Tua / Wali', parents.length ? fields(parents.map(function (p) {
                    return f(esc(PARENT_LABEL[p.relationship] || p.relationship), val(p.name) + (blank(p.occupation) ? '' : ' <span class="gd-dash">(' + esc(p.occupation) + ')</span>'));
                }).join(''), true) : empty('Belum ada data orang tua / wali.'));

            var classes = (d.classes || []).length
                ? '<div class="gd-table-wrap"><table class="gd-table"><thead><tr><th>Kelas</th><th>Tahun Ajaran</th><th>Semester</th></tr></thead><tbody>' +
                    d.classes.map(function (c) { return '<tr><td>' + val(c.class) + '</td><td>' + val(c.academic_year) + '</td><td>' + val(c.semester) + '</td></tr>'; }).join('') + '</tbody></table></div>'
                : empty('Belum ada riwayat kelas.');

            var ringkasan =
                card('fa-triangle-exclamation', 'Pelanggaran Terakhir', d.violations.length ? violationRec(d.violations[0]) : empty('Tidak ada catatan pelanggaran.')) +
                card('fa-trophy', 'Prestasi Terakhir', d.achievements.length ? achievementRec(d.achievements[0]) : empty('Tidak ada catatan prestasi.'));

            var items = [
                { id: 'ringkasan', icon: 'fa-chart-pie', title: 'Ringkasan', content: ringkasan },
                { id: 'pelanggaran', icon: 'fa-triangle-exclamation', title: 'Riwayat Pelanggaran', count: d.violations.length,
                  content: list(d.violations, violationRec, 'Tidak ada catatan pelanggaran selama bersekolah.') },
                { id: 'prestasi', icon: 'fa-trophy', title: 'Riwayat Prestasi', count: d.achievements.length,
                  content: list(d.achievements, achievementRec, 'Tidak ada catatan prestasi selama bersekolah.') },
                { id: 'sp', icon: 'fa-envelope-open-text', title: 'Surat Peringatan', count: d.sp_letters.length,
                  content: list(d.sp_letters, spRec, 'Tidak ada surat peringatan.') },
                { id: 'kelas', icon: 'fa-school', title: 'Riwayat Kelas', count: (d.classes || []).length, content: card('fa-school', 'Riwayat Kelas', classes) },
                { id: 'biodata', icon: 'fa-user', title: 'Biodata Singkat', content: biodata }
            ];

            return html + tabs(items) + '</div>';
        }

        function load(id) {
            $('#graduate-detail-body').html('<div class="text-center text-slate-500 py-10">Memuat data...</div>');

            $.getJSON(URL_DETAIL.replace(':id', encodeURIComponent(id)))
                .done(function (res) {
                    if (res.status === false || !res.data) {
                        $('#graduate-detail-body').html('<div class="text-center text-danger py-10">' + esc(res.message || 'Data siswa lulus tidak ditemukan.') + '</div>');
                        return;
                    }
                    $('#graduate-detail-body').html(render(res.data));
                })
                .fail(function () {
                    $('#graduate-detail-body').html('<div class="text-center text-danger py-10">Gagal memuat detail kelulusan.</div>');
                });

            return true;
        }

        return { load: load };
    })();
</script>