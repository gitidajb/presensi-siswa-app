{{-- Pemilih siswa: tabel checklist + pilih semua. Parameter: $prefix ('add' | 'edit'). Logika di _aaf-picker-js. --}}
<div class="aaf-sec" id="{{ $prefix }}-sp">
    <div class="aaf-sec-title"><i class="fa fa-users"></i> Peserta Presensi Otomatis</div>

    <div class="aaf-sp-bar">
        <div>
            <label for="{{ $prefix }}-sp-class" class="form-label">Kelas</label>
            <select id="{{ $prefix }}-sp-class" class="form-select">
                <option value="">Pilih kelas...</option>
                @foreach ($classes ?? [] as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="{{ $prefix }}-sp-search" class="form-label">Cari siswa</label>
            <input type="search" id="{{ $prefix }}-sp-search" class="form-control" placeholder="Nama / NISN / NIPD" autocomplete="off">
        </div>
    </div>

    <div class="aaf-sp-tabs" role="tablist">
        <button type="button" class="aaf-sp-tab active" data-view="filter" id="{{ $prefix }}-sp-tab-filter">Hasil Filter</button>
        <button type="button" class="aaf-sp-tab" data-view="selected" id="{{ $prefix }}-sp-tab-selected">Terpilih <span class="aaf-sp-count" id="{{ $prefix }}-sp-count">0</span></button>
    </div>

    <div class="aaf-sp-wrap">
        <table class="aaf-sp-table">
            <thead>
                <tr>
                    <th style="width:44px"><input type="checkbox" class="aaf-check" id="{{ $prefix }}-sp-all" title="Pilih semua siswa pada daftar"></th>
                    <th>Siswa</th>
                    <th>Kelas</th>
                </tr>
            </thead>
            <tbody id="{{ $prefix }}-sp-body"></tbody>
        </table>
    </div>

    <div class="aaf-sp-foot">
        <span id="{{ $prefix }}-sp-info"></span>
        <button type="button" class="aaf-link" id="{{ $prefix }}-sp-clear"><i class="fa fa-times mr-1"></i> Kosongkan pilihan</button>
    </div>
    <div class="form-help text-danger err err-student_ids"></div>

    {{-- diisi saat submit: student_ids[] dari semua siswa terpilih (lintas kelas) --}}
    <div id="{{ $prefix }}-sp-hidden"></div>
</div>
