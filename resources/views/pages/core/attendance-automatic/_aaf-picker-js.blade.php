@once
<script>
/**
 * Pemilih siswa berbentuk tabel checklist (form tambah / edit Presensi Otomatis).
 *  - Kelas dipilih  -> tampil semua siswa aktif kelas itu; "pilih semua" mencentang seluruh baris yang tampil.
 *  - Pilihan disimpan di memori (lintas kelas / pencarian) dan dikirim sebagai student_ids[] saat submit.
 *  - Tab "Terpilih" menampilkan semua siswa terpilih, termasuk yang tersimpan sebelumnya saat edit.
 * Pemakaian: var picker = AAFPicker('add'); picker.reset(); picker.setSelected(rows); picker.sync();
 */
window.AAFPicker = function (prefix) {
    var $ = window.jQuery;
    var URL_STUDENTS = '{{ route("core.attendance-automatic.students") }}';
    var P = '#' + prefix + '-sp-';
    var st = { selected: new Map(), rows: [], view: 'filter', loading: false, hint: true, error: false, token: 0, req: null, timer: null };

    function el(id) { return $(P + id); }
    function esc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }
    function byName(a, b) { return String(a.name).localeCompare(String(b.name), 'id'); }
    function initials(n) {
        var w = String(n || '?').trim().split(/\s+/);
        return ((w[0] || '?')[0] + (w.length > 1 ? w[w.length - 1][0] : '')).toUpperCase();
    }
    function hue(id) { return (Number(id) * 47) % 360; }

    function visibleRows() {
        return st.view === 'selected' ? Array.from(st.selected.values()).sort(byName) : st.rows;
    }

    function rowHtml(r) {
        var on = st.selected.has(r.id);
        var sub = [r.nisn ? 'NISN ' + r.nisn : null, r.nipd ? 'NIPD ' + r.nipd : null].filter(Boolean).join(' · ');
        return '<tr class="aaf-sp-row' + (on ? ' is-on' : '') + '" data-id="' + r.id + '">'
            + '<td style="width:44px"><input type="checkbox" class="aaf-check aaf-sp-check"' + (on ? ' checked' : '') + '></td>'
            + '<td><div class="aaf-sp-person"><span class="aaf-avatar" style="--h:' + hue(r.id) + '">' + esc(initials(r.name)) + '</span>'
            + '<div><div class="aaf-sp-name">' + esc(r.name) + '</div><div class="aaf-sp-sub">' + esc(sub || '-') + '</div></div></div></td>'
            + '<td>' + (r.class_name ? '<span class="aaf-chip">' + esc(r.class_name) + '</span>' : '<span class="aaf-sp-sub">-</span>') + '</td>'
            + '</tr>';
    }

    function emptyHtml(icon, text) {
        return '<tr><td colspan="3"><div class="aaf-sp-empty"><i class="fa ' + icon + '"></i>' + text + '</div></td></tr>';
    }

    function render() {
        var list = visibleRows();
        var html;
        if (st.view === 'filter' && st.loading) {
            html = emptyHtml('fa-spinner fa-spin', 'Memuat daftar siswa...');
        } else if (st.view === 'filter' && st.error) {
            html = emptyHtml('fa-exclamation-triangle', 'Gagal memuat siswa. Coba lagi.');
        } else if (st.view === 'filter' && st.hint) {
            html = emptyHtml('fa-hand-pointer', 'Pilih kelas atau ketik nama / NISN<br>untuk menampilkan siswa.');
        } else if (!list.length) {
            html = st.view === 'selected'
                ? emptyHtml('fa-user-plus', 'Belum ada siswa terpilih.')
                : emptyHtml('fa-user-slash', 'Tidak ada siswa aktif yang cocok.');
        } else {
            html = list.map(rowHtml).join('');
        }
        el('body').html(html);
        meta();
    }

    // jumlah terpilih, status "pilih semua", dan teks info
    function meta() {
        el('count').text(st.selected.size);
        var list = st.view === 'filter' ? st.rows : [];
        var on = list.filter(function (r) { return st.selected.has(r.id); }).length;
        var all = el('all');
        all.prop('disabled', st.view !== 'filter' || !list.length);
        all.prop('checked', list.length > 0 && on === list.length);
        all.prop('indeterminate', on > 0 && on < list.length);

        var info;
        if (st.view === 'selected') {
            info = st.selected.size + ' siswa dipilih';
        } else if (st.hint || st.loading || st.error) {
            info = st.selected.size + ' siswa dipilih';
        } else {
            info = list.length + ' siswa ditampilkan · ' + st.selected.size + ' dipilih';
        }
        el('info').text(info);
        el('clear').toggle(st.selected.size > 0);
    }

    function load() {
        var cls = el('class').val();
        var term = $.trim(el('search').val());
        st.error = false;
        if (!cls && term.length < 2) {
            st.rows = []; st.hint = true; st.loading = false;
            if (st.req) { st.req.abort(); st.req = null; }
            render();
            return;
        }
        st.hint = false; st.loading = true;
        render();
        var token = ++st.token;
        if (st.req) { st.req.abort(); }
        st.req = $.getJSON(URL_STUDENTS, { format: 'table', class_id: cls, q: term })
            .done(function (res) { if (token === st.token) { st.rows = res.results || []; } })
            .fail(function (x, status) { if (token === st.token && status !== 'abort') { st.rows = []; st.error = true; } })
            .always(function () { if (token === st.token) { st.loading = false; st.req = null; render(); } });
    }

    function setView(v) {
        st.view = v;
        el('tab-filter').toggleClass('active', v === 'filter');
        el('tab-selected').toggleClass('active', v === 'selected');
        render();
    }

    function findRow(id) {
        for (var i = 0; i < st.rows.length; i++) { if (st.rows[i].id === id) { return st.rows[i]; } }
        return st.selected.get(id);
    }

    function toggle(id, on) {
        var row = findRow(id);
        if (!row) { return; }
        if (on) { st.selected.set(id, row); } else { st.selected.delete(id); }
    }

    // ---- events (delegasi, sekali per picker) ----
    $(document).on('change', P + 'class', function () { setView('filter'); load(); });
    $(document).on('input', P + 'search', function () {
        clearTimeout(st.timer);
        st.timer = setTimeout(function () { setView('filter'); load(); }, 300);
    });
    $(document).on('click', P + 'tab-filter, ' + P + 'tab-selected', function () { setView($(this).data('view')); });

    $(document).on('click', P + 'body .aaf-sp-row', function (e) {
        var id = Number($(this).data('id'));
        var $cb = $(this).find('.aaf-sp-check');
        var on = e.target === $cb[0] ? $cb.prop('checked') : !st.selected.has(id);
        toggle(id, on);
        $(this).toggleClass('is-on', on);
        $cb.prop('checked', on);
        // tab Terpilih: baris yang dilepas langsung hilang
        if (st.view === 'selected' && !on) { render(); } else { meta(); }
    });

    $(document).on('change', P + 'all', function () {
        var on = $(this).prop('checked');
        st.rows.forEach(function (r) { if (on) { st.selected.set(r.id, r); } else { st.selected.delete(r.id); } });
        render();
    });

    $(document).on('click', P + 'clear', function () { st.selected.clear(); render(); });

    // ---- API ----
    var api = {
        reset: function () {
            st.selected.clear(); st.rows = []; st.hint = true; st.loading = false; st.error = false;
            if (st.req) { st.req.abort(); st.req = null; }
            el('class').val(''); el('search').val('');
            el('hidden').empty();
            setView('filter');
        },
        // rows: [{id, name, nisn, nipd, class_name}] -> jadi pilihan awal (mode edit); langsung tampil di tab Terpilih
        setSelected: function (rows) {
            st.selected.clear();
            (rows || []).forEach(function (r) { st.selected.set(Number(r.id), $.extend({}, r, { id: Number(r.id) })); });
            setView(st.selected.size ? 'selected' : 'filter');
        },
        ids: function () { return Array.from(st.selected.keys()); },
        // isi student_ids[] pada form sebelum FormData dibuat
        sync: function () {
            var $h = el('hidden').empty();
            api.ids().forEach(function (id) { $h.append($('<input type="hidden" name="student_ids[]">').val(id)); });
        }
    };
    render();
    return api;
};
</script>
@endonce
