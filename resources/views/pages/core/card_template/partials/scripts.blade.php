<script>
function initCanvasPanning() {
    const $container = $('#editor-card-template');
    const $canvas = $('#preview-edit-card-template');
    let isDragging = false;
    let startX, startY, scrollLeft, scrollTop;

    // Hapus dulu event lama biar gak dobel
    $canvas.off('mousedown.panning');
    $(document).off('mousemove.panning mouseup.panning');

    // Klik tahan di area kosong
    $canvas.on('mousedown.panning', function (e) {
        if ($(e.target).closest('.draggable').length) return;

        isDragging = true;
        $container.addClass('dragging');
        startX = e.pageX;
        startY = e.pageY;
        scrollLeft = $container.scrollLeft();
        scrollTop = $container.scrollTop();

        e.preventDefault();
    });

    $(document).on('mouseup.panning', function () {
        isDragging = false;
        $container.removeClass('dragging');
    });

    $(document).on('mousemove.panning', function (e) {
        if (!isDragging) return;

        // Calculate movement dengan multiplier untuk responsiveness maksimal
        const dx = (e.pageX - startX) * 1.5;  // Multiply untuk lebih responsif
        const dy = (e.pageY - startY) * 1.5;
        
        $container.scrollLeft(scrollLeft - dx);
        $container.scrollTop(scrollTop - dy);
    });
}


// ========== DRAG & DROP + GARIS BANTU (SMART GUIDES) ==========
const SNAP_PX = 6;          // jarak snap dalam piksel layar
let snapEnabled = true;
let dragState = null;
let dragBound = false;
let dragSyncQueued = false;

function toggleSnap() {
    snapEnabled = !snapEnabled;
    $('#btn-snap').toggleClass('is-on', snapEnabled);
    if (!snapEnabled) clearGuides();
}

// Layer garis bantu berada di luar kartu (di #preview-wrapper), jadi tidak ikut tersimpan ke template
function getGuideLayer() {
    let layer = document.getElementById('snap-guides');
    if (!layer) {
        layer = document.createElement('div');
        layer.id = 'snap-guides';
        document.getElementById('preview-wrapper').appendChild(layer);
    }
    return layer;
}

function clearGuides() {
    const layer = document.getElementById('snap-guides');
    if (layer) layer.innerHTML = '';
}

// Kumpulkan titik tempel (snap): tepi kartu, tengah, batas margin, dan sisi elemen lain
function collectSnapTargets(card, el) {
    const cw = card.offsetWidth;
    const ch = card.offsetHeight;
    const cs = getComputedStyle(card);
    const pl = parseFloat(cs.paddingLeft) || 0;
    const pr = parseFloat(cs.paddingRight) || 0;
    const pt = parseFloat(cs.paddingTop) || 0;
    const pb = parseFloat(cs.paddingBottom) || 0;

    const x = [{ pos: 0, kind: 'edge' }, { pos: cw / 2, kind: 'center' }, { pos: cw, kind: 'edge' }];
    const y = [{ pos: 0, kind: 'edge' }, { pos: ch / 2, kind: 'center' }, { pos: ch, kind: 'edge' }];

    if (pl > 0) x.push({ pos: pl, kind: 'margin' });
    if (pr > 0) x.push({ pos: cw - pr, kind: 'margin' });
    if (pt > 0) y.push({ pos: pt, kind: 'margin' });
    if (pb > 0) y.push({ pos: ch - pb, kind: 'margin' });

    card.querySelectorAll('.draggable').forEach(function (o) {
        if (o === el) return;
        const l = o.offsetLeft;
        const t = o.offsetTop;
        const w = o.offsetWidth;
        const h = o.offsetHeight;
        x.push({ pos: l, kind: 'object' }, { pos: l + w / 2, kind: 'object' }, { pos: l + w, kind: 'object' });
        y.push({ pos: t, kind: 'object' }, { pos: t + h / 2, kind: 'object' }, { pos: t + h, kind: 'object' });
    });

    return {
        x: x,
        y: y,
        hintX: [pl, cw / 2, cw - pr],
        hintY: [pt, ch / 2, ch - pb]
    };
}

// Selisih terkecil antara salah satu titik elemen dan target (0 jika di luar jarak snap)
function snapDelta(points, targets, threshold) {
    let best = null;
    points.forEach(function (p) {
        targets.forEach(function (t) {
            const d = t.pos - p;
            if (Math.abs(d) <= threshold && (best === null || Math.abs(d) < Math.abs(best))) best = d;
        });
    });
    return best === null ? 0 : best;
}

// Target yang sedang sejajar dengan elemen (tanpa duplikat)
function matchTargets(points, targets) {
    const seen = {};
    const out = [];
    targets.forEach(function (t) {
        const aligned = points.some(function (p) { return Math.abs(t.pos - p) < 0.5; });
        if (!aligned) return;
        const key = Math.round(t.pos * 2);
        if (seen[key]) return;
        seen[key] = true;
        out.push(t);
    });
    return out;
}

function drawGuides(s, xMatches, yMatches, box, label, showGuides) {
    const card = s.card;
    const container = document.getElementById('preview-edit-card-template');
    const scale = card.getBoundingClientRect().width / card.offsetWidth || 1;
    const line = 1 / scale;                                   // tebal 1px di layar
    const ox = card.offsetLeft + container.offsetLeft;
    const oy = card.offsetTop + container.offsetTop;
    const cw = card.offsetWidth;
    const ch = card.offsetHeight;
    let html = '';

    if (showGuides) {
        // garis petunjuk samar: batas margin dan tengah kartu
        s.targets.hintX.forEach(function (pos) {
            if (xMatches.some(function (m) { return Math.abs(m.pos - pos) < 0.5; })) return;
            html += '<div class="snap-guide snap-hint" style="left:' + (ox + pos - line / 2) + 'px;top:' + oy + 'px;width:' + line + 'px;height:' + ch + 'px"></div>';
        });
        s.targets.hintY.forEach(function (pos) {
            if (yMatches.some(function (m) { return Math.abs(m.pos - pos) < 0.5; })) return;
            html += '<div class="snap-guide snap-hint" style="left:' + ox + 'px;top:' + (oy + pos - line / 2) + 'px;width:' + cw + 'px;height:' + line + 'px"></div>';
        });

        // garis tegas saat posisi sejajar
        xMatches.forEach(function (t) {
            html += '<div class="snap-guide snap-' + t.kind + '" style="left:' + (ox + t.pos - line / 2) + 'px;top:' + oy + 'px;width:' + line + 'px;height:' + ch + 'px"></div>';
        });
        yMatches.forEach(function (t) {
            html += '<div class="snap-guide snap-' + t.kind + '" style="left:' + ox + 'px;top:' + (oy + t.pos - line / 2) + 'px;width:' + cw + 'px;height:' + line + 'px"></div>';
        });
    }

    // label koordinat / ukuran di bawah elemen
    if (label && box) {
        html += '<div class="snap-badge" style="left:' + (ox + box.left + box.w / 2) + 'px;top:' + (oy + box.top + box.h + 8 / scale) + 'px;font-size:' + (11 / scale) + 'px;padding:' + (2 / scale) + 'px ' + (6 / scale) + 'px;border-radius:' + (4 / scale) + 'px">' + label + '</div>';
    }

    getGuideLayer().innerHTML = html;
}

function queueDragSync() {
    if (dragSyncQueued) return;
    dragSyncQueued = true;
    requestAnimationFrame(function () {
        dragSyncQueued = false;
        syncProperties();
    });
}

function endDrag(e) {
    if (!dragState) return;
    if (e && e.pointerId !== undefined && e.pointerId !== dragState.pointerId) return;
    dragState.el.classList.remove('is-dragging');
    dragState = null;
    clearGuides();
    syncProperties();
}

function draggableElements() {
    // pastikan setiap komponen punya handle resize (aman dipanggil berulang)
    document.querySelectorAll('#preview-edit-card-template .draggable').forEach(function (el) {
        if (!el.querySelector('.resize-handle')) {
            const handle = document.createElement('div');
            handle.classList.add('resize-handle');
            el.appendChild(handle);
        }
    });

    // listener dipasang sekali saja (delegasi) supaya tidak menumpuk setiap kali fungsi ini dipanggil
    if (dragBound) return;
    dragBound = true;

    // === MULAI DRAG / RESIZE ===
    document.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'mouse' && e.button !== 0) return;       // abaikan klik kanan
        if (!e.target.closest) return;
        const el = e.target.closest('#preview-edit-card-template .draggable');
        if (!el) return;
        const card = getCardEl()[0];
        if (!card || !card.contains(el)) return;

        e.preventDefault();
        if (document.activeElement && document.activeElement !== document.body) {
            document.activeElement.blur();
        }
        selectLayer(el);

        const cs = getComputedStyle(el);
        const left = parseFloat(el.style.left);
        const top = parseFloat(el.style.top);

        dragState = {
            el: el,
            card: card,
            mode: e.target.closest('.resize-handle') ? 'resize' : 'move',
            pointerId: e.pointerId,
            startX: e.clientX,
            startY: e.clientY,
            scale: card.getBoundingClientRect().width / card.offsetWidth || currentZoom,
            origLeft: isNaN(left) ? el.offsetLeft : left,
            origTop: isNaN(top) ? el.offsetTop : top,
            origW: el.offsetWidth,
            origH: el.offsetHeight,
            minW: parseFloat(cs.minWidth) || 10,
            minH: parseFloat(cs.minHeight) || 10,
            moved: false,
            targets: collectSnapTargets(card, el)
        };

        try { e.target.setPointerCapture(e.pointerId); } catch (err) { /* abaikan */ }
    });

    // === GERAKKAN ===
    document.addEventListener('pointermove', function (e) {
        const s = dragState;
        if (!s || e.pointerId !== s.pointerId) return;

        // abaikan getaran kecil agar klik biasa tidak menggeser elemen
        if (!s.moved && Math.hypot(e.clientX - s.startX, e.clientY - s.startY) < 3) return;
        if (!s.moved) {
            s.moved = true;
            s.el.classList.add('is-dragging');   // matikan transition agar drag terasa langsung
        }

        let dx = (e.clientX - s.startX) / s.scale;
        let dy = (e.clientY - s.startY) / s.scale;
        const cw = s.card.offsetWidth;
        const ch = s.card.offsetHeight;
        const th = SNAP_PX / s.scale;
        const useSnap = snapEnabled && !e.altKey;          // tahan Alt untuk menonaktifkan snap sementara

        if (s.mode === 'move') {
            const w = s.origW;
            const h = s.origH;

            // Shift = kunci ke satu sumbu
            if (e.shiftKey) {
                if (Math.abs(dx) > Math.abs(dy)) { dy = 0; } else { dx = 0; }
            }

            let left = s.origLeft + dx;
            let top = s.origTop + dy;

            if (useSnap) {
                left += snapDelta([left, left + w / 2, left + w], s.targets.x, th);
                top += snapDelta([top, top + h / 2, top + h], s.targets.y, th);
            }

            // jaga agar komponen tidak keluar dari kartu (jika ukurannya muat)
            if (w <= cw) left = Math.min(Math.max(0, left), cw - w);
            if (h <= ch) top = Math.min(Math.max(0, top), ch - h);

            s.el.style.left = Math.round(left * 100) / 100 + 'px';
            s.el.style.top = Math.round(top * 100) / 100 + 'px';

            const xMatches = useSnap ? matchTargets([left, left + w / 2, left + w], s.targets.x) : [];
            const yMatches = useSnap ? matchTargets([top, top + h / 2, top + h], s.targets.y) : [];
            drawGuides(s, xMatches, yMatches, { left: left, top: top, w: w, h: h },
                'X ' + Math.round(left) + '  Y ' + Math.round(top), useSnap);
        } else {
            let w = Math.max(s.minW, s.origW + dx);
            let h = Math.max(s.minH, s.origH + dy);

            if (e.shiftKey && s.origH > 0) {
                // Shift = pertahankan rasio (cocok untuk foto / QR)
                const ratio = s.origW / s.origH;
                if (Math.abs(dx) / s.origW > Math.abs(dy) / s.origH) { h = w / ratio; } else { w = h * ratio; }
            } else if (useSnap) {
                w += snapDelta([s.origLeft + w], s.targets.x, th);
                h += snapDelta([s.origTop + h], s.targets.y, th);
            }

            // jangan melebihi tepi kartu
            w = Math.min(w, Math.max(s.minW, cw - s.origLeft));
            h = Math.min(h, Math.max(s.minH, ch - s.origTop));

            s.el.style.width = Math.round(w * 100) / 100 + 'px';
            s.el.style.height = Math.round(h * 100) / 100 + 'px';

            const xMatches = useSnap ? matchTargets([s.origLeft + w], s.targets.x) : [];
            const yMatches = useSnap ? matchTargets([s.origTop + h], s.targets.y) : [];
            drawGuides(s, xMatches, yMatches, { left: s.origLeft, top: s.origTop, w: w, h: h },
                Math.round(w) + ' × ' + Math.round(h), useSnap);
        }

        queueDragSync();
    });

    document.addEventListener('pointerup', endDrag);
    document.addEventListener('pointercancel', endDrag);

    // cegah drag bawaan browser pada gambar di dalam kartu
    document.addEventListener('dragstart', function (e) {
        if (e.target && e.target.closest && e.target.closest('#preview-edit-card-template .draggable')) {
            e.preventDefault();
        }
    });

    // === KLIK DI LUAR KOMPONEN = LEPAS PILIHAN (seperti editor desain grafis) ===
    let pressPoint = null;
    document.addEventListener('pointerdown', function (e) {
        pressPoint = { x: e.clientX, y: e.clientY };
    }, true);
    document.addEventListener('click', function (e) {
        if (!e.target.closest) return;
        if (!e.target.closest('#editor-card-template')) return;   // klik di panel/menu tidak melepas pilihan
        if (e.target.closest('.draggable')) return;
        // abaikan jika pointer bergeser (misalnya menggeser kanvas / panning)
        if (pressPoint && Math.hypot(e.clientX - pressPoint.x, e.clientY - pressPoint.y) > 4) return;
        deselectAll();
    });

    // === GESER DENGAN KEYBOARD: panah = 1px, Shift + panah = 10px, Esc = lepas pilihan ===
    document.addEventListener('keydown', function (e) {
        const t = e.target;
        if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;

        // Undo / Redo: Ctrl/Cmd+Z, Ctrl/Cmd+Y, Ctrl/Cmd+Shift+Z
        if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key) {
            const k = e.key.toLowerCase();
            if (k === 'z' && !e.shiftKey) { e.preventDefault(); undoHistory(); return; }
            if (k === 'y' || (k === 'z' && e.shiftKey)) { e.preventDefault(); redoHistory(); return; }
        }

        const el = document.querySelector('#preview-edit-card-template .draggable.active');
        if (!el) return;

        if (e.key === 'Escape') {
            deselectAll();
            return;
        }

        const step = e.shiftKey ? 10 : 1;
        let dx = 0;
        let dy = 0;
        if (e.key === 'ArrowLeft') dx = -step;
        else if (e.key === 'ArrowRight') dx = step;
        else if (e.key === 'ArrowUp') dy = -step;
        else if (e.key === 'ArrowDown') dy = step;
        else return;

        e.preventDefault();
        const left = parseFloat(el.style.left);
        const top = parseFloat(el.style.top);
        el.style.left = ((isNaN(left) ? el.offsetLeft : left) + dx) + 'px';
        el.style.top = ((isNaN(top) ? el.offsetTop : top) + dy) + 'px';
        syncProperties();
    });
}



$(document).ready(function() {
    initCanvasPanning();
    draggableElements();
    toggleFullscreen(true);
    initOrientation();
    initLayersPanel();
    syncProperties();
    initHistory();

    $('.menu-editor-click').on('click', function (e) {
        const action = $(this).data('action');
        const elemenActive = $('.draggable.active');
        switch (action) {
            
            case 'align-left': setAlign(elemenActive, 'left'); break;
            case 'align-center': setAlign(elemenActive, 'center'); break;
            case 'align-right': setAlign(elemenActive, 'right'); break;
            case 'change-pointer': changePointer(elemenActive); break;
            case 'change-remove': removeElement(elemenActive); break;
            case 'text-bold': toggleBold(elemenActive); break;
            case 'text-italic': toggleItalic(elemenActive); break;
            case 'text-underline': toggleUnderline(elemenActive); break;
            case 'cancel': cancelCard(); break;
            case 'preview': previewCard(); break;
            case 'save': saveCard(); break;
            case 'save-only': saveOnlyCard(); break;
            case 'change-paper': changePaper(); break;
            case 'upload-font': uploadFont(); break;
            case 'clear-bg': elemenActive.css('background-color', 'transparent'); break;
            case 'bring-front': elemenActive.appendTo(elemenActive.parent()); break;
            case 'send-back': elemenActive.prependTo(elemenActive.parent()); break;
            case 'duplicate': duplicateElement(elemenActive); break;
            case 'toggle-fullscreen': toggleFullscreen(); break;
            case 'toggle-snap': toggleSnap(); break;
            case 'undo': undoHistory(); break;
            case 'redo': redoHistory(); break;
        }
        syncProperties();
    });

    $('.menu-editor-change').on('change', function (e) {
        const action = $(this).data('action');
        const elemenActive = $('.draggable.active');
        const value = $(this).val();
        switch (action) {
            case 'change-color': changeColor(elemenActive, value); break;
            case 'change-bg-color': changeBgColor(elemenActive, value); break;
            case 'change-font': changeFont(elemenActive, value); break;
            case 'add-text': addText(elemenActive, value); break;
            case 'change-card-side' : changeCardSide(value); break;
            case 'change-orientation': setOrientation(value, true); break;
        }
        syncProperties();
        // lepas fokus dropdown agar tombol panah keyboard tetap menggeser komponen (bukan mengganti pilihan dropdown)
        if (this.tagName === 'SELECT') this.blur();
    });

    // Lepas fokus input warna setelah dipilih, supaya tombol panah kembali menggeser komponen
    $('.menu-editor-live').on('change', function () {
        if (this.type === 'color') this.blur();
    });

    // Enter pada input angka = selesai mengedit, fokus kembali ke kanvas
    $('.menu-editor-input').on('keydown', function (e) {
        if (e.key === 'Enter') this.blur();
    });

    // Perubahan langsung saat memilih warna / menggeser opasitas
    $('.menu-editor-live').on('input', function () {
        const action = $(this).data('action');
        const elemenActive = $('.draggable.active');
        const value = $(this).val();
        switch (action) {
            case 'change-color': changeColor(elemenActive, value); break;
            case 'change-bg-color': changeBgColor(elemenActive, value); break;
            case 'change-card-bg': getCardEl().css('background-color', value); break;
            case 'change-opacity': changeOpacity(elemenActive, value); break;
        }
    });

    // Perubahan langsung saat mengetik / klik panah pada input angka
    $('.menu-editor-input').on('input', function () {
        const action = $(this).data('action');
        const elemenActive = $('.draggable.active');
        const value = $(this).val();
        if (value === '') return;
        switch (action) {
            case 'change-x': elemenActive.css('left', value + 'px'); break;
            case 'change-y': elemenActive.css('top', value + 'px'); break;
            case 'change-width': changeWidth(elemenActive, value); break;
            case 'change-height': changeHeight(elemenActive, value); break;
            case 'change-size': changeSize(elemenActive, value); break;
            case 'change-line-height': elemenActive.css('line-height', value); break;
            case 'change-letter-spacing': elemenActive.css('letter-spacing', value + 'px'); break;
            case 'change-radius': changeRadius(elemenActive, value); break;
        }
    });

    // Sinkronkan panel properti setelah drag / resize di kanvas
    let canvasPress = false;
    document.getElementById('editor-card-template').addEventListener('mousedown', function () {
        canvasPress = true;
    }, true);
    $(document).on('mouseup', function () {
        if (!canvasPress) return;
        canvasPress = false;
        setTimeout(syncProperties, 0);
    });

    $('.menu-editor-keyup').on('keyup', function (e) {
        const action = $(this).data('action');
        const elemenActive = $('.draggable.active');
        const value = $(this).val();
        
        switch (action) {
            case 'change-width': changeWidth(elemenActive, value); break;
            case 'change-height': changeHeight(elemenActive, value); break;
            case 'change-size': changeSize(elemenActive, value); break;
        }
    })

    // ========== TOOLTIP IMPLEMENTATION ==========
    $('.toggle-info').on('mouseenter', function (e) {
        const $tooltip = $(this).find('+ .text-xs.hidden');
        if ($tooltip.length) {
            $tooltip.removeClass('hidden');
            $tooltip.addClass('block');
        }
    });

    $('.toggle-info').on('mouseleave', function (e) {
        const $tooltip = $(this).find('+ .text-xs.block');
        if ($tooltip.length) {
            $tooltip.removeClass('block');
            $tooltip.addClass('hidden');
        }
    });

    $('#card_front').change(function() {
        var file = this.files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#preview-edit-card-template-front').css('background-image', 'url(' + e.target.result + ')');
        };
        reader.readAsDataURL(file);
    })

    $('#card_back').change(function() {
        var file = this.files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#preview-edit-card-template-back').css('background-image', 'url(' + e.target.result + ')');
        };
        reader.readAsDataURL(file);
    })


    
})


// Mengembalikan jqXHR. Pemanggil harus menunggu .done() sebelum membuka preview / pindah halaman,
// kalau tidak preview bisa dibuat dari data lama (permintaan simpan belum selesai atau dibatalkan saat navigasi).
function saveAjaxCard() {
    const $form = $('#form-edit-card-template');
    return $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: new FormData($form[0]),
        contentType: false,
        processData: false
    });
}

function saveFailed(xhr) {
    const msg = (xhr && xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menyimpan desain kartu.';
    toastr.error(msg);
}

// ========== HTML kartu yang bersih & mandiri untuk disimpan ==========
// Gaya tipografi hasil render (ukuran, line-height, warna, rata teks, dst.) dibekukan ke inline style,
// sedangkan class pilihan (active) dan handle resize dibuang. Dengan begitu halaman preview/PDF
// tidak bergantung pada CSS bawaan editor (font global, line-height, warna teks).
function freezeTextStyle(el) {
    const cs = getComputedStyle(el);
    const out = {
        'font-size': cs.fontSize,
        'font-weight': cs.fontWeight,
        'font-style': cs.fontStyle,
        'letter-spacing': cs.letterSpacing,
        'color': cs.color,
        'text-align': cs.textAlign,
        'text-decoration-line': cs.textDecorationLine
    };
    // line-height disimpan sebagai rasio (bukan px) supaya tetap ikut berubah saat ukuran font diganti
    const lh = parseFloat(cs.lineHeight);
    const fs = parseFloat(cs.fontSize);
    if (!isNaN(lh) && fs) out['line-height'] = String(Math.round(lh / fs * 1000) / 1000);
    return out;
}

function getCardHtml(side) {
    const $card = $('#preview-edit-card-template-' + side);
    if (!$card.length) return '';
    const wrap = $card.parent()[0];

    // lepas sementara status "active" (teks hijau) agar yang dibaca adalah gaya asli komponen
    const actives = Array.from(wrap.querySelectorAll('.draggable.active'));
    actives.forEach(function (el) { el.classList.remove('active'); });

    const frozen = Array.from(wrap.querySelectorAll('.draggable')).map(function (el) {
        return el.querySelector('img') ? null : freezeTextStyle(el);
    });

    actives.forEach(function (el) { el.classList.add('active'); });

    const clone = wrap.cloneNode(true);
    clone.querySelectorAll('.resize-handle').forEach(function (n) { n.remove(); });
    clone.querySelectorAll('.draggable').forEach(function (el, i) {
        el.classList.remove('active', 'is-dragging');
        if (!el.getAttribute('class')) el.setAttribute('class', 'draggable');
        const f = frozen[i];
        if (!f) return;
        Object.keys(f).forEach(function (p) {
            if (f[p]) el.style.setProperty(p, f[p]);
        });
    });
    return clone.innerHTML;
}

function syncContentFields() {
    $('#content_front').val(getCardHtml('front'));
    $('#content_back').val(getCardHtml('back'));
}



// ========== Lepas pilihan komponen ==========
function deselectAll() {
    $('#preview-edit-card-template .draggable').removeClass('active');
    syncProperties();
}

// ========== UNDO / REDO ==========
// Setiap perubahan pada kartu (geser, resize, tambah, hapus, warna, dll.) direkam otomatis
// lewat MutationObserver, lalu digabung (debounce) menjadi satu langkah riwayat.
const HISTORY_LIMIT = 100;
let historyStack = [];
let historyIndex = -1;
let historyTimer = null;
const dataUrlIds = new Map();
const dataUrlList = [];

// gambar base64 (mis. background yang baru diupload) disimpan sekali saja agar riwayat tidak membengkak
function packSnapshot(html) {
    return html.replace(/data:[a-z]+\/[a-z0-9.+-]+;base64,[A-Za-z0-9+\/=]+/gi, function (m) {
        let id = dataUrlIds.get(m);
        if (id === undefined) {
            id = dataUrlList.length;
            dataUrlList.push(m);
            dataUrlIds.set(m, id);
        }
        return '__DU' + id + '__';
    });
}

function unpackSnapshot(s) {
    return s.replace(/__DU(\d+)__/g, function (_, i) { return dataUrlList[+i]; });
}

// status pilihan (active / is-dragging) tidak dianggap perubahan
function serializeCard() {
    const root = document.getElementById('preview-edit-card-template');
    if (!root) return '';
    const clone = root.cloneNode(true);
    clone.querySelectorAll('.active, .is-dragging').forEach(function (n) {
        n.classList.remove('active', 'is-dragging');
    });
    return packSnapshot(clone.innerHTML);
}

function updateHistoryButtons() {
    $('[data-action="undo"]').prop('disabled', historyIndex <= 0 && !historyTimer);
    $('[data-action="redo"]').prop('disabled', historyIndex >= historyStack.length - 1);
}

function commitHistory() {
    clearTimeout(historyTimer);
    historyTimer = null;
    const snap = serializeCard();
    if (snap === historyStack[historyIndex]) {
        updateHistoryButtons();
        return;
    }
    historyStack = historyStack.slice(0, historyIndex + 1);   // langkah redo dibuang jika ada perubahan baru
    historyStack.push(snap);
    if (historyStack.length > HISTORY_LIMIT) historyStack.shift();
    historyIndex = historyStack.length - 1;
    updateHistoryButtons();
}

function scheduleHistory() {
    clearTimeout(historyTimer);
    historyTimer = setTimeout(commitHistory, 350);
    updateHistoryButtons();
}

function initHistory() {
    const root = document.getElementById('preview-edit-card-template');
    if (!root) return;

    historyStack = [serializeCard()];
    historyIndex = 0;
    updateHistoryButtons();

    new MutationObserver(scheduleHistory).observe(root, {
        childList: true,
        subtree: true,
        attributes: true,
        characterData: true
    });
}

function restoreHistory(index) {
    const root = document.getElementById('preview-edit-card-template');
    if (!root || !historyStack[index]) return;

    // ingat komponen yang sedang dipilih (berdasarkan urutan) agar pilihan tidak hilang
    const before = Array.from(root.querySelectorAll('.draggable'));
    const activeIdx = before.findIndex(function (n) { return n.classList.contains('active'); });
    const oldOrientation = getOrientation();

    clearGuides();
    root.innerHTML = unpackSnapshot(historyStack[index]);
    historyIndex = index;
    draggableElements();

    if (activeIdx >= 0) {
        const target = root.querySelectorAll('.draggable')[activeIdx];
        if (target) target.classList.add('active');
    }

    if (getOrientation() !== oldOrientation) {
        $('#card-orientation').val(getOrientation());
        applyZoom();
    }

    // samakan baseline dengan hasil render browser agar tidak dianggap perubahan baru
    historyStack[index] = serializeCard();
    clearTimeout(historyTimer);
    historyTimer = null;
    renderLayers();
    syncProperties();
    updateHistoryButtons();
}

function undoHistory() {
    if (historyTimer) commitHistory();          // simpan perubahan yang belum tercatat dulu
    if (historyIndex > 0) restoreHistory(historyIndex - 1);
}

function redoHistory() {
    if (historyTimer) commitHistory();
    if (historyIndex < historyStack.length - 1) restoreHistory(historyIndex + 1);
}

// === Tambahan fungsi cepat ===
// ========== set align ==========
function setAlign(el, align) {
    $(el).css('text-align', align);
}
// ========== Hapus Elemen ==========
function removeElement(el) {
    $(el).remove();
}
// ========== Ganti Pointer ==========
function changePointer(el) {
    const $el = $(el);
    $el.removeClass('active');
}
// ========== Ganti Bold ==========
function toggleBold(el) {
    const $el = $(el);
    $el.css('font-weight', $el.css('font-weight') === '700' || $el.css('font-weight') === 'bold' ? 'normal' : 'bold');
}
// ========== Ganti Italic ==========
function toggleItalic(el) {
    const $el = $(el);
    $el.css('font-style', $el.css('font-style') === 'italic' ? 'normal' : 'italic');
}
// ========== Ganti Underline ==========
function toggleUnderline(el) {
    const $el = $(el);
    $el.css('text-decoration', $el.css('text-decoration-line') === 'underline' ? 'none' : 'underline');
}
// ========== Ganti Lebar ==========
function changeWidth(el, width) {
    const $el = $(el);
    $el.css('width', width + 'px');
}
// ========== Ganti Tinggi ==========
function changeHeight(el, height) {
    const $el = $(el);
    $el.css('height', height + 'px');
}
// ========== Font Size ==========
function changeSize(el, size) {
    const $el = $(el);
    $el.css('font-size', size+'px');
}
// ========== Ganti Warna ==========
function changeColor(el, color) {
    const $el = $(el);
    $el.css('color', color);
}
// ========== Ganti Warna Background ==========
function changeBgColor(el, color) {
    const $el = $(el);
    $el.css('background-color', color);
}
// ========== Ganti Font ==========
function changeFont(el, font) {
    const $el = $(el);
    $el.css('font-family', font);
}
// ========== Kartu aktif (front / back) ==========
function getCardEl() {
    return $('#preview-edit-card-template-front, #preview-edit-card-template-back').first();
}

// ========== Tambah Text / Foto / QR / Barcode ==========
function addText(el, text) {
    if (!text) return;

    // Komponen gambar: default tampil di tengah kartu dengan lebar 50%
    const imageMap = {
        '[photo]':   { src: '{{ asset("storage/avatar/user.png") }}',     fit: 'cover' },
        '[qr_code]': { src: '{{ asset("storage/default/qr_code.png") }}', fit: 'contain' },
        '[barcode]': { src: '{{ asset("storage/default/barcode.png") }}', fit: 'contain' }
    };
    const image = imageMap[text];

    const element = image
        ? '<img src="' + image.src + '" style="display:block;width:100%;height:100%;object-fit:' + image.fit + ';">'
        : text;

    const $card = getCardEl();
    const $text = $('<div class="draggable">' + element + '</div>');
    $card.append($text);

    if (image) {
        placeCentered($text, 0.5);
    }

    // komponen baru langsung terpilih
    $('.draggable').removeClass('active');
    $text.addClass('active');

    draggableElements();
    setTimeout(() => {
        $('[data-action="add-text"]').val('');
    }, 1000);
}

// Posisikan elemen di tengah kartu (horizontal & vertikal) dengan lebar = ratio * lebar kartu
function placeCentered(el, widthRatio) {
    const $el = $(el);
    const card = getCardEl()[0];
    if (!card) return;

    const cardW = card.offsetWidth;
    const cardH = card.offsetHeight;
    const width = Math.round(cardW * widthRatio);

    // dipakai px (bukan %), karena drag/resize membaca left/top dalam px
    $el.css({
        width: width + 'px',
        left: Math.round((cardW - width) / 2) + 'px',
        top: '0px'
    });

    const centerVertical = () => {
        const top = Math.max(0, Math.round((cardH - $el[0].offsetHeight) / 2));
        $el.css('top', top + 'px');
    };

    // tinggi baru diketahui setelah gambar selesai dimuat
    const img = $el.find('img')[0];
    if (img && !img.complete) {
        img.addEventListener('load', centerVertical, { once: true });
        img.addEventListener('error', centerVertical, { once: true });
    } else {
        centerVertical();
    }
}

// ========== Orientasi kartu (landscape / portrait) ==========
const CARD_LONG_MM = 85.6;
const CARD_SHORT_MM = 53.98;

function getOrientation() {
    return getCardEl().attr('data-orientation') || 'landscape';
}

function setOrientation(orientation, remap) {
    const card = getCardEl()[0];
    if (!card) return;

    const isPortrait = orientation === 'portrait';
    const oldW = card.offsetWidth;
    const oldH = card.offsetHeight;

    // disimpan di elemen kartu (ikut tersimpan ke content_front / content_back)
    card.setAttribute('data-orientation', isPortrait ? 'portrait' : 'landscape');
    card.style.width = (isPortrait ? CARD_SHORT_MM : CARD_LONG_MM) + 'mm';
    card.style.height = (isPortrait ? CARD_LONG_MM : CARD_SHORT_MM) + 'mm';

    const newW = card.offsetWidth;
    const newH = card.offsetHeight;

    // geser posisi komponen secara proporsional agar tetap berada di dalam kartu
    if (remap && oldW && oldH) {
        const rx = newW / oldW;
        const ry = newH / oldH;
        $(card).find('.draggable').each(function () {
            const left = (parseFloat(this.style.left) || 0) * rx;
            const top = (parseFloat(this.style.top) || 0) * ry;
            const maxLeft = Math.max(0, newW - this.offsetWidth);
            const maxTop = Math.max(0, newH - this.offsetHeight);
            this.style.left = Math.round(Math.min(Math.max(0, left), maxLeft)) + 'px';
            this.style.top = Math.round(Math.min(Math.max(0, top), maxTop)) + 'px';
        });
    }

    $('#card-orientation').val(isPortrait ? 'portrait' : 'landscape');
    applyZoom();
}

function initOrientation() {
    const $card = getCardEl();
    if (!$card.length) return;

    const fromUrl = new URLSearchParams(window.location.search).get('orientation');
    const saved = $card.attr('data-orientation') || 'landscape';
    const target = (fromUrl === 'portrait' || fromUrl === 'landscape') ? fromUrl : saved;

    // remap hanya jika orientasi dari URL (sisi lain) berbeda dengan yang tersimpan
    setOrientation(target, target !== saved);
}

// ========== Panel daftar komponen (seperti Layers di Figma) ==========
let dragLayerEl = null;

function describeLayer(el) {
    const $el = $(el);
    const $img = $el.find('img').first();

    if ($img.length) {
        const src = ($img.attr('src') || '').toLowerCase();
        if (src.includes('qr_code')) return { icon: 'fa-qrcode', name: 'QR Code' };
        if (src.includes('barcode')) return { icon: 'fa-barcode', name: 'Barcode' };
        if (src.includes('user.png') || src.includes('avatar')) return { icon: 'fa-user', name: 'Foto' };
        return { icon: 'fa-image', name: 'Gambar' };
    }

    const raw = $el.clone().children().remove().end().text().trim();
    return { icon: 'fa-font', name: raw.replace(/^\[|\]$/g, '') || 'Teks' };
}

function selectLayer(el) {
    $('.draggable').removeClass('active');
    $(el).addClass('active');
}

function renderLayers() {
    const $list = $('#layers-list');
    if (!$list.length) return;

    // urutan terbalik: komponen paling atas di daftar = paling depan di kartu
    const els = getCardEl().find('.draggable').toArray().reverse();
    $('#layers-count').text(els.length);

    if (!els.length) {
        $list.html('<p class="layers-empty">Belum ada komponen.<br>Tambahkan lewat menu Teks.</p>');
        return;
    }

    $list.empty();
    els.forEach(function (el) {
        const info = describeLayer(el);
        const $item = $('<div class="layer-item" draggable="true"></div>')
            .toggleClass('active', el.classList.contains('active'));

        $item.append('<i class="fa ' + info.icon + ' layer-icon"></i>');
        $item.append($('<span class="layer-name"></span>').text(info.name));
        $item.append('<button type="button" class="layer-delete" title="Hapus"><i class="fa fa-trash"></i></button>');

        $item.on('click', function (e) {
            if ($(e.target).closest('.layer-delete').length) return;
            selectLayer(el);
        });

        $item.find('.layer-delete').on('click', function () {
            $(el).remove();
            renderLayers();
        });

        // --- drag & drop untuk mengubah urutan tumpukan ---
        $item.on('dragstart', function (e) {
            dragLayerEl = el;
            $item.addClass('dragging');
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', '');
        });

        $item.on('dragend', function () {
            dragLayerEl = null;
            $('.layer-item').removeClass('dragging drop-above drop-below');
        });

        $item.on('dragover', function (e) {
            if (!dragLayerEl || dragLayerEl === el) return;
            e.preventDefault();
            const rect = $item[0].getBoundingClientRect();
            const above = e.originalEvent.clientY < rect.top + rect.height / 2;
            $item.toggleClass('drop-above', above).toggleClass('drop-below', !above);
        });

        $item.on('dragleave', function () {
            $item.removeClass('drop-above drop-below');
        });

        $item.on('drop', function (e) {
            e.preventDefault();
            if (!dragLayerEl || dragLayerEl === el) return;
            const rect = $item[0].getBoundingClientRect();
            const above = e.originalEvent.clientY < rect.top + rect.height / 2;
            // elemen terakhir di DOM = paling depan, jadi "di atas" pada daftar = setelah target di DOM
            if (above) {
                $(el).after(dragLayerEl);
            } else {
                $(el).before(dragLayerEl);
            }
            renderLayers();
        });

        $list.append($item);
    });
}

function initLayersPanel() {
    renderLayers();

    const target = document.getElementById('preview-edit-card-template');
    if (!target) return;

    // sinkronkan daftar saat komponen ditambah, dihapus, atau dipilih di kanvas
    let queued = false;
    new MutationObserver(function () {
        if (queued) return;
        queued = true;
        requestAnimationFrame(function () {
            queued = false;
            renderLayers();
            syncProperties();
        });
    }).observe(target, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
}

// ========== Opasitas & radius ==========
function changeOpacity(el, value) {
    $(el).css('opacity', value / 100);
    $('#prop-opacity-label').text(value + '%');
}

function changeRadius(el, value) {
    // radius juga diterapkan ke gambar di dalamnya agar foto bisa dibuat membulat
    $(el).css('border-radius', value + 'px');
    $(el).find('img').css('border-radius', value + 'px');
}

// ========== Duplikat elemen ==========
function duplicateElement(el) {
    const $el = $(el).first();
    if (!$el.length) return;

    const $copy = $el.clone().removeClass('active');
    $copy.css({
        left: (parseFloat($el[0].style.left) || 0) + 10 + 'px',
        top: (parseFloat($el[0].style.top) || 0) + 10 + 'px'
    });
    $el.after($copy);
    selectLayer($copy[0]);
    draggableElements();
}

// ========== Mode layar penuh ==========
function toggleFullscreen(force) {
    const $root = $('#card-editor-root');
    if (!$root.length) return;

    const on = typeof force === 'boolean' ? force : !$root.hasClass('is-fullscreen');
    $root.toggleClass('is-fullscreen', on);
    document.body.style.overflow = on ? 'hidden' : '';
    $('[data-action="toggle-fullscreen"] i')
        .toggleClass('fa-compress', on)
        .toggleClass('fa-expand', !on);

    setTimeout(applyZoom, 50);
}

// ========== Panel properti (kanan) ==========
function rgbToHex(color) {
    const nums = (color || '').match(/[\d.]+/g);
    if (!nums || nums.length < 3) return '#000000';
    return '#' + nums.slice(0, 3).map(function (n) {
        return ('0' + Math.round(parseFloat(n)).toString(16)).slice(-2);
    }).join('');
}

function isTransparentColor(color) {
    return !color || color === 'transparent' || /rgba\(.*,\s*0\)\s*$/.test(color);
}

// Isi panel properti sesuai elemen yang sedang dipilih (atau kartu jika tidak ada)
function syncProperties() {
    const $panel = $('#props-panel');
    if (!$panel.length) return;

    const card = getCardEl()[0];
    if (card) {
        $('#prop-card-bg').val(rgbToHex(getComputedStyle(card).backgroundColor));
    }

    const el = $('.draggable.active')[0];
    $panel.toggleClass('has-selection', !!el);

    if (!el) {
        $('#props-target').text('Kartu');
        return;
    }

    const cs = getComputedStyle(el);
    $('#props-target').text(describeLayer(el).name);
    $('#props-text').toggleClass('is-disabled', $(el).find('img').length > 0);

    // posisi & ukuran
    $('#prop-x').val(Math.round(parseFloat(el.style.left) || 0));
    $('#prop-y').val(Math.round(parseFloat(el.style.top) || 0));
    $('#prop-w').val(Math.round(el.offsetWidth));
    $('#prop-h').val(Math.round(el.offsetHeight));

    // teks
    const fontSize = parseFloat(cs.fontSize);
    const lineHeight = parseFloat(cs.lineHeight);
    $('#prop-font').val(cs.fontFamily.split(',')[0].replace(/["']/g, '').trim());
    $('#prop-size').val(Math.round(fontSize));
    $('#prop-line-height').val(isNaN(lineHeight) ? '' : Math.round(lineHeight / fontSize * 100) / 100);
    $('#prop-letter').val(parseFloat(cs.letterSpacing) || 0);
    $('#prop-color').val(rgbToHex(cs.color));

    $('[data-action="text-bold"]').toggleClass('is-on', cs.fontWeight === 'bold' || parseInt(cs.fontWeight, 10) >= 600);
    $('[data-action="text-italic"]').toggleClass('is-on', cs.fontStyle === 'italic');
    $('[data-action="text-underline"]').toggleClass('is-on', (cs.textDecorationLine || '').indexOf('underline') !== -1);
    $('[data-action="align-left"]').toggleClass('is-on', cs.textAlign === 'left' || cs.textAlign === 'start');
    $('[data-action="align-center"]').toggleClass('is-on', cs.textAlign === 'center');
    $('[data-action="align-right"]').toggleClass('is-on', cs.textAlign === 'right' || cs.textAlign === 'end');

    // tampilan
    $('#prop-fill').val(isTransparentColor(cs.backgroundColor) ? '#ffffff' : rgbToHex(cs.backgroundColor));
    const opacity = Math.round(parseFloat(cs.opacity) * 100);
    $('#prop-opacity').val(opacity);
    $('#prop-opacity-label').text(opacity + '%');
    $('#prop-radius').val(Math.round(parseFloat(cs.borderTopLeftRadius) || 0));
}

// ========= Ganti Sisi Kartu ==========
function changeCardSide(side) {
    $('#form-edit-card-template').attr('action', "{{ route('core.card-template.update', $template_id) }}");
    syncContentFields();
    const orientation = getOrientation();
    saveAjaxCard().done(function () {
        window.location.href = "{{ route('core.card-template.edit', ['id' => $template_id]) }}?card=" + side + "&orientation=" + orientation;
    }).fail(saveFailed);
}
// ========== cancelCard ==========
function cancelCard() {
    window.location.href = "{{ route('core.card-template.index') }}";
}
// ========== previewCard ==========
function previewCard() {
    $('#form-edit-card-template').attr('action', "{{ route('core.card-template.update', $template_id) }}");
    syncContentFields();
    // buka tab sekarang (masih dalam klik pengguna, supaya tidak diblokir popup blocker), isi alamatnya setelah simpan selesai
    const win = window.open('', '_blank');
    try { if (win) win.document.write('<p style="font-family:sans-serif;padding:16px">Menyiapkan preview...</p>'); } catch (e) { /* abaikan */ }
    saveAjaxCard().done(function () {
        if (win) win.location.href = "{{ route('core.card-template.preview', $template_id) }}";
    }).fail(function (xhr) {
        if (win) win.close();
        saveFailed(xhr);
    });
}

// ========== saveCard ==========
function saveCard() {
    $('#form-edit-card-template').attr('action', "{{ route('core.card-template.update', $template_id) }}");
    syncContentFields();
    saveAjaxCard().done(function () {
        window.location.href = "{{ route('core.card-template.index') }}";
    }).fail(saveFailed);
}
// ========== saveOnlyCard ==========
function saveOnlyCard() {
    $('#form-edit-card-template').attr('action', "{{ route('core.card-template.update', $template_id) }}");
    syncContentFields();
    saveAjaxCard().done(function () {
        toastr.success('Data berhasil diperbarui!');
    }).fail(saveFailed);
}
// ========== uploadFont ==========
function uploadFont() {
    $('#font').click();
    $('#font').on('change', function() {
        const file = this.files[0];
        $('#form-edit-card-template').attr('action', "{{ route('core.card-template.update', $template_id) }}");
        syncContentFields();
        saveAjaxCard().always(function () {
            $('#form-font').submit();
            $('#form-font')[0].reset();
        });
    });

    $('#form-font').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            type: 'POST',
            data:  new FormData(this),
            processData: false,
            contentType: false,  
            cache: false,
            url: $(this).attr('action'),
            success: function (response) {
                window.location.reload();
            }, error: function (xhr, status, error) {
                toastr.error(xhr.responseJSON.message);
            }
        })
    })
}


// ========== changePaper ==========
let currentZoom = 3; // skala awal (3x untuk detail card)

function changePaper() {
    const $el = $('#preview-edit-card-template');
    const $format = $('#format option:selected');
    const orientation = $('#orientation').val();

    // Ambil ukuran dari data-size, misal "210 × 297"
    const sizeText = $format.data('size');
    if (!sizeText) return;

    let [width, height] = sizeText.split('×').map(s => parseFloat(s.trim()));
    const unit = 'mm';

    // Tukar width/height kalau orientasi landscape
    if (orientation === 'landscape') {
        [width, height] = [height, width];
    }
    
    $('[name=width]').val(width);
    $('[name=height]').val(height);
    // === Terapkan ukuran asli ke elemen preview ===
    $el.css({
        width: width + unit,
        height: height + unit,
        position: 'relative',
        overflow: 'hidden',
        backgroundColor: '#fff',
        transform: 'none', // pastikan tidak ada scale
    });
    applyZoom();
    draggableElements();
    initCanvasPanning();

}

function applyZoom() {
    const $container = $('#editor-card-template');
    const $wrapper = $('#preview-wrapper');
    const $el = $('#preview-edit-card-template');

    // Reset transform & ukuran wrapper dulu untuk dapat ukuran asli
    // (wajib agar perubahan landscape <-> portrait terukur ulang)
    $el.css('transform', 'none');
    $wrapper.css({ transform: 'none', width: 'auto', height: 'auto', margin: 'auto' });
    
    // Ambil ukuran asli elemen (dalam px)
    const el = $el[0];
    const originalWidth = el.offsetWidth;
    const originalHeight = el.offsetHeight;
    
    // Hitung container size
    const containerWidth = $container.width();
    const containerHeight = $container.height();
    
    // Hitung ukuran scaled
    const scaledWidth = originalWidth * currentZoom;
    const scaledHeight = originalHeight * currentZoom;

    // Apply scale pada wrapper dengan transform-origin TOP-LEFT
    // Ini penting agar content tidak overflow keluar dari scrollable area
    $wrapper.css({
        width: originalWidth + 'px',
        height: originalHeight + 'px',
        transform: `scale(${currentZoom})`,
        transformOrigin: 'center center',
        display: 'block',
        margin: 'auto',
    });

    // Jangan scale el, sudah di-scale via wrapper
    $el.css({
        transform: 'none',
    });

    // Center scroll positioning dengan calculation yang proper
    // Dengan transform-origin top-left, content membesar ke kanan-bawah
    // Jadi kita perlu auto-center dengan proper scroll math
    
    if (scaledWidth > containerWidth) {
        // Ada horizontal scroll, center it dengan margin left yang proper
        const expandWidth = scaledWidth - originalWidth;
        const centerMargin = expandWidth / 2;
        
        $wrapper.css({
            marginLeft: centerMargin + 'px',
        });
        
        $container.scrollLeft((scaledWidth - containerWidth) / 2);
    } else {
        $wrapper.css({
            marginLeft: 'auto',
        });
        $container.scrollLeft(0);
    }

    if (scaledHeight > containerHeight) {
        // Ada vertical scroll, center it
        const centerScrollTop = (scaledHeight - originalHeight) / 2;
        $wrapper.css({
            marginTop: centerScrollTop + 'px',
        })
        $container.scrollTop(centerScrollTop);
    } else {
        $container.scrollTop(0);
    }

    updateZoomDisplay();
}

function updateZoomDisplay() {
    var persentage = Math.round((currentZoom/3) * 100);
    $('#zoom-level').text(persentage + '%');
}

function zoomIn() {
    currentZoom = Math.min(currentZoom + 0.1, 5);
    applyZoom();
    draggableElements();
    initCanvasPanning();
}

function zoomOut() {
    currentZoom = Math.max(currentZoom - 0.1, 0.2);
    applyZoom();
    draggableElements();
    initCanvasPanning();
}

function resetZoom() {
    currentZoom = 3;
    applyZoom();
    draggableElements();
    initCanvasPanning();

}

// Tambahkan dukungan zoom pakai Ctrl + scroll
$('#editor-card-template').on('wheel', function(e) {
    if (e.ctrlKey) {
        e.preventDefault();
        if (e.originalEvent.deltaY < 0) {
            zoomIn();
        } else {
            zoomOut();
        }
    }
});


</script>