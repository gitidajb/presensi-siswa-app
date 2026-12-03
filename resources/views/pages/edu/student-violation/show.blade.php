<!-- BEGIN: show detail Modal -->
<style>
    #show-confirmation-modal {z-index: 999 !important;}
    #show-confirmation-modal .vd-body { max-height: 72vh; overflow-y: auto; padding-right: 4px; }
    #show-confirmation-modal .vd-muted { color: #64748b; }
    #show-confirmation-modal .vd-head { display: flex; align-items: center; gap: 14px; }
    #show-confirmation-modal .vd-avatar { width: 52px; height: 52px; flex: none; border-radius: 9999px; display: flex; align-items: center; justify-content: center;
        font-size: 18px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #6366f1, #8b5cf6); box-shadow: 0 4px 10px rgba(99,102,241,.35); }
    #show-confirmation-modal .vd-name { font-size: 17px; font-weight: 700; line-height: 1.25; }
    #show-confirmation-modal .vd-sub { font-size: 12.5px; margin-top: 2px; }
    #show-confirmation-modal .vd-tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 18px; }
    @media (max-width: 767px) { #show-confirmation-modal .vd-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    #show-confirmation-modal .vd-tile { padding: 10px 12px; border-radius: 12px; background: rgba(148,163,184,.10); border: 1px solid rgba(148,163,184,.22); }
    #show-confirmation-modal .vd-tile-label { font-size: 10.5px; letter-spacing: .06em; text-transform: uppercase; color: #64748b; font-weight: 600; }
    #show-confirmation-modal .vd-tile-value { margin-top: 3px; font-size: 14px; font-weight: 600; word-break: break-word; }
    #show-confirmation-modal .vd-point { font-size: 22px; font-weight: 800; line-height: 1.1; color: #dc2626; }
    #show-confirmation-modal .vd-section { margin-top: 20px; }
    #show-confirmation-modal .vd-title { display: flex; align-items: center; gap: 8px; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; font-weight: 700; color: #64748b; margin-bottom: 8px; }
    #show-confirmation-modal .vd-title::after { content: ''; flex: 1; height: 1px; background: rgba(148,163,184,.3); }
    #show-confirmation-modal .vd-card { padding: 12px 14px; border-radius: 12px; border: 1px solid rgba(148,163,184,.25); white-space: pre-line; font-size: 13.5px; line-height: 1.55; }
    #show-confirmation-modal .vd-evidence img { max-height: 200px; max-width: 100%; border-radius: 12px; border: 1px solid rgba(148,163,184,.3); display: block; }
    #show-confirmation-modal .vd-chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 9999px; font-size: 12.5px; font-weight: 600;
        color: #4f46e5; background: rgba(99,102,241,.12); text-decoration: none; }
    #show-confirmation-modal .vd-timeline { position: relative; padding-left: 26px; }
    #show-confirmation-modal .vd-timeline::before { content: ''; position: absolute; left: 7px; top: 6px; bottom: 6px; width: 2px; background: rgba(148,163,184,.3); }
    #show-confirmation-modal .vd-item { position: relative; margin-bottom: 14px; }
    #show-confirmation-modal .vd-item:last-child { margin-bottom: 0; }
    #show-confirmation-modal .vd-dot { position: absolute; left: -26px; top: 4px; width: 16px; height: 16px; border-radius: 9999px; border: 3px solid #fff; box-shadow: 0 0 0 2px currentColor; box-sizing: border-box; }
    #show-confirmation-modal .vd-item-head { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    #show-confirmation-modal .vd-time { margin-left: auto; font-size: 11.5px; color: #64748b; }
    #show-confirmation-modal .vd-note { margin-top: 8px; padding: 8px 12px; border-radius: 10px; font-size: 13px; line-height: 1.5; white-space: pre-line; }
    #show-confirmation-modal .vd-note-label { display: block; font-size: 10.5px; letter-spacing: .05em; text-transform: uppercase; font-weight: 700; margin-bottom: 2px; }
    #show-confirmation-modal .vd-note-system { background: rgba(148,163,184,.12); color: #64748b; font-style: italic; }
    #show-confirmation-modal .vd-note-reporter { background: rgba(99,102,241,.10); border-left: 3px solid #6366f1; }
    #show-confirmation-modal .vd-note-reporter .vd-note-label { color: #4f46e5; }
    #show-confirmation-modal .vd-by { margin-top: 6px; font-size: 11.5px; color: #64748b; }
    #show-confirmation-modal .vd-minute { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(148,163,184,.25); margin-bottom: 8px; font-size: 13px; }
    #show-confirmation-modal .vd-minute:last-child { margin-bottom: 0; }
    #show-confirmation-modal .vd-empty { padding: 14px; text-align: center; border-radius: 12px; border: 1px dashed rgba(148,163,184,.4); font-size: 12.5px; color: #64748b; }
    #show-confirmation-modal .vd-foot { margin-top: 18px; padding-top: 14px; border-top: 1px solid rgba(148,163,184,.25); display: flex; align-items: center; gap: 10px; }
</style>

<div id="show-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
      <div class="modal-content">
          <div class="intro-y box">
              <div class="p-5">
                  <div id="show-loading" class="vd-empty">Memuat data...</div>

                  <div id="show-content" class="hidden">
                      <div class="vd-body">
                          <!-- Header -->
                          <div class="vd-head">
                              <div class="vd-avatar" id="show-avatar">?</div>
                              <div style="flex:1;min-width:0">
                                  <div class="vd-name" id="show-student">-</div>
                                  <div class="vd-sub vd-muted" id="show-sub">-</div>
                              </div>
                              <div id="show-status"></div>
                          </div>

                          <!-- Ringkasan -->
                          <div class="vd-tiles">
                              <div class="vd-tile">
                                  <div class="vd-tile-label">Kategori</div>
                                  <div class="vd-tile-value" id="show-category">-</div>
                              </div>
                              <div class="vd-tile">
                                  <div class="vd-tile-label">Tingkat</div>
                                  <div class="vd-tile-value" id="show-severity">-</div>
                              </div>
                              <div class="vd-tile">
                                  <div class="vd-tile-label">Poin</div>
                                  <div class="vd-point" id="show-point">0</div>
                              </div>
                              <div class="vd-tile">
                                  <div class="vd-tile-label">Periode</div>
                                  <div class="vd-tile-value" id="show-period">-</div>
                              </div>
                          </div>

                          <!-- Kronologi & Tindakan -->
                          <div class="vd-section">
                              <div class="vd-title">Kronologi</div>
                              <div class="vd-card" id="show-description">-</div>
                          </div>
                          <div class="vd-section">
                              <div class="vd-title">Tindakan</div>
                              <div class="vd-card" id="show-action_taken">-</div>
                          </div>
                          <div class="vd-section">
                              <div class="vd-title">Bukti</div>
                              <div class="vd-evidence" id="show-evidence">-</div>
                          </div>

                          <!-- Riwayat status -->
                          <div class="vd-section">
                              <div class="vd-title">Riwayat Status</div>
                              <div id="show-statuses"></div>
                          </div>

                          <!-- Berita acara -->
                          <div class="vd-section">
                              <div class="vd-title">Berita Acara Pembinaan</div>
                              <div id="show-minutes"></div>
                          </div>
                      </div>

                      <div class="vd-foot">
                          <div class="vd-muted" style="font-size:11.5px" id="show-created">-</div>
                          <div id="show-actions" style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap"></div>
                          <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24">Tutup</button>
                      </div>
                  </div>

                  <div id="show-error" class="hidden">
                      <div class="vd-empty">Gagal memuat data.</div>
                      <div class="mt-4 text-right"><button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24">Tutup</button></div>
                  </div>
              </div>
          </div>
      </div>
  </div>
</div>

<script>
function vdInitials(name) {
    var p = (name || '').trim().split(/\s+/).filter(Boolean);
    if (!p.length) return '?';
    return (p[0].charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : '')).toUpperCase();
}

// Bukti: gambar jadi pratinjau, selain itu chip tautan. Memakai .attr()/.text() agar aman dari XSS.
function vdEvidence(url) {
    if (!url) return $('<span>').addClass('vd-muted').text('Tidak ada bukti dilampirkan.');
    var $a = $('<a>').attr({href: url, target: '_blank', rel: 'noopener'});
    if (/\.(jpe?g|png|gif|webp)$/i.test(url)) return $a.append($('<img>').attr('src', url));
    if (/\.pdf$/i.test(url)) return $a.addClass('vd-chip').text('Buka dokumen bukti');

    // URL tanpa ekstensi (mis. file di Google Drive): coba tampil sebagai foto, bila gagal jadikan tautan dokumen
    var $img = $('<img>').attr('src', url).on('error', function () {
        $a.empty().addClass('vd-chip').text('Buka dokumen bukti');
    });
    return $a.append($img);
}

function vdNote(label, text, cls) {
    return $('<div>').addClass('vd-note ' + cls)
        .append($('<span>').addClass('vd-note-label').text(label))
        .append(document.createTextNode(text));
}

var vdCurrentId = null;

function showData(id) {
    vdCurrentId = id;
    $('#show-content, #show-error').addClass('hidden');
    $('#show-loading').removeClass('hidden');

    $.ajax({
        type: 'GET',
        dataType: 'json',
        headers: {'Accept': 'application/json'},
        url: '{{ route($route) }}/' + id + '/show',
        success: function (r) {
            // Header
            $('#show-avatar').text(vdInitials(r.student));
            $('#show-student').text(r.student || '-');
            $('#show-sub').text([r.nisn ? 'NISN ' + r.nisn : null, r.occurred_at].filter(Boolean).join('  •  ') || '-');
            $('#show-status').html(r.status_badge);   // HTML dari server (label di-escape)

            // Ringkasan
            $('#show-category').text(r.category || '-');
            $('#show-severity').text(r.severity || '-');
            $('#show-point').text(r.point ?? 0);
            $('#show-period').text([r.academic_year, r.semester].filter(Boolean).join(' / ') || '-');

            // Teks
            $('#show-description').text(r.description || '-');
            $('#show-action_taken').text(r.action_taken || '-');
            $('#show-evidence').empty().append(vdEvidence(r.evidence_url));
            $('#show-created').text('Dibuat' + (r.created_by ? ' oleh ' + r.created_by : '') + (r.created_at ? ' • ' + r.created_at : ''));

            // Riwayat status (timeline)
            var $st = $('#show-statuses').empty();
            if (!r.statuses || !r.statuses.length) {
                $st.append($('<div>').addClass('vd-empty').text('Belum ada riwayat status.'));
            } else {
                var $tl = $('<div>').addClass('vd-timeline');
                $.each(r.statuses, function (i, s) {
                    var $item = $('<div>').addClass('vd-item');
                    $item.append($('<span>').addClass('vd-dot').css('color', s.color || '#64748b').css('background', s.color || '#64748b'));
                    $item.append($('<div>').addClass('vd-item-head')
                        .append($('<span>').html(s.status_badge))
                        .append($('<span>').addClass('vd-time').text(s.at || '')));
                    if (s.system_note) $item.append(vdNote('Catatan Sistem', s.system_note, 'vd-note-system'));
                    if (s.reporter_note) $item.append(vdNote('Catatan Pelapor', s.reporter_note, 'vd-note-reporter'));
                    if (s.evidence_url) $item.append($('<div>').addClass('vd-evidence').css('margin-top', '8px').append(vdEvidence(s.evidence_url)));
                    if (s.by) $item.append($('<div>').addClass('vd-by').text('oleh ' + s.by));
                    $tl.append($item);
                });
                $st.append($tl);
            }

            // Berita acara
            var $mn = $('#show-minutes').empty();
            if (!r.minutes || !r.minutes.length) {
                $mn.append($('<div>').addClass('vd-empty').text('Belum ada berita acara pembinaan.'));
            }
            $.each(r.minutes || [], function (i, c) {
                $mn.append($('<div>').addClass('vd-minute')
                    .append($('<span>').css('font-weight', 600).text(c.document_number))
                    .append($('<span>').addClass('vd-muted').css('font-size', '12px').text(c.session_at || ''))
                    .append($('<span>').addClass('vd-chip').css({marginLeft: 'auto', color: '#475569', background: 'rgba(148,163,184,.18)'}).text(c.status))
                    .append($('<a>').addClass('vd-chip').attr({href: c.print_url, target: '_blank', rel: 'noopener'}).text('Cetak')));
            });

            vdRenderActions(r);
            

            $('#show-loading').addClass('hidden');
            $('#show-content').removeClass('hidden');
        },
        error: function () {
            $('#show-loading').addClass('hidden');
            $('#show-error').removeClass('hidden');
        },
    });
}

// ===================== Alur status =====================

var VD_ACTIONS = {
    ditinjau: {title: 'Tinjau laporan?', text: 'Status laporan akan menjadi "Ditinjau". Setelah ini laporan tidak dapat diedit lagi.', ok: 'Ya, Tinjau', done: 'Laporan sedang ditinjau'},
    approve:  {title: 'Setujui laporan?', text: 'Laporan akan disetujui dan poin pelanggaran ditambahkan ke siswa. Laporan tidak dapat dihapus lagi.', ok: 'Ya, Setujui', done: 'Laporan disetujui'},
    reject:   {title: 'Tolak laporan', noteLabel: 'Alasan penolakan', ok: 'Tolak Laporan', done: 'Laporan ditolak'},
    dibina:   {title: 'Pembinaan siswa', noteLabel: 'Catatan pembinaan', file: true, ok: 'Simpan & Mulai Pembinaan', done: 'Pembinaan dimulai'},
    selesai:  {title: 'Selesaikan laporan?', text: 'Laporan akan ditandai selesai dan berita acara pembinaan dibuat otomatis.', ok: 'Ya, Selesaikan', done: 'Laporan selesai'}
};

function vdRenderActions(r) {
    var $box = $('#show-actions').empty();
    $.each(r.actions || [], function (i, a) {
        $box.append($('<button>').attr('type', 'button').addClass('btn')
            .css({background: a.color, borderColor: a.color, color: '#fff', fontWeight: 600})
            .text(a.label)
            .on('click', function () { vdRunAction(a.status, r); }));
    });
}

function vdRunAction(status, r) {
    var cfg = VD_ACTIONS[status];
    var id = vdCurrentId;
    var spNote = '';
    
    if (r.sp && status == 'selesai') {
        var spNote = '<div class="alert alert-warning mt-5"><b>Catatan</b>: Total poin <b>'+r.t_point+'</b> telah mencapai atau melewati batas (<b>'+r.sp.code+' = '+r.sp.point+' poin</b>), sistem akan otomatis menerbitkan <b class="text-danger">'+r.sp.name+' ('+r.sp.code+')</b>.</div>';
    }
    
    // Aksi dengan catatan (reject / dibina): popup berisi form
    if (cfg.noteLabel) {
        var html = '<textarea id="vd-note" class="swal2-textarea" style="margin:12px 0 0;width:100%" placeholder="' + cfg.noteLabel + '"></textarea>';
        if (cfg.file) {
            html += '<div style="text-align:left;margin-top:10px;font-size:13px">Bukti (opsional, jpg/png/pdf maks 5MB)</div>'
                  + '<input type="file" id="vd-file" class="swal2-file" style="margin:6px 0 0;width:100%" accept=".jpg,.jpeg,.png,.webp,.pdf">';
        }
        Swal.fire({
            title: cfg.title,
            html: html,
            showCancelButton: true,
            confirmButtonText: cfg.ok,
            cancelButtonText: 'Batal',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            focusConfirm: false,
            preConfirm: function () {
                var note = $('#vd-note').val().trim();
                if (!note) {
                    Swal.showValidationMessage(cfg.noteLabel + ' wajib diisi');
                    return false;
                }
                var f = cfg.file ? $('#vd-file')[0].files[0] : null;
                return {note: note, file: f || null};
            }
        }).then(function (res) {
            if (res.isConfirmed) vdSubmitStatus(id, status, cfg, res.value.note, res.value.file);
        });
        return;
    }

    // Aksi konfirmasi biasa (tinjau / approve / selesai)
    Swal.fire({
        title: cfg.title,
        html: cfg.text + spNote,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: cfg.ok,
        cancelButtonText: 'Batal',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33'
    }).then(function (res) {
        if (res.isConfirmed) vdSubmitStatus(id, status, cfg, null, null);
    });
}

function vdSubmitStatus(id, status, cfg, note, file) {
    var fd = new FormData();
    fd.append('status', status);
    if (note) fd.append('reporter_note', note);
    if (file) fd.append('evidence', file);

    Swal.fire({title: 'Memproses...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); }});

    $.ajax({
        type: 'POST',
        url: '{{ route($route) }}/' + id + '/status',
        data: fd,
        processData: false,
        contentType: false,
        cache: false,
        headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json'},
        success: function (response) {
            Swal.fire({icon: 'success', title: cfg.done, text: response.message});
            showData(id);        // segarkan detail (tombol aksi & riwayat)
            refreshList();       // segarkan tabel + jumlah tab
        },
        error: function (err) {
            var j = err.responseJSON || {};
            var msg = j.message || 'Terjadi kesalahan.';
            if (j.errors) msg = Object.values(j.errors).map(function (e) { return e[0]; }).join('\n');
            Swal.fire({icon: 'error', title: 'Gagal', text: msg});
            showData(id);
        }
    });
}
</script>
<!-- END: show detail Modal -->