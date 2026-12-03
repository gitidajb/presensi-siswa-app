@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
<style>
    .imp { --imp-accent: #4f46e5; --imp-accent-soft: #eef2ff; --imp-ok: #059669; --imp-ok-soft: #ecfdf5; --imp-bad: #dc2626; --imp-bad-soft: #fef2f2;
           --imp-warn: #d97706; --imp-warn-soft: #fffbeb; --imp-text: #0f172a; --imp-muted: #64748b; --imp-line: #e2e8f0; --imp-card: #fff; --imp-bg: #f8fafc; }
    .dark .imp { --imp-accent-soft: rgba(99,102,241,.16); --imp-ok-soft: rgba(5,150,105,.16); --imp-bad-soft: rgba(220,38,38,.16); --imp-warn-soft: rgba(217,119,6,.16);
                 --imp-text: #e2e8f0; --imp-muted: #94a3b8; --imp-line: rgba(148,163,184,.25); --imp-card: rgba(30,41,59,.6); --imp-bg: rgba(15,23,42,.5); }
    .imp, .imp * { box-sizing: border-box; }
    .imp { color: var(--imp-text); padding-bottom: 3rem; }
    .imp-hero { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; margin-top: 1.25rem; }
    .imp-hero h1 { font-size: 1.5rem; font-weight: 700; letter-spacing: -.01em; margin: 0; }
    .imp-hero p { color: var(--imp-muted); margin: .25rem 0 0; font-size: .925rem; }

    .imp-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; padding: .625rem 1.1rem; border-radius: .75rem; font-weight: 600; font-size: .875rem;
               border: 1px solid transparent; cursor: pointer; transition: all .15s ease; text-decoration: none; line-height: 1.25; white-space: nowrap; }
    .imp-btn:disabled { opacity: .5; cursor: not-allowed; }
    .imp-btn-primary { background: var(--imp-accent); color: #fff; box-shadow: 0 6px 16px -6px rgba(79,70,229,.6); }
    .imp-btn-primary:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); }
    .imp-btn-ok { background: var(--imp-ok); color: #fff; box-shadow: 0 6px 16px -6px rgba(5,150,105,.6); }
    .imp-btn-ok:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); }
    .imp-btn-ghost { background: var(--imp-card); color: var(--imp-text); border-color: var(--imp-line); }
    .imp-btn-ghost:hover:not(:disabled) { border-color: var(--imp-accent); color: var(--imp-accent); }
    .imp-btn-sm { padding: .45rem .8rem; font-size: .8rem; border-radius: .6rem; }

    /* stepper */
    .imp-steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; margin-top: 1.5rem; }
    .imp-step { display: flex; align-items: center; gap: .75rem; padding: .85rem 1rem; background: var(--imp-card); border: 1px solid var(--imp-line); border-radius: 1rem; transition: all .2s; }
    .imp-step-no { flex: none; width: 2rem; height: 2rem; border-radius: 999px; display: grid; place-items: center; font-weight: 700; font-size: .85rem; background: var(--imp-bg); color: var(--imp-muted); border: 1px solid var(--imp-line); }
    .imp-step b { display: block; font-size: .875rem; line-height: 1.2; }
    .imp-step small { color: var(--imp-muted); font-size: .75rem; }
    .imp-step.is-active { border-color: var(--imp-accent); box-shadow: 0 0 0 3px var(--imp-accent-soft); }
    .imp-step.is-active .imp-step-no { background: var(--imp-accent); color: #fff; border-color: var(--imp-accent); }
    .imp-step.is-done .imp-step-no { background: var(--imp-ok); color: #fff; border-color: var(--imp-ok); }

    .imp-card { background: var(--imp-card); border: 1px solid var(--imp-line); border-radius: 1.1rem; padding: 1.4rem; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .imp-card h2 { font-size: 1.05rem; font-weight: 700; margin: 0 0 .25rem; display: flex; align-items: center; gap: .5rem; }
    .imp-card .imp-sub { color: var(--imp-muted); font-size: .875rem; margin-bottom: 1rem; }
    .imp-grid { display: grid; grid-template-columns: 1fr 1.25fr; gap: 1.25rem; margin-top: 1.25rem; }

    .imp-tips { list-style: none; padding: 0; margin: 1rem 0 0; display: grid; gap: .55rem; font-size: .85rem; color: var(--imp-muted); }
    .imp-tips li { display: flex; gap: .6rem; align-items: flex-start; }
    .imp-tips i { color: var(--imp-accent); margin-top: .2rem; }
    .imp-tips b { color: var(--imp-text); }

    /* dropzone */
    .imp-drop { border: 2px dashed var(--imp-line); border-radius: 1rem; padding: 2rem 1rem; text-align: center; background: var(--imp-bg); cursor: pointer; transition: all .2s; }
    .imp-drop:hover, .imp-drop.is-over { border-color: var(--imp-accent); background: var(--imp-accent-soft); }
    .imp-drop-ico { width: 3.5rem; height: 3.5rem; border-radius: 1rem; margin: 0 auto .75rem; display: grid; place-items: center; background: var(--imp-accent-soft); color: var(--imp-accent); font-size: 1.4rem; }
    .imp-drop b { display: block; }
    .imp-drop small { color: var(--imp-muted); }
    .imp-file { display: none; align-items: center; gap: .75rem; margin-top: .9rem; padding: .7rem .9rem; border: 1px solid var(--imp-line); border-radius: .85rem; background: var(--imp-card); }
    .imp-file.is-on { display: flex; }
    .imp-file i.fa-file-excel { color: var(--imp-ok); font-size: 1.4rem; }
    .imp-file-name { font-weight: 600; font-size: .875rem; word-break: break-all; }
    .imp-file small { color: var(--imp-muted); }
    .imp-file-x { margin-left: auto; background: none; border: 0; color: var(--imp-muted); cursor: pointer; font-size: 1rem; padding: .25rem; }
    .imp-file-x:hover { color: var(--imp-bad); }
    .imp-actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1rem; }

    /* referensi kode */
    .imp-ref { margin-top: 1.25rem; }
    .imp-ref summary { cursor: pointer; font-weight: 600; font-size: .9rem; list-style: none; display: flex; align-items: center; gap: .5rem; }
    .imp-ref summary::-webkit-details-marker { display: none; }
    .imp-ref[open] summary .fa-chevron-down { transform: rotate(180deg); }
    .imp-ref summary .fa-chevron-down { transition: transform .2s; margin-left: auto; color: var(--imp-muted); }
    .imp-ref-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-top: 1rem; }
    .imp-chips { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .5rem; }
    .imp-chip { padding: .25rem .6rem; border-radius: 999px; font-size: .75rem; background: var(--imp-bg); border: 1px solid var(--imp-line); }
    .imp-chip b { color: var(--imp-accent); }
    .imp-ref h4 { font-size: .8rem; text-transform: uppercase; letter-spacing: .05em; color: var(--imp-muted); margin: 0; }

    /* preview */
    #imp-preview { display: none; margin-top: 1.25rem; }
    .imp-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; margin-bottom: 1rem; }
    .imp-stat { padding: .9rem 1.1rem; border-radius: 1rem; border: 1px solid var(--imp-line); background: var(--imp-card); }
    .imp-stat small { color: var(--imp-muted); font-size: .75rem; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; }
    .imp-stat strong { display: block; font-size: 1.7rem; line-height: 1.2; }
    .imp-stat.ok strong { color: var(--imp-ok); } .imp-stat.bad strong { color: var(--imp-bad); }

    .imp-toolbar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; margin-bottom: .85rem; }
    .imp-tabs { display: inline-flex; padding: .25rem; background: var(--imp-bg); border: 1px solid var(--imp-line); border-radius: .85rem; gap: .15rem; }
    .imp-tab { border: 0; background: none; padding: .45rem .85rem; border-radius: .65rem; font-size: .8rem; font-weight: 600; color: var(--imp-muted); cursor: pointer; }
    .imp-tab.is-on { background: var(--imp-card); color: var(--imp-text); box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .imp-tab span { margin-left: .3rem; padding: .05rem .4rem; border-radius: 999px; background: var(--imp-line); font-size: .7rem; }
    .imp-tab[data-tab="bad"].is-on span { background: var(--imp-bad-soft); color: var(--imp-bad); }
    .imp-tab[data-tab="ok"].is-on span { background: var(--imp-ok-soft); color: var(--imp-ok); }
    .imp-search { position: relative; flex: 1 1 220px; max-width: 320px; }
    .imp-search i { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: var(--imp-muted); font-size: .8rem; }
    .imp-search input { width: 100%; padding: .55rem .8rem .55rem 2.1rem; border: 1px solid var(--imp-line); border-radius: .75rem; background: var(--imp-card); color: var(--imp-text); font-size: .85rem; }
    .imp-search input:focus { outline: none; border-color: var(--imp-accent); box-shadow: 0 0 0 3px var(--imp-accent-soft); }
    .imp-hint { font-size: .8rem; color: var(--imp-muted); display: flex; align-items: center; gap: .4rem; margin-bottom: .6rem; }

    .imp-wrap { position: relative; max-height: 66vh; overflow: auto; border: 1px solid var(--imp-line); border-radius: .9rem; background: var(--imp-card); }
    table.imp-table { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; font-size: .8rem; }
    .imp-table th, .imp-table td { padding: 0; border-bottom: 1px solid var(--imp-line); border-right: 1px solid var(--imp-line); white-space: nowrap; background: var(--imp-card); }
    .imp-table thead th { position: sticky; z-index: 3; background: var(--imp-bg); color: var(--imp-muted); font-weight: 700; padding: .55rem .7rem; text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; }
    .imp-table thead tr:nth-child(1) th { top: 0; text-align: center; color: var(--imp-accent); background: var(--imp-accent-soft); }
    .imp-table thead tr:nth-child(2) th { top: 33px; }
    .imp-table thead th.imp-rs { top: 0; z-index: 5; vertical-align: middle; }
    .imp-table .s1, .imp-table .s2 { position: sticky; z-index: 2; }
    .imp-table thead .s1, .imp-table thead .s2 { z-index: 6; }
    .imp-table .s1 { left: 0; width: 56px; min-width: 56px; text-align: center; }
    .imp-table .s2 { left: 56px; width: 104px; min-width: 104px; box-shadow: 2px 0 4px -2px rgba(15,23,42,.18); }
    .imp-table td.s1 { color: var(--imp-muted); font-weight: 600; padding: .5rem; }
    .imp-table td.s2 { padding: .4rem .55rem; }
    .imp-table td.imp-note { min-width: 260px; max-width: 360px; white-space: normal; padding: .45rem .7rem; font-size: .75rem; color: var(--imp-bad); line-height: 1.35; }
    .imp-table td.imp-note.is-ok { color: var(--imp-muted); }
    .imp-table td[data-k] { padding: .5rem .7rem; outline: none; cursor: text; min-width: 130px; max-width: 320px; overflow: hidden; text-overflow: ellipsis; }
    .imp-table td[data-k]:focus { white-space: normal; box-shadow: inset 0 0 0 2px var(--imp-accent); background: var(--imp-accent-soft); }
    .imp-table td.w-long { min-width: 240px; } .imp-table td.w-sm { min-width: 70px; } .imp-table td.w-md { min-width: 110px; } .imp-table td.w-num { min-width: 160px; }
    .imp-table td.is-err { background: var(--imp-bad-soft); box-shadow: inset 0 0 0 1px rgba(220,38,38,.55); }
    .imp-table td.is-edit { background: var(--imp-warn-soft); }
    .imp-table tbody tr:hover td:not(.is-err):not(.is-edit) { background: var(--imp-bg); }
    .imp-table tbody tr:hover td.s1, .imp-table tbody tr:hover td.s2 { background: var(--imp-bg); }
    .imp-badge { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: 999px; font-size: .7rem; font-weight: 700; }
    .imp-badge.ok { background: var(--imp-ok-soft); color: var(--imp-ok); }
    .imp-badge.bad { background: var(--imp-bad-soft); color: var(--imp-bad); }
    .imp-badge.edit { background: var(--imp-warn-soft); color: var(--imp-warn); }
    .imp-req { color: var(--imp-bad); }
    .imp-empty { padding: 2.5rem 1rem; text-align: center; color: var(--imp-muted); }

    .imp-foot { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; margin-top: .85rem; }
    .imp-pager { display: inline-flex; align-items: center; gap: .5rem; font-size: .8rem; color: var(--imp-muted); }
    .imp-pager select { padding: .35rem .5rem; border: 1px solid var(--imp-line); border-radius: .5rem; background: var(--imp-card); color: var(--imp-text); }
    .imp-cta { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; justify-content: space-between; margin-top: 1.1rem; padding-top: 1.1rem; border-top: 1px dashed var(--imp-line); }
    .imp-cta p { margin: 0; font-size: .85rem; color: var(--imp-muted); }

    #imp-done { display: none; text-align: center; padding: 2.5rem 1rem; }
    #imp-done .imp-drop-ico { background: var(--imp-ok-soft); color: var(--imp-ok); }

    .imp-spin { width: 1rem; height: 1rem; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: imp-rot .7s linear infinite; display: none; }
    .is-loading .imp-spin { display: inline-block; } .is-loading .fa-icon { display: none; }
    @keyframes imp-rot { to { transform: rotate(360deg); } }

    @media (max-width: 991.98px) { .imp-grid, .imp-ref-grid { grid-template-columns: 1fr; } }
    @media (max-width: 639.98px) {
        .imp-steps { grid-template-columns: 1fr; }
        .imp-step small { display: none; }
        .imp-hero h1 { font-size: 1.25rem; }
        .imp-stats { gap: .5rem; } .imp-stat { padding: .7rem .75rem; } .imp-stat strong { font-size: 1.3rem; }
        .imp-search { max-width: none; flex-basis: 100%; }
        .imp-cta .imp-btn, .imp-hero .imp-btn { width: 100%; }
        .imp-wrap { max-height: 60vh; }
    }
</style>
@endsection

@section('js')
<script>
(function () {
    var COLS   = @json($columns);
    var URLS   = {
        preview:  @json(route('std.student.import-excel.preview.store')),
        validate: @json(route('std.student.import-excel.validate.store')),
        commit:   @json(route('std.student.import-excel.commit.store')),
        list:     @json(route('std.student')),
    };
    var CSRF   = @json(csrf_token());
    var MAX_MB = 5;

    var state = { file: null, rows: [], tab: 'all', q: '', page: 1, size: 50, timer: null, busy: false, deferRender: false };

    // ---------- util ----------
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function notify(icon, title, text) { window.Swal ? Swal.fire({ icon: icon, title: title, text: text, confirmButtonText: 'OK' }) : alert(title + '\n' + (text || '')); }
    function $id(id) { return document.getElementById(id); }
    function setStep(n) {
        document.querySelectorAll('.imp-step').forEach(function (el, i) {
            el.classList.toggle('is-active', i + 1 === n);
            el.classList.toggle('is-done', i + 1 < n);
        });
    }
    function loading(btn, on) { btn.classList.toggle('is-loading', on); btn.disabled = on; }
    function ajax(url, opts) {
        return $.ajax($.extend({ url: url, type: 'POST', headers: { 'X-CSRF-TOKEN': CSRF }, dataType: 'json' }, opts));
    }
    function errMsg(xhr, fallback) {
        var j = xhr.responseJSON || {};
        if (j.errors) { var k = Object.keys(j.errors)[0]; return j.errors[k][0]; }
        return j.message || fallback;
    }
    function widthClass(t) {
        return { long: 'w-long', gender: 'w-sm', int: 'w-sm', year: 'w-sm', decimal: 'w-sm', date: 'w-md', class: 'w-md', jurusan: 'w-md', digits16: 'w-num', distance: 'w-md' }[t] || '';
    }
    function bytes(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }

    // ---------- file ----------
    function pickFile(f) {
        if (!f) { return; }
        if (!/\.(xlsx|xls)$/i.test(f.name)) { notify('error', 'Format tidak didukung', 'Gunakan file Excel (.xlsx / .xls) sesuai template.'); return; }
        if (f.size > MAX_MB * 1048576) { notify('error', 'File terlalu besar', 'Ukuran file maksimal ' + MAX_MB + ' MB.'); return; }
        state.file = f;
        $id('imp-file-name').textContent = f.name;
        $id('imp-file-size').textContent = bytes(f.size);
        $id('imp-file').classList.add('is-on');
        $id('imp-check').disabled = false;
    }
    function clearFile() {
        state.file = null; $id('imp-input').value = '';
        $id('imp-file').classList.remove('is-on'); $id('imp-check').disabled = true;
    }

    function upload() {
        if (!state.file) { return; }
        var btn = $id('imp-check'), fd = new FormData();
        fd.append('file', state.file);
        loading(btn, true);
        ajax(URLS.preview, { data: fd, processData: false, contentType: false })
            .done(function (res) {
                state.rows = res.data.rows.map(function (r) { r.dirty = false; return r; });
                state.tab = state.rows.some(function (r) { return !r.valid; }) ? 'bad' : 'all';
                state.page = 1; state.q = ''; $id('imp-q').value = '';
                $id('imp-done').style.display = 'none';
                $id('imp-preview-body').style.display = '';
                $id('imp-preview').style.display = 'block';
                renderAll(); setStep(3);
                $id('imp-preview').scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .fail(function (xhr) { notify('error', 'File tidak dapat diproses', errMsg(xhr, 'Terjadi kesalahan saat membaca file.')); })
            .always(function () { loading(btn, false); btn.disabled = !state.file; });
    }

    // ---------- render ----------
    function counts() {
        var ok = 0, bad = 0, dirty = 0;
        state.rows.forEach(function (r) { if (r.dirty) { dirty++; } else if (r.valid) { ok++; } else { bad++; } });
        return { all: state.rows.length, ok: ok, bad: bad + dirty, dirty: dirty, valid: ok };
    }
    function filtered() {
        var q = state.q.toLowerCase(), out = [];
        state.rows.forEach(function (r, i) {
            var isOk = r.valid && !r.dirty;
            if (state.tab === 'ok' && !isOk) { return; }
            if (state.tab === 'bad' && isOk) { return; }
            if (q && (String(r.row) + ' ' + (r.values.name || '') + ' ' + (r.values.nik || '')).toLowerCase().indexOf(q) < 0) { return; }
            out.push(i);
        });
        return out;
    }
    function headHtml() {
        var groups = [], last = null;
        COLS.forEach(function (c) {
            if (last && last.name === c.group) { last.n++; } else { last = { name: c.group, n: 1 }; groups.push(last); }
        });
        var h1 = '<tr><th class="s1 imp-rs" rowspan="2">Baris</th><th class="s2 imp-rs" rowspan="2">Status</th><th class="imp-rs" rowspan="2">Keterangan</th>' +
            groups.map(function (g) { return '<th colspan="' + g.n + '">' + esc(g.name) + '</th>'; }).join('') + '</tr>';
        var h2 = '<tr>' + COLS.map(function (c) { return '<th>' + esc(c.label) + (c.required ? ' <span class="imp-req">*</span>' : '') + '</th>'; }).join('') + '</tr>';
        return h1 + h2;
    }
    function statusHtml(r) {
        if (r.dirty) { return '<span class="imp-badge edit"><i class="fa fa-pen"></i> Diubah</span>'; }
        if (r.valid) { return '<span class="imp-badge ok"><i class="fa fa-check"></i> Valid</span>'; }
        return '<span class="imp-badge bad"><i class="fa fa-times"></i> ' + Object.keys(r.errors).length + ' masalah</span>';
    }
    function noteHtml(r) {
        if (r.dirty) { return 'Menunggu validasi ulang...'; }
        if (r.valid) { return 'Siap diimport'; }
        return Object.keys(r.errors).map(function (k) { return '&bull; ' + esc(r.errors[k]); }).join('<br>');
    }
    function rowHtml(i) {
        var r = state.rows[i];
        var cells = COLS.map(function (c) {
            var err = !r.dirty && r.errors[c.key];
            return '<td tabindex="0" contenteditable="true" spellcheck="false" data-k="' + c.key + '" class="' + widthClass(c.type) + (err ? ' is-err' : '') + '"' +
                (err ? ' title="' + esc(r.errors[c.key]) + '"' : '') + '>' + esc(r.values[c.key]) + '</td>';
        }).join('');
        return '<tr data-i="' + i + '"><td class="s1">' + r.row + '</td><td class="s2" data-st>' + statusHtml(r) + '</td>' +
            '<td class="imp-note' + (r.valid && !r.dirty ? ' is-ok' : '') + '" data-note>' + noteHtml(r) + '</td>' + cells + '</tr>';
    }
    function renderAll() {
        var c = counts();
        $id('imp-s-all').textContent = c.all; $id('imp-s-ok').textContent = c.ok; $id('imp-s-bad').textContent = c.bad;
        $id('imp-t-all').textContent = c.all; $id('imp-t-ok').textContent = c.ok; $id('imp-t-bad').textContent = c.bad;
        document.querySelectorAll('.imp-tab').forEach(function (t) { t.classList.toggle('is-on', t.dataset.tab === state.tab); });

        var list = filtered(), pages = Math.max(1, Math.ceil(list.length / state.size));
        state.page = Math.min(state.page, pages);
        var slice = list.slice((state.page - 1) * state.size, state.page * state.size);

        $id('imp-thead').innerHTML = headHtml();
        $id('imp-tbody').innerHTML = slice.length ? slice.map(rowHtml).join('') :
            '<tr><td colspan="' + (COLS.length + 3) + '" class="imp-empty" style="background:transparent">' +
            (state.rows.length ? 'Tidak ada baris pada tampilan ini.' : 'Semua baris sudah berhasil diimport.') + '</td></tr>';

        $id('imp-info').textContent = list.length ? ((state.page - 1) * state.size + 1) + '–' + Math.min(state.page * state.size, list.length) + ' dari ' + list.length + ' baris' : '0 baris';
        $id('imp-prev').disabled = state.page <= 1; $id('imp-next').disabled = state.page >= pages;
        updateCta();
    }
    function updateCta() {
        var c = counts(), btn = $id('imp-import');
        $id('imp-import-n').textContent = c.valid;
        btn.disabled = state.busy || c.valid === 0;
        $id('imp-cta-note').innerHTML = c.bad
            ? '<b>' + c.bad + '</b> baris belum valid akan dilewati. Perbaiki langsung pada sel yang berwarna merah, lalu import kembali.'
            : 'Semua baris valid dan siap diimport.';
    }
    // perbarui satu baris tanpa mengganti isi sel (supaya kursor yang sedang mengetik tidak hilang)
    function refreshRow(i) {
        var tr = document.querySelector('#imp-tbody tr[data-i="' + i + '"]');
        if (!tr) { return; }
        var r = state.rows[i];
        tr.querySelector('[data-st]').innerHTML = statusHtml(r);
        var note = tr.querySelector('[data-note]');
        note.innerHTML = noteHtml(r); note.classList.toggle('is-ok', r.valid && !r.dirty);
        tr.querySelectorAll('td[data-k]').forEach(function (td) {
            var k = td.dataset.k, e = !r.dirty && r.errors[k];
            td.classList.toggle('is-err', !!e);
            if (e) { td.title = r.errors[k]; } else { td.removeAttribute('title'); }
            if (document.activeElement !== td && td.textContent !== (r.values[k] || '')) { td.textContent = r.values[k] || ''; }
        });
    }

    // ---------- edit + validasi ulang ----------
    function revalidate() {
        clearTimeout(state.timer);
        if (!state.rows.length) { return $.Deferred().resolve().promise(); }
        var sent = state.rows.map(function (r) { return { row: r.row, values: r.values }; });
        return ajax(URLS.validate, { contentType: 'application/json', data: JSON.stringify({ rows: sent }) })
            .done(function (res) {
                var live = {};
                res.data.rows.forEach(function (n, i) {
                    var r = state.rows[i];
                    if (!r || r.row !== n.row) { return; }
                    // abaikan hasil bila sel baris ini diedit lagi saat permintaan berjalan
                    if (JSON.stringify(r.values) !== JSON.stringify(sent[i].values)) { live[i] = true; return; }
                    r.values = n.values; r.errors = n.errors; r.valid = n.valid; r.dirty = false;
                });
                if (focusedInTable()) {
                    state.deferRender = true;
                    state.rows.forEach(function (r, i) { refreshRow(i); });
                    var c = counts(); $id('imp-s-all').textContent = c.all; $id('imp-s-ok').textContent = c.ok; $id('imp-s-bad').textContent = c.bad;
                    $id('imp-t-all').textContent = c.all; $id('imp-t-ok').textContent = c.ok; $id('imp-t-bad').textContent = c.bad;
                    updateCta();
                } else { renderAll(); }
            })
            .fail(function (xhr) { notify('error', 'Validasi gagal', errMsg(xhr, 'Tidak dapat memvalidasi ulang data.')); });
    }
    function focusedInTable() { var a = document.activeElement; return a && a.closest && a.closest('#imp-tbody'); }

    // ---------- import ----------
    function doImport() {
        var btn = $id('imp-import');
        var run = function () {
            var c = counts();
            if (c.valid === 0) { notify('warning', 'Belum ada data valid', 'Perbaiki baris yang bermasalah terlebih dahulu.'); return; }
            var text = c.valid + ' siswa akan diimport.' + (c.bad ? ' ' + c.bad + ' baris yang belum valid akan dilewati.' : '');
            Swal.fire({ icon: 'question', title: 'Lanjut import data?', text: text, showCancelButton: true, confirmButtonText: 'Ya, import', cancelButtonText: 'Batal' }).then(function (ans) {
                if (!ans.isConfirmed) { return; }
                state.busy = true; loading(btn, true);
                var sent = state.rows.map(function (r) { return { row: r.row, values: r.values }; });
                ajax(URLS.commit, { contentType: 'application/json', data: JSON.stringify({ rows: sent }) })
                    .done(function (res) { applyCommit(res.data); })
                    .fail(function (xhr) { notify('error', 'Import gagal', errMsg(xhr, 'Terjadi kesalahan saat import.')); })
                    .always(function () { state.busy = false; loading(btn, false); updateCta(); });
            });
        };
        if (counts().dirty) { loading(btn, true); revalidate().always(function () { loading(btn, false); run(); }); } else { run(); }
    }
    function applyCommit(d) {
        var byRow = {}; d.rows.forEach(function (r) { byRow[r.row] = r; });
        state.rows = state.rows.filter(function (r) { var x = byRow[r.row]; return !(x && x.imported); }).map(function (r) {
            var x = byRow[r.row];
            if (x && !x.imported) { r.errors = x.errors || {}; r.valid = false; r.dirty = false; if (x.values) { r.values = x.values; } }
            return r;
        });
        state.tab = state.rows.length ? 'bad' : 'all'; state.page = 1;
        renderAll();
        if (!state.rows.length) {
            $id('imp-preview-body').style.display = 'none';
            $id('imp-done').style.display = 'block';
            $id('imp-done-n').textContent = d.imported;
            setStep(4);
        }
        if (d.failed) { notify('warning', d.imported + ' siswa berhasil diimport', d.failed + ' baris gagal dan tetap ditampilkan. Perbaiki lalu import kembali.'); }
        else { notify('success', 'Import selesai', d.imported + ' siswa berhasil diimport.'); }
    }
    function resetAll() {
        state.rows = []; clearFile();
        $id('imp-preview').style.display = 'none'; $id('imp-done').style.display = 'none';
        setStep(2); window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // ---------- events ----------
    document.addEventListener('DOMContentLoaded', function () {
        var drop = $id('imp-drop'), input = $id('imp-input');
        drop.addEventListener('click', function () { input.click(); });
        drop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
        input.addEventListener('change', function () { pickFile(input.files[0]); });
        ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
        drop.addEventListener('drop', function (e) { pickFile(e.dataTransfer.files[0]); });
        $id('imp-file-x').addEventListener('click', clearFile);
        $id('imp-check').addEventListener('click', upload);
        $id('imp-revalidate').addEventListener('click', function () { var b = this; loading(b, true); revalidate().always(function () { loading(b, false); }); });
        $id('imp-import').addEventListener('click', doImport);
        $id('imp-reset').addEventListener('click', resetAll);
        $id('imp-again').addEventListener('click', resetAll);

        document.querySelectorAll('.imp-tab').forEach(function (t) { t.addEventListener('click', function () { state.tab = t.dataset.tab; state.page = 1; renderAll(); }); });
        var qt; $id('imp-q').addEventListener('input', function () { var v = this.value; clearTimeout(qt); qt = setTimeout(function () { state.q = v.trim(); state.page = 1; renderAll(); }, 250); });
        $id('imp-size').addEventListener('change', function () { state.size = +this.value; state.page = 1; renderAll(); });
        $id('imp-prev').addEventListener('click', function () { state.page--; renderAll(); });
        $id('imp-next').addEventListener('click', function () { state.page++; renderAll(); });

        // edit sel (delegasi): sel contenteditable, Enter = selesai edit, paste = teks polos
        var tbody = $id('imp-tbody');
        tbody.addEventListener('input', function (e) {
            var td = e.target.closest('td[data-k]'); if (!td) { return; }
            var r = state.rows[+td.closest('tr').dataset.i]; if (!r) { return; }
            r.values[td.dataset.k] = td.textContent.replace(/\s+/g, ' ').trim();
            r.dirty = true; td.classList.remove('is-err'); td.classList.add('is-edit');
            var tr = td.closest('tr');
            tr.querySelector('[data-st]').innerHTML = statusHtml(r);
            var note = tr.querySelector('[data-note]'); note.innerHTML = noteHtml(r); note.classList.add('is-ok');
            updateCta();
            clearTimeout(state.timer); state.timer = setTimeout(revalidate, 1500);
        });
        tbody.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
        });
        tbody.addEventListener('paste', function (e) {
            e.preventDefault();
            var t = (e.clipboardData || window.clipboardData).getData('text').replace(/[\r\n\t]+/g, ' ');
            document.execCommand('insertText', false, t);
        });
        tbody.addEventListener('focusout', function () {
            if (state.deferRender) { setTimeout(function () { if (!focusedInTable()) { state.deferRender = false; renderAll(); } }, 50); }
        });
    });
})();
</script>
@endsection

@section('content')
<div class="content imp">

    <div class="imp-hero intro-y">
        <div>
            <h1>Import Data Siswa dari Excel</h1>
            <p>Unduh template, isi data siswa, lalu periksa dan perbaiki hasilnya sebelum disimpan.</p>
        </div>
        <a href="{{ route('std.student') }}" class="imp-btn imp-btn-ghost"><i class="fa fa-arrow-left"></i> Kembali ke Daftar Siswa</a>
    </div>

    <div class="imp-steps intro-y">
        <div class="imp-step is-active"><span class="imp-step-no">1</span><div><b>Unduh Template</b><small>Isi sesuai format</small></div></div>
        <div class="imp-step"><span class="imp-step-no">2</span><div><b>Unggah File</b><small>Excel .xlsx / .xls</small></div></div>
        <div class="imp-step"><span class="imp-step-no">3</span><div><b>Periksa &amp; Import</b><small>Edit sel bila perlu</small></div></div>
    </div>

    <div class="imp-grid intro-y">
        <div class="imp-card">
            <h2><i class="fa fa-download" style="color:var(--imp-accent)"></i> 1. Unduh Template</h2>
            <div class="imp-sub">Gunakan template resmi agar urutan kolom sesuai.</div>
            @if ($hasTemplate)
                <a href="{{ route('std.student.import-excel.template') }}" class="imp-btn imp-btn-primary" onclick="document.querySelectorAll('.imp-step')[0].classList.add('is-done');">
                    <i class="fa fa-file-excel"></i> Download Template Excel
                </a>
            @else
                <div class="imp-badge bad"><i class="fa fa-exclamation-triangle"></i> File template belum ada di public/import-excel</div>
            @endif
            <ul class="imp-tips">
                <li><i class="fa fa-check-circle"></i><span>Data mulai diisi dari <b>baris 4</b>. Jangan ubah baris header maupun urutan kolom.</span></li>
                <li><i class="fa fa-check-circle"></i><span>Kolom bertanda <b class="imp-req">*</b> wajib diisi; <b>Kode Kelas</b> dan <b>Kode Jurusan</b> harus sama dengan data di sistem.</span></li>
                <li><i class="fa fa-check-circle"></i><span>Tanggal memakai format <b>YYYY-MM-DD</b> (contoh 2010-05-08); NIK dan KK terdiri dari <b>16 digit</b>.</span></li>
                <li><i class="fa fa-check-circle"></i><span>Maksimal <b>1000 siswa</b> dan <b>5 MB</b> per file.</span></li>
            </ul>
        </div>

        <div class="imp-card">
            <h2><i class="fa fa-cloud-upload-alt" style="color:var(--imp-accent)"></i> 2. Unggah File</h2>
            <div class="imp-sub">Tarik file ke area di bawah atau klik untuk memilih.</div>
            <div class="imp-drop" id="imp-drop" tabindex="0" role="button" aria-label="Pilih file Excel">
                <div class="imp-drop-ico"><i class="fa fa-file-excel"></i></div>
                <b>Letakkan file Excel di sini</b>
                <small>atau klik untuk memilih file (.xlsx, .xls)</small>
                <input type="file" id="imp-input" accept=".xlsx,.xls" hidden>
            </div>
            <div class="imp-file" id="imp-file">
                <i class="fa fa-file-excel"></i>
                <div><div class="imp-file-name" id="imp-file-name"></div><small id="imp-file-size"></small></div>
                <button type="button" class="imp-file-x" id="imp-file-x" title="Hapus file"><i class="fa fa-times"></i></button>
            </div>
            <div class="imp-actions">
                <button type="button" class="imp-btn imp-btn-primary" id="imp-check" disabled>
                    <i class="fa fa-search fa-icon"></i><span class="imp-spin"></span> Periksa File
                </button>
            </div>
        </div>
    </div>

    <div class="imp-card imp-ref intro-y" style="margin-top:1.25rem">
        <details class="imp-ref" style="margin:0">
            <summary><i class="fa fa-list-ul" style="color:var(--imp-accent)"></i> Daftar Kode Kelas &amp; Kode Jurusan yang berlaku <i class="fa fa-chevron-down"></i></summary>
            <div class="imp-ref-grid">
                <div>
                    <h4>Kode Kelas</h4>
                    <div class="imp-chips">
                        @forelse ($classes as $c)
                            <span class="imp-chip"><b>{{ $c->code }}</b> · {{ $c->name }}</span>
                        @empty
                            <span class="imp-chip">Belum ada kelas</span>
                        @endforelse
                    </div>
                </div>
                <div>
                    <h4>Kode Jurusan</h4>
                    <div class="imp-chips">
                        @forelse ($jurusans as $j)
                            <span class="imp-chip"><b>{{ $j->kode_jurusan }}</b> · {{ $j->nama_jurusan }}</span>
                        @empty
                            <span class="imp-chip">Belum ada jurusan</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </details>
    </div>

    <div id="imp-preview" class="intro-y">
        <div class="imp-card">
            <div id="imp-preview-body">
                <h2><i class="fa fa-table" style="color:var(--imp-accent)"></i> 3. Pratinjau &amp; Perbaikan Data</h2>
                <div class="imp-sub">Periksa data sebelum diimport. Sel merah berarti gagal validasi; arahkan kursor untuk melihat keterangannya.</div>

                <div class="imp-stats">
                    <div class="imp-stat"><small>Total Baris</small><strong id="imp-s-all">0</strong></div>
                    <div class="imp-stat ok"><small>Valid</small><strong id="imp-s-ok">0</strong></div>
                    <div class="imp-stat bad"><small>Perlu Perbaikan</small><strong id="imp-s-bad">0</strong></div>
                </div>

                <div class="imp-toolbar">
                    <div class="imp-tabs" role="tablist">
                        <button type="button" class="imp-tab" data-tab="all">Semua <span id="imp-t-all">0</span></button>
                        <button type="button" class="imp-tab" data-tab="bad">Gagal <span id="imp-t-bad">0</span></button>
                        <button type="button" class="imp-tab" data-tab="ok">Valid <span id="imp-t-ok">0</span></button>
                    </div>
                    <div class="imp-search"><i class="fa fa-search"></i><input type="search" id="imp-q" placeholder="Cari nama / NIK / nomor baris" autocomplete="off"></div>
                </div>

                <div class="imp-hint"><i class="fa fa-pen"></i> Klik sel untuk mengedit. Perubahan divalidasi ulang otomatis; tekan Enter untuk selesai.</div>

                <div class="imp-wrap">
                    <table class="imp-table">
                        <thead id="imp-thead"></thead>
                        <tbody id="imp-tbody"></tbody>
                    </table>
                </div>

                <div class="imp-foot">
                    <div class="imp-pager">
                        <span>Tampilkan</span>
                        <select id="imp-size"><option>25</option><option selected>50</option><option>100</option><option>250</option></select>
                        <span id="imp-info"></span>
                    </div>
                    <div class="imp-pager">
                        <button type="button" class="imp-btn imp-btn-ghost imp-btn-sm" id="imp-prev"><i class="fa fa-chevron-left"></i></button>
                        <button type="button" class="imp-btn imp-btn-ghost imp-btn-sm" id="imp-next"><i class="fa fa-chevron-right"></i></button>
                    </div>
                </div>

                <div class="imp-cta">
                    <p id="imp-cta-note"></p>
                    <div class="imp-actions" style="margin:0">
                        <button type="button" class="imp-btn imp-btn-ghost" id="imp-reset"><i class="fa fa-redo"></i> Ganti File</button>
                        <button type="button" class="imp-btn imp-btn-ghost" id="imp-revalidate"><i class="fa fa-sync-alt fa-icon"></i><span class="imp-spin" style="border-color:rgba(79,70,229,.3);border-top-color:#4f46e5"></span> Validasi Ulang</button>
                        <button type="button" class="imp-btn imp-btn-ok" id="imp-import" disabled>
                            <i class="fa fa-check fa-icon"></i><span class="imp-spin"></span> Import <span id="imp-import-n">0</span> Data Valid
                        </button>
                    </div>
                </div>
            </div>

            <div id="imp-done">
                <div class="imp-drop-ico"><i class="fa fa-check"></i></div>
                <h2 style="justify-content:center;font-size:1.3rem"><span id="imp-done-n">0</span> siswa berhasil diimport</h2>
                <div class="imp-sub">Semua baris pada file sudah tersimpan.</div>
                <div class="imp-actions" style="justify-content:center">
                    <a href="{{ route('std.student') }}" class="imp-btn imp-btn-primary"><i class="fa fa-users"></i> Lihat Daftar Siswa</a>
                    <button type="button" class="imp-btn imp-btn-ghost" id="imp-again"><i class="fa fa-file-upload"></i> Import File Lain</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
