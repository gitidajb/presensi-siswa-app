{{--
    Partial form siswa (dipakai oleh add.blade.php & edit.blade.php)
    Pemakaian : @include($viewDir.'_form', ['prefix' => 'add'])   // atau 'edit'
    Opsional  : $academicYears (collection std_academic_years) dikirim dari controller
--}}
@php
    // class literal supaya tidak ter-purge oleh Tailwind
    $colMap = [3 => 'lg:col-span-3', 4 => 'lg:col-span-4', 6 => 'lg:col-span-6', 8 => 'lg:col-span-8', 12 => 'lg:col-span-12'];

    $field = function (string $label, string $name, array $o = []) use ($prefix, $colMap) {
        $type  = $o['type'] ?? 'text';
        $col   = $colMap[$o['col'] ?? 4];
        $id    = $prefix . '-' . trim(preg_replace('/[^A-Za-z0-9]+/', '_', $name), '_');
        $ph    = e($o['placeholder'] ?? $label);
        $attr  = $o['attr'] ?? '';
        $base  = 'id="' . $id . '" name="' . $name . '" class="form-control"';

        if ($type === 'textarea') {
            $input = "<textarea $base rows=\"2\" placeholder=\"$ph\" $attr></textarea>";
        } elseif ($type === 'select' || $type === 'bool') {
            $opts  = $type === 'bool' ? ['' => '-- Pilih --', '1' => 'Ya', '0' => 'Tidak'] : ($o['options'] ?? []);
            $input = "<select $base $attr>";
            foreach ($opts as $v => $t) {
                $input .= '<option value="' . e($v) . '">' . e($t) . '</option>';
            }
            $input .= '</select>';
        } else {
            $input = "<input type=\"$type\" $base placeholder=\"$ph\" $attr>";
        }

        return new \Illuminate\Support\HtmlString(
            '<div class="intro-y col-span-12 ' . $col . ' mb-4"><label for="' . $id . '" class="form-label">' . e($label) . '</label>' . $input . '</div>'
        );
    };

    $section = fn ($t) => new \Illuminate\Support\HtmlString('<div class="col-span-12 mb-3 mt-2"><h3 class="font-medium text-base border-b border-slate-200/60 dark:border-darkmode-400 pb-2">' . e($t) . '</h3></div>');

    $tabs = [
        ['biodata',    'fa-user',               'Biodata'],
        ['address',    'fa-map-marker-alt',     'Alamat'],
        ['parent',     'fa-users',              'Orang Tua / Wali'],
        ['education',  'fa-school',             'Pendidikan'],
        ['enrollment', 'fa-clipboard-list',     'Rombel & Pendaftaran'],
        ['physical',   'fa-ruler',              'Fisik & Transportasi'],
        ['assistance', 'fa-hand-holding-heart', 'Bantuan & Bank'],
        ['boarding',   'fa-home',               'Asrama'],
        ['document',   'fa-file-alt',           'Dokumen'],
    ];

    $academicYearOptions = ['' => '-- Pilih Tahun Ajaran --'];
    foreach (($academicYears ?? []) as $ay) {
        $academicYearOptions[data_get($ay, 'id')] = data_get($ay, 'name', data_get($ay, 'id'));
    }

    // jurusan (ppdb_jurusans) dikirim dari controller sebagai $jurusans
    $jurusanOptions = ['' => '-- Pilih Jurusan --'];
    foreach (($jurusans ?? []) as $j) {
        $label = data_get($j, 'nama_jurusan') . ' (' . data_get($j, 'kode_jurusan') . ')';
        if (!data_get($j, 'is_active', true)) {
            $label .= ' - nonaktif';
        }
        $jurusanOptions[data_get($j, 'id')] = $label;
    }

    // asrama (sys_boardings) dikirim dari controller sebagai $boardings
    $boardingOptions = ['' => '-- Tidak tinggal di asrama --'];
    foreach (($boardings ?? []) as $b) {
        $label = data_get($b, 'name') . ' (' . data_get($b, 'type', 'Campur') . ')';
        if (!data_get($b, 'is_active', true)) {
            $label .= ' - nonaktif';
        }
        $boardingOptions[data_get($b, 'id')] = $label;
    }
@endphp

<div class="err err-general text-danger mb-3"></div>

<!-- BEGIN: Nav Tabs -->
<ul class="nav nav-link-tabs flex-col sm:flex-row flex-wrap border-b border-slate-200/60 dark:border-darkmode-400" role="tablist">
    @foreach ($tabs as [$key, $icon, $label])
        <li class="nav-item flex-initial" role="presentation">
            <button class="nav-link w-full py-2 px-4 font-medium flex items-center justify-center {{ $loop->first ? 'active' : '' }}"
                    data-tw-toggle="pill" data-tw-target="#{{ $prefix }}-tab-{{ $key }}" type="button" role="tab"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                <i class="fa {{ $icon }} mr-2"></i> {{ $label }}
                @if ($key === 'document')<span id="{{ $prefix }}-doc-count" class="sdoc-tabcount">0</span>@endif
            </button>
        </li>
    @endforeach
</ul>
<!-- END: Nav Tabs -->

<div class="tab-content mt-5">

    <!-- TAB 1: Biodata (std_students) -->
    <div id="{{ $prefix }}-tab-biodata" class="tab-pane active" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            <div class="intro-y col-span-12 lg:col-span-4">
                <div class="p-5">
                    <div class="w-100 h-[290px] flex-none image-fit rounded-md overflow-hidden">
                        <img src="{{ asset('storage/avatar/user.png') }}" id="{{ $prefix }}-avatar-preview" class="w-100" alt="Avatar">
                    </div>

                    {{-- area crop: tampil menggantikan preview selama foto dipotong --}}
                    <div id="{{ $prefix }}-crop-wrap" style="display:none">
                        <div style="height:290px;overflow:hidden;background:#f1f5f9;border-radius:6px">
                            <img id="{{ $prefix }}-crop-img" alt="Crop" style="display:block;max-width:100%">
                        </div>
                        <div class="text-slate-500 text-xs mt-2">Geser foto dan atur kotak untuk memilih bagian yang dipakai.</div>
                        <div class="flex gap-2 mt-3">
                            <button type="button" class="btn btn-primary btn-sm student-crop-apply" data-prefix="{{ $prefix }}">Potong &amp; Pakai</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm student-crop-cancel" data-prefix="{{ $prefix }}">Batal</button>
                        </div>
                    </div>
                    <div id="{{ $prefix }}-avatar-info" class="form-help mt-2"></div>
                </div>
                <div>
                    <label for="{{ $prefix }}-avatar" class="form-label">Avatar</label>
                    <input id="{{ $prefix }}-avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="form-control student-avatar-input" data-prefix="{{ $prefix }}">
                    <div class="form-help">JPG, PNG, atau WEBP. Foto dipotong persegi di preview, lalu diperkecil otomatis di browser (maks. 1 MB) sebelum diunggah.</div>
                </div>
            </div>

            <div class="intro-y col-span-12 lg:col-span-8">
                <div class="grid grid-cols-12 gap-x-6">
                    {!! $field('Nama Lengkap', 'name') !!}
                    {{-- {!! $field('Kelas', 'class_id', ['type' => 'select', 'options' => ['' => '-- Pilih Kelas --']]) !!} --}}
                    {!! $field('Jenis Kelamin', 'gender', ['type' => 'select', 'options' => ['' => '-- Pilih --', 'L' => 'Laki-laki', 'P' => 'Perempuan']]) !!}

                    {!! $field('NISN', 'nisn', ['attr' => 'maxlength="20"']) !!}
                    {!! $field('NIK', 'nik', ['attr' => 'maxlength="25"']) !!}
                    {!! $field('NIPD / NIS', 'nipd', ['attr' => 'maxlength="30"']) !!}

                    {!! $field('No. Pendaftaran', 'registration_number', ['attr' => 'maxlength="50"']) !!}
                    {!! $field('No. Kartu Keluarga', 'family_card_number', ['attr' => 'maxlength="25"']) !!}
                    {!! $field('No. Akta Kelahiran', 'birth_certificate_number', ['attr' => 'maxlength="50"']) !!}

                    {!! $field('Tempat Lahir', 'birth_place', ['col' => 6]) !!}
                    {!! $field('Tanggal Lahir', 'birth_date', ['col' => 6, 'type' => 'date']) !!}

                    {!! $field('Agama', 'religion') !!}
                    {!! $field('Kebutuhan Khusus', 'special_needs') !!}
                    {!! $field('Email', 'email', ['type' => 'email']) !!}

                    {!! $field('No. Telepon', 'phone', ['col' => 6, 'attr' => 'maxlength="30"']) !!}
                    {!! $field('No. HP / WA', 'mobile', ['col' => 6, 'attr' => 'maxlength="30"']) !!}

                    {!! $field('Anak ke-', 'birth_order', ['type' => 'number', 'attr' => 'min="0"']) !!}
                    {!! $field('Jumlah Saudara', 'siblings_count', ['type' => 'number', 'attr' => 'min="0"']) !!}
                    {!! $field('Keterangan Saudara', 'siblings_description') !!}

                    {!! $field('Status Siswa', 'status', ['col' => 6, 'type' => 'select', 'options' => ['Aktif' => 'Aktif', 'Non Aktif' => 'Non Aktif', 'Mutasi' => 'Mutasi', 'Lulus' => 'Lulus']]) !!}
                    {!! $field('Tanggal Status', 'status_date', ['col' => 6, 'type' => 'date', 'placeholder' => '']) !!}

                    {!! $field('Catatan', 'notes', ['col' => 12, 'type' => 'textarea']) !!}
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: Alamat (std_student_addresses) -->
    <div id="{{ $prefix }}-tab-address" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            @foreach (['domicile' => 'Alamat Tempat Tinggal (Domisili)', 'registration' => 'Alamat Sesuai Pendaftaran / KK'] as $type => $heading)
                {!! $section($heading) !!}
                {!! $field('Alamat Jalan', "addresses[$type][address]", ['col' => 12, 'type' => 'textarea', 'placeholder' => 'Nama jalan, nomor rumah, dll']) !!}
                {!! $field('RT', "addresses[$type][rt]", ['col' => 3, 'attr' => 'maxlength="10"']) !!}
                {!! $field('RW', "addresses[$type][rw]", ['col' => 3, 'attr' => 'maxlength="10"']) !!}
                {!! $field('Dusun / Kampung', "addresses[$type][dusun]", ['col' => 6]) !!}
                {!! $field('Desa / Kelurahan', "addresses[$type][village]", ['col' => 3]) !!}
                {!! $field('Kecamatan', "addresses[$type][district]", ['col' => 3]) !!}
                {!! $field('Kabupaten / Kota', "addresses[$type][regency]", ['col' => 3]) !!}
                {!! $field('Provinsi', "addresses[$type][province]", ['col' => 3]) !!}
                {!! $field('Kode Pos', "addresses[$type][postal_code]", ['col' => 3, 'attr' => 'maxlength="10"']) !!}
                {!! $field('Latitude', "addresses[$type][latitude]", ['col' => 3, 'type' => 'number', 'attr' => 'step="any"']) !!}
                {!! $field('Longitude', "addresses[$type][longitude]", ['col' => 3, 'type' => 'number', 'attr' => 'step="any"']) !!}
                {!! $field('Catatan', "addresses[$type][notes]", ['col' => 3]) !!}
            @endforeach
        </div>
    </div>

    <!-- TAB 3: Orang Tua / Wali (std_student_parents) -->
    <div id="{{ $prefix }}-tab-parent" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            @foreach (['father' => 'Ayah Kandung', 'mother' => 'Ibu Kandung', 'guardian' => 'Wali'] as $rel => $heading)
                <div class="intro-y col-span-12 lg:col-span-4">
                    <h3 class="font-medium text-base mb-3 border-b border-slate-200/60 dark:border-darkmode-400 pb-2">{{ $heading }}</h3>
                    <div class="grid grid-cols-12 gap-x-6">
                        {!! $field('Nama', "parents[$rel][name]", ['col' => 12]) !!}
                        {!! $field('NIK', "parents[$rel][nik]", ['col' => 12, 'attr' => 'maxlength="25"']) !!}
                        {!! $field('Tanggal Lahir', "parents[$rel][birth_date]", ['col' => 6, 'type' => 'date']) !!}
                        {!! $field('Tahun Lahir', "parents[$rel][birth_year]", ['col' => 6, 'type' => 'number', 'placeholder' => 'Contoh: 1980']) !!}
                        {!! $field('Pendidikan', "parents[$rel][education]", ['col' => 12]) !!}
                        {!! $field('Pekerjaan', "parents[$rel][occupation]", ['col' => 12]) !!}
                        {!! $field('Penghasilan', "parents[$rel][income]", ['col' => 12]) !!}
                        {!! $field('Status', "parents[$rel][status]", ['col' => 12, 'placeholder' => 'Masih hidup / Meninggal']) !!}
                        {!! $field('Alamat', "parents[$rel][address]", ['col' => 12, 'type' => 'textarea']) !!}
                        {!! $field('Catatan', "parents[$rel][notes]", ['col' => 12, 'type' => 'textarea']) !!}
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- TAB 4: Pendidikan (std_student_educations + kolom akademik std_students) -->
    <div id="{{ $prefix }}-tab-education" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            {!! $section('Sekolah Asal') !!}
            {!! $field('Nama Sekolah Asal', 'education[school_name]', ['col' => 6]) !!}
            {!! $field('Jenjang', 'education[education_level]', ['col' => 3, 'placeholder' => 'SD / SMP / MTs']) !!}
            {!! $field('Tahun Lulus', 'education[graduation_year]', ['col' => 3, 'type' => 'number', 'attr' => 'min="1900" max="2100"']) !!}
            {!! $field('Alamat Sekolah Asal', 'education[school_address]', ['col' => 12, 'type' => 'textarea']) !!}
            {!! $field('Catatan', 'education[notes]', ['col' => 12, 'type' => 'textarea']) !!}

            {!! $section('Data Akademik') !!}
            {!! $field('No. SKHUN', 'skhun_number') !!}
            {!! $field('No. Peserta Ujian', 'exam_participant_number') !!}
            {!! $field('No. Ijazah', 'diploma_number') !!}
        </div>
    </div>

    <!-- TAB 5: Rombel (std_student_enrollments) & Pendaftaran (std_student_registrations) -->
    <div id="{{ $prefix }}-tab-enrollment" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            {!! $section('Rombel Saat Ini') !!}
            {!! $field('Tahun Ajaran', 'enrollment[academic_year_id]', ['col' => 6, 'type' => 'select', 'options' => $academicYearOptions]) !!}
            {{-- {!! $field('Rombel', 'enrollment[rombel]', ['col' => 6]) !!} --}}
            {!! $field('Kelas', 'class_id', ['col' => 6, 'type' => 'select', 'options' => ['' => '-- Pilih Kelas --']]) !!}
            {!! $field('Jurusan', 'jurusan_id', ['col' => 6, 'type' => 'select', 'options' => $jurusanOptions]) !!}

            {{-- {!! $field('Status Rombel', 'enrollment[status]', ['col' => 4]) !!} --}}
            {!! $field('Tanggal Masuk', 'enrollment[enrolled_at]', ['col' => 6, 'type' => 'date']) !!}
            {!! $field('Tanggal Selesai', 'enrollment[ended_at]', ['col' => 6, 'type' => 'date']) !!}
            {!! $field('Catatan', 'enrollment[notes]', ['col' => 12, 'type' => 'textarea']) !!}

            {!! $section('Pendaftaran') !!}
            {!! $field('Tanggal Pendaftaran', 'registration[registration_date]', ['col' => 6, 'type' => 'date']) !!}
            {!! $field('Panitia', 'registration[committee]', ['col' => 6]) !!}
            {!! $field('Pilihan Jurusan 1', 'registration[major_choice_1]', ['col' => 6]) !!}
            {!! $field('Pilihan Jurusan 2', 'registration[major_choice_2]', ['col' => 6]) !!}
            {!! $field('Catatan', 'registration[notes]', ['col' => 12, 'type' => 'textarea']) !!}
        </div>
    </div>

    <!-- TAB 6: Pengukuran (std_student_measurements) & Transportasi (std_student_transportations) -->
    <div id="{{ $prefix }}-tab-physical" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            {!! $section('Pengukuran') !!}
            {!! $field('Tinggi Badan (cm)', 'measurement[height_cm]', ['type' => 'number', 'attr' => 'step="0.01" min="0"']) !!}
            {!! $field('Berat Badan (kg)', 'measurement[weight_kg]', ['type' => 'number', 'attr' => 'step="0.01" min="0"']) !!}
            {!! $field('Lingkar Kepala (cm)', 'measurement[head_circumference_cm]', ['type' => 'number', 'attr' => 'step="0.01" min="0"']) !!}
            {!! $field('Tanggal Pengukuran', 'measurement[measurement_date]', ['col' => 6, 'type' => 'date']) !!}
            {!! $field('Catatan', 'measurement[notes]', ['col' => 6]) !!}

            {!! $section('Tempat Tinggal & Transportasi') !!}
            {!! $field('Tinggal Bersama', 'transportation[living_arrangement]', ['col' => 6, 'placeholder' => 'Orang tua / Wali / Asrama / Kos']) !!}
            {!! $field('Alat Transportasi', 'transportation[transportation]', ['col' => 6, 'placeholder' => 'Jalan kaki / Motor / Angkutan umum']) !!}
            {!! $field('Jarak ke Sekolah (km)', 'transportation[distance_to_school_km]', ['col' => 6, 'type' => 'number', 'attr' => 'step="0.01" min="0"']) !!}
            {!! $field('Waktu Tempuh', 'transportation[travel_time]', ['col' => 6, 'placeholder' => 'Contoh: 15 menit']) !!}
            {!! $field('Catatan', 'transportation[notes]', ['col' => 12]) !!}

            {!! $section('Koordinat Lokasi Siswa') !!}
            {!! $field('Latitude', 'latitude', ['col' => 6, 'type' => 'number', 'attr' => 'step="any"']) !!}
            {!! $field('Longitude', 'longitude', ['col' => 6, 'type' => 'number', 'attr' => 'step="any"']) !!}
        </div>
    </div>

    <!-- TAB 7: Bantuan (std_student_assistances) & Bank (std_student_bank_accounts) -->
    <div id="{{ $prefix }}-tab-assistance" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            {!! $section('Bantuan') !!}
            {!! $field('Penerima KPS', 'assistance[is_kps_recipient]', ['type' => 'bool']) !!}
            {!! $field('No. KPS', 'assistance[kps_number]', ['attr' => 'maxlength="50"']) !!}
            {!! $field('No. KKS', 'assistance[kks_number]', ['attr' => 'maxlength="50"']) !!}
            {!! $field('Penerima KIP', 'assistance[is_kip_recipient]', ['type' => 'bool']) !!}
            {!! $field('No. KIP', 'assistance[kip_number]', ['attr' => 'maxlength="50"']) !!}
            {!! $field('Nama di KIP', 'assistance[kip_name]') !!}
            {!! $field('Layak PIP', 'assistance[is_pip_eligible]', ['col' => 4, 'type' => 'bool']) !!}
            {!! $field('Alasan Layak PIP', 'assistance[pip_eligibility_reason]', ['col' => 8, 'type' => 'textarea']) !!}
            {!! $field('Catatan', 'assistance[notes]', ['col' => 12, 'type' => 'textarea']) !!}

            {!! $section('Rekening Bank') !!}
            {!! $field('Nama Bank', 'bank[bank_name]') !!}
            {!! $field('No. Rekening', 'bank[account_number]', ['attr' => 'maxlength="50"']) !!}
            {!! $field('Atas Nama', 'bank[account_holder]') !!}
            {!! $field('Catatan', 'bank[notes]', ['col' => 12]) !!}
        </div>
    </div>

    <!-- TAB 8: Asrama (std_student_boardings) -->
    <div id="{{ $prefix }}-tab-boarding" class="tab-pane" role="tabpanel">
        <div class="grid grid-cols-12 gap-x-6 mt-5">
            {!! $section('Asrama Saat Ini') !!}
            {!! $field('Asrama', 'boarding[boarding_id]', ['col' => 6, 'type' => 'select', 'options' => $boardingOptions]) !!}
            {!! $field('Kamar', 'boarding[room]', ['col' => 6, 'placeholder' => 'Nama / nomor kamar', 'attr' => 'maxlength="50"']) !!}
            {!! $field('Tanggal Masuk', 'boarding[entered_at]', ['col' => 6, 'type' => 'date']) !!}
            {!! $field('Tanggal Keluar', 'boarding[exited_at]', ['col' => 6, 'type' => 'date']) !!}
            {!! $field('Catatan', 'boarding[notes]', ['col' => 12, 'type' => 'textarea']) !!}
            <div class="col-span-12 text-slate-500 text-xs -mt-2">
                Pilih asrama lain untuk memindahkan siswa (riwayat tetap tersimpan). Kosongkan asrama atau isi tanggal keluar bila siswa keluar dari asrama.
            </div>
        </div>
    </div>

    <!-- TAB 9: Dokumen (std_student_documents) — bisa lebih dari satu -->
    <div id="{{ $prefix }}-tab-document" class="tab-pane" role="tabpanel">
        <div class="sdoc">

            <div class="sdoc-hero">
                <div class="sdoc-hero-icon"><i class="fa fa-folder-open"></i></div>
                <div class="sdoc-hero-body">
                    <div class="sdoc-hero-title">Berkas &amp; Dokumen Siswa</div>
                    <div class="sdoc-hero-sub">Lampirkan dokumen pendukung seperti akta, KK, ijazah, atau kartu bantuan. Format JPG, PNG, WEBP, PDF, DOC, DOCX &middot; maksimal 5 MB per file.</div>
                </div>
                <div class="sdoc-stats">
                    <div><b id="{{ $prefix }}-doc-stat-total">0</b><span>Dokumen</span></div>
                    <div><b id="{{ $prefix }}-doc-stat-file">0</b><span>Berkas terlampir</span></div>
                </div>
            </div>

            <div class="sdoc-quick">
                <div class="sdoc-quick-label"><i class="fa fa-bolt"></i> Tambah cepat</div>
                <div id="{{ $prefix }}-doc-chips" class="sdoc-chips"></div>
            </div>

            <div id="{{ $prefix }}-documents" class="sdoc-list" data-prefix="{{ $prefix }}"></div>

            <div id="{{ $prefix }}-documents-empty" class="sdoc-empty">
                <div class="sdoc-empty-icon"><i class="fa fa-file-upload"></i></div>
                <div class="sdoc-empty-title">Belum ada dokumen</div>
                <div class="sdoc-empty-sub">Pilih jenis dokumen di atas atau tambahkan dokumen baru. Dokumen bisa disimpan tanpa file dan dilengkapi nanti.</div>
            </div>

            <button type="button" class="sdoc-add" onclick="StudentForm.addDocRow('{{ $prefix }}', {_focus: true})">
                <i class="fa fa-plus"></i> Tambah Dokumen Lain
            </button>
        </div>
    </div>
</div>

@once
<datalist id="student-doc-types">
    <option value="Akta Kelahiran"><option value="Kartu Keluarga"><option value="Ijazah"><option value="SKHUN">
    <option value="KIP"><option value="KKS"><option value="KPS"><option value="Pas Foto"><option value="Rapor">
</datalist>

<style>
.sdoc{--sd-accent:#2563eb;--sd-accent-soft:#eff6ff;--sd-border:#e2e8f0;--sd-bg:#fff;--sd-muted:#64748b;--sd-text:#0f172a;--sd-soft:#f8fafc}
.dark .sdoc,html.dark .sdoc{--sd-accent:#60a5fa;--sd-accent-soft:rgba(96,165,250,.12);--sd-border:rgba(148,163,184,.2);--sd-bg:rgba(255,255,255,.03);--sd-muted:#94a3b8;--sd-text:#e2e8f0;--sd-soft:rgba(255,255,255,.04)}
.sdoc-tabcount{display:none;margin-left:.5rem;min-width:1.25rem;padding:0 .4rem;height:1.25rem;line-height:1.25rem;border-radius:999px;background:#2563eb;color:#fff;font-size:.7rem;font-weight:600;text-align:center}
.sdoc-hero{display:flex;align-items:center;gap:1rem;padding:1.1rem 1.25rem;border-radius:.9rem;border:1px solid var(--sd-border);background:linear-gradient(135deg,var(--sd-accent-soft),transparent 70%)}
.sdoc-hero-icon{flex:none;width:3rem;height:3rem;border-radius:.8rem;display:flex;align-items:center;justify-content:center;font-size:1.25rem;color:#fff;background:linear-gradient(135deg,#3b82f6,#6366f1);box-shadow:0 6px 16px -6px rgba(79,70,229,.6)}
.sdoc-hero-body{flex:1;min-width:0}
.sdoc-hero-title{font-weight:600;font-size:1rem;color:var(--sd-text)}
.sdoc-hero-sub{margin-top:.15rem;font-size:.8rem;line-height:1.35;color:var(--sd-muted)}
.sdoc-stats{display:flex;gap:.6rem;flex:none}
.sdoc-stats>div{min-width:5.2rem;padding:.45rem .7rem;border-radius:.7rem;background:var(--sd-bg);border:1px solid var(--sd-border);text-align:center}
.sdoc-stats b{display:block;font-size:1.15rem;line-height:1.2;color:var(--sd-text)}
.sdoc-stats span{font-size:.68rem;color:var(--sd-muted)}
.sdoc-quick{margin-top:1rem;display:flex;align-items:flex-start;gap:.75rem;flex-wrap:wrap}
.sdoc-quick-label{flex:none;padding-top:.4rem;font-size:.78rem;font-weight:600;color:var(--sd-muted);text-transform:uppercase;letter-spacing:.04em}
.sdoc-quick-label i{color:#f59e0b;margin-right:.25rem}
.sdoc-chips{display:flex;flex-wrap:wrap;gap:.45rem;flex:1;min-width:0}
.sdoc-chip{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .75rem;border-radius:999px;border:1px dashed var(--sd-border);background:var(--sd-bg);color:var(--sd-text);font-size:.8rem;cursor:pointer;transition:all .15s}
.sdoc-chip i{color:var(--sd-muted);font-size:.75rem}
.sdoc-chip:hover{border-color:var(--sd-accent);color:var(--sd-accent);transform:translateY(-1px)}
.sdoc-chip:hover i{color:var(--sd-accent)}
.sdoc-chip.done{border-style:solid;border-color:rgba(16,185,129,.45);background:rgba(16,185,129,.1);color:#059669}
.sdoc-chip.done i{color:#10b981}
.sdoc-list{margin-top:1.1rem;display:flex;flex-direction:column;gap:.9rem}
.sdoc-card{position:relative;padding:1rem 1.15rem 0.35rem;border-radius:.9rem;border:1px solid var(--sd-border);background:var(--sd-bg);box-shadow:0 1px 2px rgba(15,23,42,.04);transition:box-shadow .2s,border-color .2s,opacity .18s,transform .18s;animation:sdoc-in .22s ease}
.sdoc-card:hover,.sdoc-card:focus-within{border-color:var(--sd-accent);box-shadow:0 8px 24px -14px rgba(37,99,235,.45)}
.sdoc-card.is-deleted{opacity:0;transform:scale(.98);pointer-events:none}
@keyframes sdoc-in{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.sdoc-card-head{display:flex;align-items:center;gap:.8rem;padding-bottom:.85rem;margin-bottom:.9rem;border-bottom:1px solid var(--sd-border)}
.sdoc-ico{flex:none;width:2.6rem;height:2.6rem;border-radius:.7rem;display:flex;align-items:center;justify-content:center;font-size:1.05rem;color:var(--sd-accent);background:var(--sd-accent-soft)}
.sdoc-head-text{flex:1;min-width:0}
.sdoc-title{font-weight:600;color:var(--sd-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sdoc-meta{display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.25rem}
.sdoc-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.1rem .55rem;border-radius:999px;font-size:.7rem;font-weight:500;background:var(--sd-soft);color:var(--sd-muted);border:1px solid var(--sd-border)}
.sdoc-badge[data-tone=green]{background:rgba(16,185,129,.12);color:#059669;border-color:rgba(16,185,129,.3)}
.sdoc-badge[data-tone=teal]{background:rgba(20,184,166,.12);color:#0d9488;border-color:rgba(20,184,166,.3)}
.sdoc-badge[data-tone=amber]{background:rgba(245,158,11,.14);color:#b45309;border-color:rgba(245,158,11,.35)}
.sdoc-badge[data-tone=indigo]{background:rgba(99,102,241,.12);color:#4f46e5;border-color:rgba(99,102,241,.3)}
.sdoc-badge[data-tone=blue]{background:rgba(59,130,246,.12);color:#2563eb;border-color:rgba(59,130,246,.3)}
.sdoc-del{flex:none;width:2.2rem;height:2.2rem;border-radius:.6rem;border:0;background:rgba(239,68,68,.1);color:#dc2626;cursor:pointer;transition:all .15s}
.sdoc-del:hover{background:#ef4444;color:#fff}
.sdoc-field{margin-bottom:.9rem}
.sdoc-field .form-label{font-size:.78rem;font-weight:500;color:var(--sd-muted)}
.sdoc-file-input{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}
.sdoc-drop{display:flex;align-items:center;gap:.8rem;padding:.8rem 1rem;border:2px dashed var(--sd-border);border-radius:.8rem;background:var(--sd-soft);cursor:pointer;transition:all .15s}
.sdoc-drop:hover,.sdoc-drop.drag{border-color:var(--sd-accent);background:var(--sd-accent-soft)}
.sdoc-drop-ico{flex:none;width:2.4rem;height:2.4rem;border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--sd-accent);background:var(--sd-bg);border:1px solid var(--sd-border);font-size:1rem}
.sdoc-drop-title{font-size:.85rem;font-weight:500;color:var(--sd-text)}
.sdoc-drop-sub{font-size:.72rem;color:var(--sd-muted)}
.sdoc-current,.sdoc-picked{display:flex;align-items:center;gap:.75rem;padding:.6rem .8rem;border-radius:.8rem;border:1px solid var(--sd-border);background:var(--sd-bg)}
.sdoc-current{margin-bottom:.55rem}
.sdoc-picked{display:none;border-color:rgba(16,185,129,.4);background:rgba(16,185,129,.07)}
.sdoc-file.has-picked .sdoc-picked{display:flex}
.sdoc-file.has-picked .sdoc-drop{display:none}
.sdoc-file.has-picked .sdoc-current{opacity:.55}
.sdoc-thumb{flex:none;width:2.8rem;height:2.8rem;border-radius:.55rem;object-fit:cover;background:var(--sd-soft);border:1px solid var(--sd-border);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:var(--sd-muted);overflow:hidden}
.sdoc-thumb img{width:100%;height:100%;object-fit:cover}
.sdoc-thumb.pdf{color:#dc2626}.sdoc-thumb.word{color:#2563eb}
.sdoc-fi{flex:1;min-width:0}
.sdoc-fi-name{font-size:.82rem;font-weight:500;color:var(--sd-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sdoc-fi-sub{font-size:.72rem;color:var(--sd-muted)}
.sdoc-link{flex:none;font-size:.78rem;font-weight:500;color:var(--sd-accent);padding:.3rem .65rem;border-radius:.5rem;border:1px solid var(--sd-border);text-decoration:none}
.sdoc-link:hover{background:var(--sd-accent-soft)}
.sdoc-clear{flex:none;width:1.9rem;height:1.9rem;border-radius:50%;border:0;background:transparent;color:var(--sd-muted);cursor:pointer}
.sdoc-clear:hover{background:rgba(239,68,68,.12);color:#dc2626}
.sdoc-warn{margin-top:.4rem;font-size:.75rem;color:#dc2626}
.sdoc-warn:empty{display:none}
.sdoc-empty{margin-top:1.1rem;padding:2rem 1rem;text-align:center;border:2px dashed var(--sd-border);border-radius:.9rem;background:var(--sd-soft)}
.sdoc-empty-icon{width:3.4rem;height:3.4rem;margin:0 auto .6rem;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:var(--sd-accent);background:var(--sd-accent-soft)}
.sdoc-empty-title{font-weight:600;color:var(--sd-text)}
.sdoc-empty-sub{max-width:26rem;margin:.2rem auto 0;font-size:.8rem;color:var(--sd-muted)}
.sdoc-add{margin-top:1rem;width:100%;padding:.7rem 1rem;border-radius:.8rem;border:1px dashed var(--sd-accent);background:var(--sd-accent-soft);color:var(--sd-accent);font-weight:500;cursor:pointer;transition:all .15s}
.sdoc-add:hover{background:var(--sd-accent);color:#fff}
.sdoc-add i{margin-right:.5rem}
@@media (max-width:767px){.sdoc-hero{flex-wrap:wrap}.sdoc-stats{width:100%}.sdoc-stats>div{flex:1}}
</style>

<script>
window.StudentForm = {
    docIdx: 0,
    defaultAvatar: '{{ asset("storage/avatar/user.png") }}',

    esc: function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); },

    /** Isi dropdown kelas, lalu pilih nilai (opsional) */
    loadClasses: function (prefix, selected) {
        var $s = $('#' + prefix + '-class_id');
        return $.get('{{ route("std.classes") }}').then(function (res) {
            $s.html('<option value="">-- Pilih Kelas --</option>');
            $.each(res, function (k, v) { $s.append($('<option>').val(v.id).text(v.name)); });
            if (selected) { $s.val(selected); }
        });
    },

    /**
     * Pilih kelas di dropdown. Bila kelasnya tidak ada di daftar (mis. kelas sudah dihapus),
     * tambahkan sebagai opsi supaya tidak tampil kosong dan tidak berubah diam-diam saat disimpan.
     */
    selectClass: function (prefix, id, name) {
        var $s = $('#' + prefix + '-class_id');
        if (!id) { return; }
        if (!$s.find('option').filter(function () { return String(this.value) === String(id); }).length) {
            $s.append($('<option>').val(id).text(name || ('Kelas #' + id)));
        }
        $s.val(String(id));
    },

    /**
     * Kunci Tahun Ajaran & Kelas (tab Rombel & Pendaftaran) bila datanya sudah ada.
     * lock = {academic_year: {id, name}|null, class: {id, name}|null} dari server (student.rombel_lock).
     * Field yang sudah terisi -> disabled + hidden input (nilai tetap terkirim); yang masih kosong -> tetap bisa dipilih.
     */
    rombelFields: function (prefix) {
        return [
            { key: 'academic_year', $el: $('#' + prefix + '-enrollment_academic_year_id'), name: 'enrollment[academic_year_id]', label: 'Tahun ajaran' },
            { key: 'class',         $el: $('#' + prefix + '-class_id'),                    name: 'class_id',                       label: 'Kelas' }
        ];
    },

    unlockRombel: function (prefix) {
        this.rombelFields(prefix).forEach(function (f) {
            f.$el.prop('disabled', false).removeClass('bg-slate-100 cursor-not-allowed');
            f.$el.siblings('.rombel-lock-hidden, .rombel-lock-note').remove();
        });
    },

    applyRombelLock: function (prefix, lock) {
        var self = this;
        self.unlockRombel(prefix);
        lock = lock || {};
        self.rombelFields(prefix).forEach(function (f) {
            var item = lock[f.key];
            if (!item || !item.id) { return; }          // belum ada data -> tetap bisa dipilih

            // pastikan opsinya ada (mis. tahun ajaran / kelas sudah dihapus dari daftar)
            if (!f.$el.find('option').filter(function () { return String(this.value) === String(item.id); }).length) {
                f.$el.append($('<option>').val(item.id).text(item.name || (f.label + ' #' + item.id)));
            }
            f.$el.val(String(item.id)).prop('disabled', true).addClass('bg-slate-100 cursor-not-allowed');
            f.$el.after(
                $('<input type="hidden" class="rombel-lock-hidden">').attr('name', f.name).val(item.id),
                $('<div class="form-help rombel-lock-note text-slate-500 text-xs mt-1">').text(f.label + ' sudah terisi dan tidak dapat diubah.')
            );
        });
    },

    /** Asrama siswa saat ini: baris std_student_boardings berstatus Aktif, atau baris terakhir bila tidak ada yang aktif. */
    currentBoarding: function (s) {
        var rows = (s && s.boardings) || [];
        return rows.filter(function (b) { return b.status === 'Aktif'; })[0] || rows[0] || {};
    },

    /** Pilih jurusan di dropdown; bila jurusannya tidak ada di daftar (mis. sudah dihapus) tambahkan sebagai opsi. */
    selectJurusan: function (prefix, student) {
        var id = student && student.jurusan_id;
        var $s = $('#' + prefix + '-jurusan_id');
        if (!id) { return; }
        if (!$s.find('option').filter(function () { return String(this.value) === String(id); }).length) {
            var j = student.jurusan || {};
            $s.append($('<option>').val(id).text(j.nama_jurusan ? (j.nama_jurusan + (j.kode_jurusan ? ' (' + j.kode_jurusan + ')' : '')) : ('Jurusan #' + id)));
        }
        $s.val(String(id));
    },

    /** Pilih asrama di dropdown; bila asramanya tidak ada di daftar (mis. sudah dihapus) tambahkan sebagai opsi. */
    selectBoarding: function (prefix, row) {
        var id = row && row.boarding_id;
        var $s = $('#' + prefix + '-boarding_boarding_id');
        if (!id) { return; }
        if (!$s.find('option').filter(function () { return String(this.value) === String(id); }).length) {
            $s.append($('<option>').val(id).text((row.boarding && row.boarding.name) || ('Asrama #' + id)));
        }
        $s.val(String(id));
    },

    clearErrors: function (form) { $(form).find('.err').not('.err-general').remove(); $(form).find('.err-general').text(''); },

    /** errors dari Laravel: {"addresses.domicile.address": ["..."]} -> tampil di bawah input & pindah ke tab yang error */
    showErrors: function (form, errors) {
        var firstPane = null, $form = $(form);
        $.each(errors || {}, function (key, msgs) {
            var parts = key.split('.');
            var name = parts[0] + parts.slice(1).map(function (p) { return '[' + p + ']'; }).join('');
            var $el = $form.find('[name="' + name + '"]').first();
            if ($el.length) {
                $el.after('<div class="form-help text-danger err">' + StudentForm.esc(msgs[0]) + '</div>');
                var pane = $el.closest('.tab-pane')[0];
                if (pane && !firstPane) { firstPane = pane; }
            } else {
                $form.find('.err-general').append(StudentForm.esc(msgs[0]) + '<br>');
            }
        });
        if (firstPane) { $form.find('[data-tw-target="#' + firstPane.id + '"]').trigger('click'); }
    },

    /** Isi form dari object berbentuk sama dengan atribut name (nested) */
    fillForm: function (form, data) {
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        // server mengirim tanggal berformat ISO UTC (mis. 2007-12-31T17:00:00Z).
        // Jangan di-substring: ambil tanggal lokal supaya tidak mundur 1 hari tiap kali disimpan.
        var toDateInput = function (v) {
            v = String(v);
            if (/^\d{4}-\d{2}-\d{2}$/.test(v)) { return v; }
            var d = new Date(v.replace(' ', 'T'));
            return isNaN(d) ? v.substring(0, 10) : d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        };

        $(form).find('[name]').not('[type=file],[type=hidden]').each(function () {
            var path = this.name.replace(/\]/g, '').split('[');
            var v = data;
            for (var i = 0; i < path.length; i++) { v = (v == null) ? undefined : v[path[i]]; }
            if (v === undefined || v === null) { return; }
            if (typeof v === 'boolean') { v = v ? '1' : '0'; }
            if (this.type === 'date') { v = toDateInput(v); }
            $(this).val(v);
        });
    },

    /** Bentuk ulang response edit (relasi array) agar cocok dengan nama field form */
    shape: function (s) {
        var by = function (arr, k) { var o = {}; (arr || []).forEach(function (r) { o[r[k]] = r; }); return o; };
        var first = function (arr) { return (arr || [])[0] || {}; };
        var dateCol = { 'Aktif': 'actived_at', 'Non Aktif': 'inactived_at', 'Mutasi': 'mutated_at', 'Lulus': 'graduated_at' };
        var enr  = (s.enrollments || []).filter(function (e) { return e.is_current; })[0] || first(s.enrollments);
        var bank = (s.bank_accounts || []).filter(function (b) { return b.is_primary; })[0] || first(s.bank_accounts);
        var boarding = StudentForm.currentBoarding(s);
        return $.extend({}, s, {
            status_date: s[dateCol[s.status]],
            addresses: by(s.addresses, 'address_type'),
            parents: by(s.parents, 'relationship'),
            education: first(s.educations),
            enrollment: enr,
            registration: first(s.registrations),
            measurement: first(s.measurements),
            transportation: first(s.transportations),
            assistance: first(s.assistances),
            bank: bank,
            boarding: boarding
        });
    },

    setAvatar: function (prefix, url) {   // url penuh dari server (student.avatar_url), mengikuti disk media
        $('#' + prefix + '-avatar-preview').attr('src', url || this.defaultAvatar);
    },

    /* ---------- repeater dokumen ---------- */
    docTypes: [
        ['Akta Kelahiran', 'fa-baby'], ['Kartu Keluarga', 'fa-users'], ['Ijazah', 'fa-graduation-cap'],
        ['SKHUN', 'fa-certificate'], ['Pas Foto', 'fa-camera'], ['Rapor', 'fa-book'],
        ['KIP', 'fa-id-card'], ['KKS', 'fa-id-card'], ['KPS', 'fa-id-card']
    ],
    docStatuses: ['Asli', 'Fotokopi', 'Legalisir', 'Terverifikasi'],
    docTones: { 'asli': 'teal', 'fotokopi': 'amber', 'legalisir': 'indigo', 'terverifikasi': 'green' },
    docMaxBytes: 5 * 1024 * 1024,
    docExt: ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx'],

    docIcon: function (type) {
        var t = String(type || '').toLowerCase().trim();
        if (t.indexOf('akta') > -1) { return 'fa-baby'; }
        if (t.indexOf('keluarga') > -1 || t === 'kk') { return 'fa-users'; }
        if (t.indexOf('ijazah') > -1) { return 'fa-graduation-cap'; }
        if (t.indexOf('skhun') > -1) { return 'fa-certificate'; }
        if (t.indexOf('foto') > -1) { return 'fa-camera'; }
        if (t.indexOf('rapor') > -1) { return 'fa-book'; }
        if (t === 'kip' || t === 'kks' || t === 'kps') { return 'fa-id-card'; }
        return 'fa-file-alt';
    },

    fmtSize: function (b) {
        b = Number(b);
        if (!b) { return ''; }
        if (b < 1024) { return b + ' B'; }
        if (b < 1048576) { return (b / 1024).toFixed(0) + ' KB'; }
        return (b / 1048576).toFixed(1) + ' MB';
    },

    fileKind: function (name, mime) {
        var ext = String(name || '').split('.').pop().toLowerCase();
        if (String(mime || '').indexOf('image/') === 0 || ['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) > -1) { return 'image'; }
        if (ext === 'pdf' || mime === 'application/pdf') { return 'pdf'; }
        return 'word';
    },

    thumbHtml: function (kind, src) {
        if (kind === 'image' && src) { return '<div class="sdoc-thumb"><img alt="" src="' + this.esc(src) + '"></div>'; }
        if (kind === 'pdf') { return '<div class="sdoc-thumb pdf"><i class="fa fa-file-pdf"></i></div>'; }
        if (kind === 'image') { return '<div class="sdoc-thumb"><i class="fa fa-file-image"></i></div>'; }
        return '<div class="sdoc-thumb word"><i class="fa fa-file-word"></i></div>';
    },

    resetDocs: function (prefix) {
        $('#' + prefix + '-documents .sdoc-card').each(function () { StudentForm.revokePreview($(this)); });
        $('#' + prefix + '-documents').empty();
        this.docIdx = 0;
        this.refreshDocs(prefix);
    },

    revokePreview: function ($card) {
        var u = $card.data('objUrl');
        if (u) { URL.revokeObjectURL(u); $card.removeData('objUrl'); }
    },

    addDocRow: function (prefix, doc) {
        doc = doc || {};
        var self = this, e = this.esc;
        var i = this.docIdx++, n = 'documents[' + i + ']', fid = prefix + '-doc-file-' + i;

        var statuses = this.docStatuses.slice();
        if (doc.status && statuses.indexOf(doc.status) === -1) { statuses.push(doc.status); }   // nilai lama tetap tampil
        var statusOpts = '<option value="">-- Pilih Status --</option>' + statuses.map(function (s) {
            return '<option value="' + e(s) + '"' + (s === doc.status ? ' selected' : '') + '>' + e(s) + '</option>';
        }).join('');

        var current = '';
        if (doc.file_url) {
            var kind = this.fileKind(doc.file_name, doc.mime_type);
            var size = this.fmtSize(doc.file_size);
            current =
                '<div class="sdoc-current">' + this.thumbHtml(kind, doc.file_url) +
                    '<div class="sdoc-fi"><div class="sdoc-fi-name">' + e(doc.file_name || 'File dokumen') + '</div>' +
                    '<div class="sdoc-fi-sub">File tersimpan' + (size ? ' &middot; ' + size : '') + ' &middot; unggah file baru untuk mengganti</div></div>' +
                    '<a class="sdoc-link" target="_blank" rel="noopener" href="' + e(doc.file_url) + '"><i class="fa fa-external-link-alt mr-1"></i> Lihat</a>' +
                '</div>';
        }

        var html =
            '<div class="sdoc-card" data-has-file="' + (doc.file_url ? 1 : 0) + '" data-verified="' + (doc.verified_at ? 1 : 0) + '">' +
                (doc.id ? '<input type="hidden" name="' + n + '[id]" value="' + e(doc.id) + '">' : '') +
                '<input type="hidden" class="doc-delete" name="' + n + '[_delete]" value="0">' +
                '<div class="sdoc-card-head">' +
                    '<div class="sdoc-ico"><i class="fa fa-file-alt"></i></div>' +
                    '<div class="sdoc-head-text"><div class="sdoc-title"></div><div class="sdoc-meta"></div></div>' +
                    '<button type="button" class="sdoc-del" title="Hapus dokumen" onclick="StudentForm.removeDocRow(this)"><i class="fa fa-trash"></i></button>' +
                '</div>' +
                '<div class="grid grid-cols-12 gap-x-6">' +
                    '<div class="sdoc-field col-span-12 lg:col-span-4"><label class="form-label">Jenis Dokumen</label>' +
                        '<input type="text" list="student-doc-types" name="' + n + '[document_type]" class="form-control sdoc-type" placeholder="Pilih / ketik jenis dokumen" value="' + e(doc.document_type) + '"></div>' +
                    '<div class="sdoc-field col-span-12 lg:col-span-4"><label class="form-label">Nomor Dokumen</label>' +
                        '<input type="text" name="' + n + '[document_number]" class="form-control sdoc-number" placeholder="Nomor / seri dokumen" value="' + e(doc.document_number) + '"></div>' +
                    '<div class="sdoc-field col-span-12 lg:col-span-4"><label class="form-label">Status Berkas</label>' +
                        '<select name="' + n + '[status]" class="form-control sdoc-status">' + statusOpts + '</select></div>' +
                    '<div class="sdoc-field col-span-12 lg:col-span-7"><label class="form-label">File Dokumen</label>' +
                        '<div class="sdoc-file">' + current +
                            '<input type="file" id="' + fid + '" name="' + n + '[file]" class="sdoc-file-input" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx">' +
                            '<label for="' + fid + '" class="sdoc-drop"><div class="sdoc-drop-ico"><i class="fa fa-cloud-upload-alt"></i></div>' +
                                '<div><div class="sdoc-drop-title">' + (doc.file_url ? 'Klik atau seret file baru untuk mengganti' : 'Klik atau seret file ke sini') + '</div>' +
                                '<div class="sdoc-drop-sub">JPG, PNG, WEBP, PDF, DOC, DOCX &middot; maks. 5 MB</div></div></label>' +
                            '<div class="sdoc-picked"></div>' +
                            '<div class="sdoc-warn"></div>' +
                        '</div></div>' +
                    '<div class="sdoc-field col-span-12 lg:col-span-5"><label class="form-label">Catatan</label>' +
                        '<textarea name="' + n + '[notes]" rows="3" class="form-control" placeholder="Keterangan tambahan (opsional)">' + e(doc.notes) + '</textarea></div>' +
                '</div>' +
            '</div>';

        var $card = $(html).appendTo('#' + prefix + '-documents');
        this.refreshCard($card);
        this.refreshDocs(prefix);

        if (doc._focus) {
            $card.find(doc.document_type ? '.sdoc-number' : '.sdoc-type').trigger('focus');
            if ($card[0].scrollIntoView) { $card[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        }
    },

    /** Judul, ikon, dan badge pada kepala kartu mengikuti isi input */
    refreshCard: function ($card) {
        var type = $.trim($card.find('.sdoc-type').val());
        var status = $.trim($card.find('.sdoc-status').val());
        var picked = $card.find('.sdoc-file-input')[0].files.length > 0;
        var hasFile = picked || $card.attr('data-has-file') === '1';
        var badges = '';

        $card.find('.sdoc-title').text(type || 'Dokumen baru');
        $card.find('.sdoc-ico i').attr('class', 'fa ' + this.docIcon(type));

        if (status) {
            badges += '<span class="sdoc-badge" data-tone="' + (this.docTones[status.toLowerCase()] || '') + '">' + this.esc(status) + '</span>';
        }
        if ($card.attr('data-verified') === '1') {
            badges += '<span class="sdoc-badge" data-tone="green"><i class="fa fa-check-circle"></i> Diverifikasi</span>';
        }
        badges += hasFile
            ? '<span class="sdoc-badge" data-tone="blue"><i class="fa fa-paperclip"></i> ' + (picked ? 'File siap diunggah' : 'Ada file') + '</span>'
            : '<span class="sdoc-badge"><i class="fa fa-minus-circle"></i> Belum ada file</span>';
        $card.find('.sdoc-meta').html(badges);
    },

    /** Statistik, badge di tab, empty state, dan chip jenis dokumen */
    refreshDocs: function (prefix) {
        var self = this, types = [], files = 0;
        var $cards = $('#' + prefix + '-documents').children('.sdoc-card').not('.is-deleted');

        $cards.each(function () {
            var $c = $(this);
            types.push($.trim($c.find('.sdoc-type').val()).toLowerCase());
            if ($c.attr('data-has-file') === '1' || $c.find('.sdoc-file-input')[0].files.length) { files++; }
        });

        $('#' + prefix + '-doc-stat-total').text($cards.length);
        $('#' + prefix + '-doc-stat-file').text(files);
        $('#' + prefix + '-doc-count').text($cards.length).toggle($cards.length > 0).css('display', $cards.length ? 'inline-block' : 'none');
        $('#' + prefix + '-documents-empty').toggle($cards.length === 0);

        $('#' + prefix + '-doc-chips').html(this.docTypes.map(function (t) {
            var done = types.indexOf(t[0].toLowerCase()) > -1;
            return '<button type="button" class="sdoc-chip' + (done ? ' done' : '') + '" data-prefix="' + prefix + '" data-type="' + self.esc(t[0]) + '">' +
                '<i class="fa ' + (done ? 'fa-check-circle' : t[1]) + '"></i>' + self.esc(t[0]) + '</button>';
        }).join(''));
    },

    /** Validasi & pratinjau file yang dipilih (ukuran/format dicek di browser; server tetap memvalidasi ulang) */
    pickFile: function (input, file) {
        var $card = $(input).closest('.sdoc-card'), $wrap = $(input).closest('.sdoc-file'), $warn = $wrap.find('.sdoc-warn');
        var $picked = $wrap.find('.sdoc-picked');
        this.revokePreview($card);
        $warn.text('');

        if (!file) {
            $wrap.removeClass('has-picked');
            $picked.empty();
        } else {
            var ext = file.name.split('.').pop().toLowerCase();
            var error = null;
            if (this.docExt.indexOf(ext) === -1) { error = 'Format .' + ext + ' tidak didukung. Gunakan JPG, PNG, WEBP, PDF, DOC, atau DOCX.'; }
            else if (file.size > this.docMaxBytes) { error = 'Ukuran file ' + this.fmtSize(file.size) + ' melebihi batas 5 MB.'; }

            if (error) {
                input.value = '';
                $wrap.removeClass('has-picked');
                $picked.empty();
                $warn.text(error);
            } else {
                var kind = this.fileKind(file.name, file.type), src = null;
                if (kind === 'image') { src = URL.createObjectURL(file); $card.data('objUrl', src); }
                $picked.html(
                    this.thumbHtml(kind, src) +
                    '<div class="sdoc-fi"><div class="sdoc-fi-name">' + this.esc(file.name) + '</div>' +
                    '<div class="sdoc-fi-sub">' + this.fmtSize(file.size) + ($card.attr('data-has-file') === '1' ? ' &middot; akan menggantikan file lama saat disimpan' : ' &middot; siap diunggah') + '</div></div>' +
                    '<button type="button" class="sdoc-clear" title="Batalkan pilihan file"><i class="fa fa-times"></i></button>'
                );
                $wrap.addClass('has-picked');
            }
        }

        this.refreshCard($card);
        this.refreshDocs($card.closest('.sdoc-list').data('prefix'));
    },

    removeDocRow: function (btn) {
        var $row = $(btn).closest('.sdoc-card'), prefix = $row.closest('.sdoc-list').data('prefix');
        var isOld = $row.find('input[name$="[id]"]').length > 0;
        this.revokePreview($row);
        $row.addClass('is-deleted');
        if (isOld) { $row.find('.doc-delete').val('1'); }        // dokumen lama: tandai hapus
        setTimeout(function () { isOld ? $row.hide() : $row.remove(); }, 200);   // dokumen baru: buang saja
        this.refreshDocs(prefix);
    }
};

/* interaksi tab Dokumen */
$(document).on('input change', '.sdoc-type, .sdoc-status', function () {
    var $c = $(this).closest('.sdoc-card');
    StudentForm.refreshCard($c);
    StudentForm.refreshDocs($c.closest('.sdoc-list').data('prefix'));
});
$(document).on('change', '.sdoc-file-input', function () { StudentForm.pickFile(this, this.files && this.files[0]); });
$(document).on('click', '.sdoc-clear', function () {
    var input = $(this).closest('.sdoc-file').find('.sdoc-file-input')[0];
    input.value = '';
    StudentForm.pickFile(input, null);
});
$(document).on('click', '.sdoc-chip', function () {
    StudentForm.addDocRow($(this).data('prefix'), { document_type: $(this).data('type'), _focus: true });
});
$(document).on('dragover dragenter', '.sdoc-drop', function (ev) { ev.preventDefault(); $(this).addClass('drag'); });
$(document).on('dragleave dragend drop', '.sdoc-drop', function () { $(this).removeClass('drag'); });
$(document).on('drop', '.sdoc-drop', function (ev) {
    ev.preventDefault();
    var files = ev.originalEvent.dataTransfer && ev.originalEvent.dataTransfer.files;
    var input = $(this).closest('.sdoc-file').find('.sdoc-file-input')[0];
    if (files && files.length) { try { input.files = files; } catch (err) { return; } StudentForm.pickFile(input, files[0]); }
});
$(function () { ['add', 'edit'].forEach(function (p) { StudentForm.refreshDocs(p); }); });

// Crop + resize avatar di browser sebelum diunggah (add & edit).
// Crop tampil di area preview. File asli tidak pernah dikirim: input file diganti dengan hasil potongan
// persegi (JPG) yang dikompres sampai <= MAX_BYTES (1 MB, jauh di bawah batas 2 MB).
// Server tetap memvalidasi ulang lewat ImageUploadService.
window.StudentAvatarCropper = {
    MAX_BYTES: 1024 * 1024,           // target ukuran hasil: <= 1 MB
    MAX_SIDE: 1280,                   // sisi hasil (px); foto lebih kecil tidak diperbesar
    MIN_SIDE: 400,                    // tidak diperkecil di bawah ini saat mengejar target ukuran
    START_QUALITY: 0.92,
    MIN_QUALITY: 0.6,
    MAX_ORIGINAL: 15 * 1024 * 1024,   // batas file asli yang boleh dipilih
    CSS: 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css',
    JS:  'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js',
    _loading: null,
    _state: {},                       // prefix -> { cropper, objectUrl, previewUrl }

    load: function () {
        var self = this;
        if (window.Cropper) { return Promise.resolve(); }
        if (self._loading) { return self._loading; }

        self._loading = new Promise(function (resolve, reject) {
            var css = document.createElement('link');
            css.rel = 'stylesheet'; css.href = self.CSS;
            document.head.appendChild(css);

            var js = document.createElement('script');
            js.src = self.JS;
            js.onload = resolve;
            js.onerror = function () { self._loading = null; reject(new Error('Cropper.js gagal dimuat')); };
            document.head.appendChild(js);
        });

        return self._loading;
    },

    $: function (prefix, part) { return $('#' + prefix + '-' + part); },

    fmtSize: function (bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(2) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    },

    isCropping: function (prefix) { return !!(this._state[prefix] && this._state[prefix].cropper); },

    /** Tutup area crop & kembali menampilkan preview */
    close: function (prefix) {
        var st = this._state[prefix];
        if (st) {
            if (st.cropper) { st.cropper.destroy(); }
            if (st.objectUrl) { URL.revokeObjectURL(st.objectUrl); }
            st.cropper = null; st.objectUrl = null;
        }
        this.$(prefix, 'crop-wrap').hide();
        this.$(prefix, 'avatar-preview').closest('.image-fit').show();
    },

    /** Mulai crop: foto tampil di area preview */
    open: function (input, file) {
        var self = this, prefix = $(input).data('prefix');

        self.close(prefix);
        self._state[prefix] = self._state[prefix] || {};
        var st = self._state[prefix];

        input.value = '';   // file asli tidak ikut terkirim; hanya hasil crop yang akan dimasukkan kembali
        self.$(prefix, 'avatar-info').text('');

        st.objectUrl = URL.createObjectURL(file);

        self.load().then(function () {
            var img = self.$(prefix, 'crop-img')[0];

            self.$(prefix, 'avatar-preview').closest('.image-fit').hide();
            self.$(prefix, 'crop-wrap').show();

            img.onload = function () {
                st.cropper = new Cropper(img, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    background: false,
                    responsive: true,
                    checkOrientation: true   // orientasi EXIF dikoreksi
                });
            };
            img.src = st.objectUrl;
        }).catch(function () {
            // Cropper tidak tersedia (mis. tanpa internet): pakai foto apa adanya, server yang memperkecil
            self.close(prefix);
            self.setInputFile(input, file);
            var reader = new FileReader();
            reader.onload = function (e) { self.$(prefix, 'avatar-preview').attr('src', e.target.result); };
            reader.readAsDataURL(file);
            self.$(prefix, 'avatar-info').text('Crop tidak tersedia, foto dikirim apa adanya (' + self.fmtSize(file.size) + ').');
        });
    },

    toBlob: function (canvas, quality) {
        return new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', quality); });
    },

    /** Potong sesuai kotak, lalu perkecil/kompres sampai <= MAX_BYTES */
    apply: async function (prefix) {
        var self = this, st = self._state[prefix];
        if (!st || !st.cropper) { return; }

        var $btn = $('.student-crop-apply[data-prefix="' + prefix + '"]').prop('disabled', true).text('Memproses...');

        try {
            var d = st.cropper.getData(true);
            var side = Math.max(1, Math.min(self.MAX_SIDE, Math.round(Math.min(d.width, d.height))));   // tidak memperbesar
            var quality = self.START_QUALITY, blob = null, canvas = null;

            for (var i = 0; i < 15; i++) {
                canvas = st.cropper.getCroppedCanvas({
                    width: side, height: side,
                    fillColor: '#fff',                 // PNG transparan -> latar putih (hasil JPG)
                    imageSmoothingQuality: 'high'
                });
                blob = await self.toBlob(canvas, quality);

                if (!blob || blob.size <= self.MAX_BYTES) { break; }

                if (quality > self.MIN_QUALITY) {
                    quality = Math.max(self.MIN_QUALITY, quality - 0.08);
                } else {
                    var next = Math.round(side * 0.85);
                    if (next < self.MIN_SIDE) { break; }   // sudah sekecil yang diizinkan
                    side = next;
                }
            }

            if (!blob) { throw new Error('Gagal membuat foto'); }

            var input = $('#' + prefix + '-avatar')[0];
            var dt = new DataTransfer();
            dt.items.add(new File([blob], 'avatar.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
            input.files = dt.files;

            if (st.previewUrl) { URL.revokeObjectURL(st.previewUrl); }
            st.previewUrl = URL.createObjectURL(blob);

            self.close(prefix);
            self.$(prefix, 'avatar-preview').attr('src', st.previewUrl);
            self.$(prefix, 'avatar-info').text('Hasil: ' + canvas.width + ' × ' + canvas.height + ' px · ' + self.fmtSize(blob.size));
        } catch (e) {
            Swal.fire('Gagal', 'Foto tidak dapat diproses. Coba pilih foto lain.', 'error');
        } finally {
            $btn.prop('disabled', false).text('Potong & Pakai');
        }
    },

    cancel: function (prefix) {
        this.close(prefix);
        $('#' + prefix + '-avatar').val('');
        this.$(prefix, 'avatar-info').text('');
    }
};

$(document).on('change', '.student-avatar-input', function () {
    var file = this.files[0];
    if (!file) { return; }

    // cek awal di browser (server tetap memvalidasi ulang hasil akhirnya)
    var okType = /^image\/(jpeg|png|webp)$/.test(file.type);
    if (!okType || file.size > StudentAvatarCropper.MAX_ORIGINAL) {
        this.value = '';
        Swal.fire('Foto tidak valid', !okType ? 'Gunakan foto berformat JPG, PNG, atau WEBP.' : 'Ukuran foto maksimal 15 MB.', 'warning');
        return;
    }

    StudentAvatarCropper.open(this, file);
});

$(document).on('click', '.student-crop-apply', function () { StudentAvatarCropper.apply($(this).data('prefix')); });
$(document).on('click', '.student-crop-cancel', function () { StudentAvatarCropper.cancel($(this).data('prefix')); });

// Jangan simpan selagi foto masih dalam proses crop (kalau tidak, foto yang dipilih diam-diam tidak ikut tersimpan)
document.addEventListener('submit', function (e) {
    var pending = Object.keys(StudentAvatarCropper._state).some(function (p) {
        return StudentAvatarCropper.isCropping(p) && e.target.contains(document.getElementById(p + '-avatar'));
    });
    if (pending) {
        e.preventDefault();
        e.stopImmediatePropagation();
        Swal.fire('Foto belum dipotong', 'Klik "Potong & Pakai" atau "Batal" pada foto sebelum menyimpan.', 'warning');
    }
}, true);
</script>
@endonce