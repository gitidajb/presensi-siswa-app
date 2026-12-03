@foreach ($fonts as $item)
    <style>
        @font-face {
            font-family: '{{$item->font_family}}';
            font-style: normal;
            font-weight: normal;
            src: url('{{asset("storage/".$item->file_path)}}') format('truetype');
        }        
    </style>
@endforeach
<style>

:root{
  /* ubah --card-scale untuk memperbesar/memperkecil preview (default 1) */
  --card-scale: 1;
  --card-width-mm: 85.6mm;
  --card-height-mm: 53.98mm;
  --card-radius-mm: 3.2mm; /* radius sudut kartu ~3.2mm (sekitar 0.126 in) */
  --card-padding-mm: 3mm;
  --card-bg: linear-gradient(180deg, #ffffff 0%, #f6f8fb 100%);
  --card-border: .1px solid rgb(183, 183, 183);
  --card-shadow: 0 6px 18px rgba(20,30,50,0.08);
}
.z-index-1{
    z-index: 1;
}
.sm\:hidden {
    display: none;
}

@media (min-width: 640px) {
  .sm\:hidden {
    display: inline;
  }
}

/* ========== CONTAINER & WRAPPER STYLING ========== */

/* Container untuk editor */
#editor-card-template {
    overflow: auto;
    flex: 1 1 0%;
    min-width: 0;
    width: auto;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    position: relative;
    scroll-behavior: smooth;
    padding: 2rem;
    max-height: calc(100vh - 15rem);
    min-height: calc(100vh - 15rem);
}

/* Wrapper yang berisi card */
#preview-wrapper {
    display: inline-block;
    position: relative;
    background: transparent;
    margin: 0;
    padding: 0;
    transform: scale(3);
    margin: auto auto;
    /* margin: 555.3px auto auto; */
    /* Transform akan di-update oleh JavaScript */
}

/* Kontainer card individual */
#preview-edit-card-template {
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: center;
    position: relative;
}

/* Card front & back styling */
#preview-edit-card-template-front,
#preview-edit-card-template-back {
    /* ukuran fisik */
    width: var(--card-width-mm);
    height: var(--card-height-mm);

    /* fallback dalam px (untuk browser yang tidak mendukung mm dengan tepat) */
    width: calc(85.6mm);
    height: calc(53.98mm);

    /* skala untuk tampilan responsive / thumbnail */
    transform-origin: top left;
    transform: scale(var(--card-scale));

    /* styling */
    border: var(--card-border);
    border-radius: var(--card-radius-mm);
    padding: var(--card-padding-mm);
    box-shadow: var(--card-shadow);
    box-sizing: border-box;

    /* tipografi & layout internal */
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 6px;

    /* agar mudah dilihat di halaman */
    margin: 12px;
    overflow: hidden;
    background: #fff;
    background-size: cover;
    position: relative;
    z-index: 0;
    flex-shrink: 0;
}

#editor-card-template.dragging {
    cursor: grabbing !important;
}

.draggable {
    user-select: none;
    position: absolute;
    cursor: move;
    /* padding: 8px 12px;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid #ddd; */
    transition: all 0.2s ease;
    min-width: 50px;
    min-height: 20px;
    box-sizing: border-box;
}

.draggable:hover {
    /* box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15); */
    /* background: rgba(255, 255, 255, 1); */
}

.draggable.active {
    /* border: none !important; */
    /* box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); */
    /* background: rgba(255, 255, 255, 1); */
}
.context-menu {
    display: none;
    position: absolute;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    z-index: 0;
    padding: 6px 8px;
    min-width: 180px;
}

.context-menu .menu-group {
    display: flex;
    justify-content: space-between;
    gap: 4px;
    margin-bottom: 6px;
}

.context-menu .menu-group:last-child {
    margin-bottom: 0;
}

.context-menu button {
    flex: 1;
    border: none;
    padding: 6px 8px;
    font-size: 13px;
    color: #374151;
    cursor: pointer;
    transition: all 0.2s ease;
}

.context-menu button:hover {
    background: #e0f2fe;
    border-color: #3b82f6;
    color: #1e3a8a;
}

.draggable.active img{
    background: #fff;
    border: .1px solid #3b82f6;
}
.draggable.active {
    color: green;
    /* opacity: 0.5; */
    /* background: #fff; */
    /* border: .1px solid #3b82f6; */
}


.context-menu .dropdown {
    position: relative;
}

.context-menu .dropdown-toggle::after {
    content: '';
}

.menu .dropdown-menu {
    position: absolute;
    margin-left: 10px;
    margin-top: 2px;
    display: flex;
    z-index: 1;
    flex-direction: column;
    background: #f9fafb;
}
.menu .dropdown-menu.hidden{
    display: none;
}

.menu .dropdown-menu button {
    font-size: 13px;
    padding-left: 12px;
}
.change-pointer span{
    display: inline-block;
    transform: rotate(225deg);
}
.detail-info.hidden{

}
.detail-info{
    background: #ffffff;
    position: absolute;
    z-index: 2;
    width: 100px;
    padding: 10px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

/* Handle kecil di pojok kanan bawah */
.draggable .resize-handle {
    display: none !important;
    position: absolute;
    bottom: -6px;
    right: -6px;
    width: 12px;
    height: 12px;
    background: #007bff;
    border-radius: 2px;
    cursor: se-resize;
    display: none;
}

/* Tampilkan handle kalau elemen aktif */
.draggable.active .resize-handle {
    display: block;
}
/* ========== PANEL KOMPONEN (LAYERS) ========== */
#editor-layout {
    display: flex;
    align-items: stretch;
}

#layers-panel {
    flex: 0 0 240px;
    width: 240px;
    height: calc(100vh - 15rem);
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-right: none;
}

.layers-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.layers-count {
    min-width: 22px;
    padding: 0 6px;
    border-radius: 999px;
    background: #f3f4f6;
    color: #6b7280;
    font-size: 11px;
    font-weight: 500;
    text-align: center;
}

#layers-list {
    flex: 1;
    overflow-y: auto;
    padding: 6px;
}

.layers-empty {
    padding: 16px 8px;
    font-size: 12px;
    line-height: 1.5;
    color: #9ca3af;
    text-align: center;
}

.layer-item {
    position: relative;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 8px;
    border: 1px solid transparent;
    border-radius: 6px;
    font-size: 13px;
    color: #374151;
    cursor: pointer;
    user-select: none;
}

.layer-item:hover {
    background: #f3f4f6;
}

.layer-item.active {
    background: #dbeafe;
    border-color: #93c5fd;
    color: #1e3a8a;
}

.layer-item.dragging {
    opacity: .4;
}

.layer-item.drop-above::before,
.layer-item.drop-below::after {
    content: '';
    position: absolute;
    left: 4px;
    right: 4px;
    height: 2px;
    background: #3b82f6;
    border-radius: 2px;
}

.layer-item.drop-above::before { top: -2px; }
.layer-item.drop-below::after { bottom: -2px; }

.layer-icon {
    flex: 0 0 16px;
    text-align: center;
    color: #6b7280;
}

.layer-item.active .layer-icon {
    color: #2563eb;
}

.layer-name {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.layer-delete {
    padding: 2px 5px;
    border: none;
    background: none;
    color: #ef4444;
    cursor: pointer;
    opacity: 0;
}

.layer-item:hover .layer-delete,
.layer-item.active .layer-delete {
    opacity: 1;
}

@media (max-width: 1023px) {
    #editor-layout {
        flex-direction: column;
    }

    #layers-panel {
        flex: none;
        width: 100%;
        height: 12rem;
        border-right: 1px solid #e5e7eb;
        border-bottom: none;
    }
}
/* ========== EDITOR LAYAR PENUH ========== */
#card-editor-root.is-fullscreen {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 99999;
    display: flex;
    flex-direction: column;
    margin: 0 !important;
    border: none;
    border-radius: 0 !important;
    background: #f3f4f6;
    overflow: auto;
}

#card-editor-root.is-fullscreen #editor-layout {
    flex: 1 1 0%;
    min-height: 0;
}

#card-editor-root.is-fullscreen #layers-panel,
#card-editor-root.is-fullscreen #props-panel {
    height: auto;
}

#card-editor-root.is-fullscreen #editor-card-template {
    max-height: none;
    min-height: 0;
}

/* ========== PANEL PROPERTI (KANAN) ========== */
#props-panel {
    flex: 0 0 260px;
    width: 260px;
    height: calc(100vh - 15rem);
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-left: none;
}

.props-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 12px;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.props-target {
    max-width: 130px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 12px;
    font-weight: 400;
    color: #6b7280;
}

.props-body {
    flex: 1;
    overflow-y: auto;
}

.props-section {
    padding: 10px 12px;
    border-bottom: 1px solid #e5e7eb;
}

.props-section h4 {
    margin: 0 0 8px;
    font-size: 12px;
    font-weight: 600;
    color: #374151;
}

.props-hint {
    padding: 10px 12px;
    font-size: 12px;
    line-height: 1.5;
    color: #9ca3af;
}

#props-panel.has-selection .props-hint {
    display: none;
}

#props-panel:not(.has-selection) #props-element {
    opacity: .4;
    pointer-events: none;
}

#props-text.is-disabled {
    opacity: .4;
    pointer-events: none;
}

.props-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    align-items: center;
}

.props-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 6px;
}

.props-row:first-child {
    margin-top: 0;
}

.props-label {
    font-size: 12px;
    color: #6b7280;
    white-space: nowrap;
}

.props-value {
    min-width: 34px;
    font-size: 12px;
    color: #6b7280;
    text-align: right;
}

.props-field {
    display: flex;
    align-items: center;
    gap: 6px;
    height: 28px;
    padding: 0 6px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    background: #ffffff;
}

.props-field:focus-within {
    border-color: #3b82f6;
}

.props-field span {
    font-size: 11px;
    color: #9ca3af;
    white-space: nowrap;
}

.props-field input {
    width: 100%;
    min-width: 0;
    border: none;
    outline: none;
    background: transparent;
    font-size: 12px;
}

.props-select {
    flex: 1;
    min-width: 0;
    height: 28px;
    padding: 0 4px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    background: #ffffff;
    font-size: 12px;
}

.props-color {
    width: 36px;
    height: 28px;
    padding: 2px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    background: #ffffff;
    cursor: pointer;
}

.props-range {
    flex: 1;
    min-width: 0;
}

.props-btn-group {
    display: flex;
    gap: 4px;
}

.props-btn {
    height: 28px;
    min-width: 28px;
    padding: 0 8px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    background: #ffffff;
    font-size: 12px;
    color: #374151;
    cursor: pointer;
}

.props-btn:hover {
    background: #f3f4f6;
}

.props-btn.is-on {
    background: #dbeafe;
    border-color: #93c5fd;
    color: #1e3a8a;
}

.props-btn-danger {
    color: #dc2626;
}

.props-btn-danger:hover {
    background: #fef2f2;
    border-color: #fca5a5;
}

@media (max-width: 1023px) {
    #props-panel {
        flex: none;
        width: 100%;
        height: 14rem;
        border-left: 1px solid #e5e7eb;
        border-top: none;
    }

    #card-editor-root.is-fullscreen #layers-panel {
        height: 9rem;
    }

    #card-editor-root.is-fullscreen #props-panel {
        height: 14rem;
    }
}
/* ========== DRAG & GARIS BANTU ========== */
.draggable,
.draggable .resize-handle {
    touch-action: none;
}

.draggable img {
    -webkit-user-drag: none;
    user-select: none;
}

/* matikan transition saat drag supaya elemen mengikuti kursor tanpa jeda */
.draggable.is-dragging {
    transition: none !important;
    cursor: grabbing;
}

#snap-guides {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 50;
}

.snap-guide {
    position: absolute;
    pointer-events: none;
}

.snap-edge,
.snap-center {
    background: #ef4444;
}

.snap-object {
    background: #d946ef;
}

.snap-margin {
    background: #06b6d4;
}

.snap-hint {
    background: #06b6d4;
    opacity: .35;
}

.snap-badge {
    position: absolute;
    transform: translateX(-50%);
    background: #111827;
    color: #ffffff;
    white-space: nowrap;
    pointer-events: none;
}

.menu-editor-click:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.tool-toggle.is-on {
    background: #dbeafe;
    border-color: #93c5fd;
    color: #1e3a8a;
}
</style>