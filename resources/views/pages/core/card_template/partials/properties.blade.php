<aside id="props-panel">
    <div class="props-header">
        <span>Properti</span>
        <span id="props-target" class="props-target">Kartu</span>
    </div>

    <div class="props-body">
        <section class="props-section">
            <h4>Kartu</h4>
            <div class="props-row">
                <span class="props-label">Warna latar</span>
                <input type="color" id="prop-card-bg" class="props-color menu-editor-live" data-action="change-card-bg" value="#ffffff">
            </div>
        </section>

        <p class="props-hint">Pilih komponen di kartu atau di daftar untuk mengubah propertinya.</p>

        <div id="props-element">
            <section class="props-section">
                <h4>Posisi dan ukuran</h4>
                <div class="props-grid">
                    <label class="props-field"><span>X</span><input type="number" id="prop-x" class="menu-editor-input" data-action="change-x"></label>
                    <label class="props-field"><span>Y</span><input type="number" id="prop-y" class="menu-editor-input" data-action="change-y"></label>
                    <label class="props-field"><span>W</span><input type="number" id="prop-w" min="0" class="menu-editor-input" data-action="change-width"></label>
                    <label class="props-field"><span>H</span><input type="number" id="prop-h" min="0" class="menu-editor-input" data-action="change-height"></label>
                </div>
            </section>

            <section class="props-section" id="props-text">
                <h4>Teks</h4>
                <div class="props-row">
                    <select id="prop-font" class="props-select menu-editor-change" data-action="change-font">
                        <option value="Arial">Arial</option>
                        <option value="Poppins">Poppins</option>
                        <option value="Times New Roman">Times New Roman</option>
                        @foreach ($fonts as $font)
                            <option value="{{$font->font_family}}"> {{$font->name}} </option>
                        @endforeach
                    </select>
                    <button type="button" class="props-btn menu-editor-click" data-action="upload-font" title="Upload font (woff, ttf, otf)"><i class="fa fa-upload"></i></button>
                </div>
                <div class="props-grid" style="margin-top: 6px;">
                    <label class="props-field" title="Ukuran font"><span>Ukuran</span><input type="number" id="prop-size" min="1" class="menu-editor-input" data-action="change-size"></label>
                    <label class="props-field" title="Jarak antar baris"><span>Baris</span><input type="number" id="prop-line-height" min="0" step="0.1" class="menu-editor-input" data-action="change-line-height"></label>
                    <label class="props-field" title="Jarak antar huruf (px)"><span>Huruf</span><input type="number" id="prop-letter" step="0.1" class="menu-editor-input" data-action="change-letter-spacing"></label>
                    <div class="props-row" style="margin-top: 0;">
                        <span class="props-label">Warna</span>
                        <input type="color" id="prop-color" class="props-color menu-editor-live" data-action="change-color" value="#000000">
                    </div>
                </div>
                <div class="props-row">
                    <div class="props-btn-group">
                        <button type="button" class="props-btn menu-editor-click" data-action="text-bold" title="Bold"><i class="fa fa-bold"></i></button>
                        <button type="button" class="props-btn menu-editor-click" data-action="text-italic" title="Italic"><i class="fa fa-italic"></i></button>
                        <button type="button" class="props-btn menu-editor-click" data-action="text-underline" title="Underline"><i class="fa fa-underline"></i></button>
                    </div>
                    <div class="props-btn-group" style="margin-left: auto;">
                        <button type="button" class="props-btn menu-editor-click" data-action="align-left" title="Rata kiri"><i class="fa fa-align-left"></i></button>
                        <button type="button" class="props-btn menu-editor-click" data-action="align-center" title="Rata tengah"><i class="fa fa-align-center"></i></button>
                        <button type="button" class="props-btn menu-editor-click" data-action="align-right" title="Rata kanan"><i class="fa fa-align-right"></i></button>
                    </div>
                </div>
            </section>

            <section class="props-section">
                <h4>Tampilan</h4>
                <div class="props-row">
                    <span class="props-label">Warna isi</span>
                    <input type="color" id="prop-fill" class="props-color menu-editor-live" data-action="change-bg-color" value="#ffffff">
                    <button type="button" class="props-btn menu-editor-click" data-action="clear-bg" title="Hapus warna isi">Transparan</button>
                </div>
                <div class="props-row">
                    <span class="props-label">Opasitas</span>
                    <input type="range" id="prop-opacity" min="0" max="100" class="props-range menu-editor-live" data-action="change-opacity" value="100">
                    <span id="prop-opacity-label" class="props-value">100%</span>
                </div>
                <div class="props-grid" style="margin-top: 6px;">
                    <label class="props-field" title="Sudut membulat (px)"><span>Radius</span><input type="number" id="prop-radius" min="0" class="menu-editor-input" data-action="change-radius"></label>
                </div>
            </section>

            <section class="props-section">
                <h4>Susunan</h4>
                <div class="props-grid">
                    <button type="button" class="props-btn menu-editor-click" data-action="bring-front">Ke depan</button>
                    <button type="button" class="props-btn menu-editor-click" data-action="send-back">Ke belakang</button>
                    <button type="button" class="props-btn menu-editor-click" data-action="duplicate">Duplikat</button>
                    <button type="button" class="props-btn menu-editor-click" data-action="change-pointer">Lepas pilihan</button>
                </div>
                <button type="button" class="props-btn props-btn-danger menu-editor-click" data-action="change-remove" style="width: 100%; margin-top: 6px;"><i class="fa fa-trash"></i> Hapus komponen</button>
            </section>
        </div>
    </div>
</aside>