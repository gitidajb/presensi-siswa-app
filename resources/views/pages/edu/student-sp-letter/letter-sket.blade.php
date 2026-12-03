@php
    // Template SKET (Surat Perjanjian) = level SP tertinggi. Kop, kertas F4, dan margin sama dengan letter.blade.php (SP I-III).
    // Isi dibaca dari JSON snapshot ($m->snapshot) yang dibekukan saat draf dibuat; surat tanpa snapshot memakai nilai bawaan.
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $s = json_decode((string) $m->snapshot, true);
    if (is_string($s)) { $s = json_decode($s, true); }
    $frozen = is_array($s) && ($s['version'] ?? null) === 1;
    $s = $frozen ? $s : [];

    $isDraft = $m->status === 'draft';
    $nomor   = data_get($s, 'letter.number') ?? $m->letter_number;
    $at      = \Carbon\Carbon::parse(data_get($s, 'letter.issued_at') ?? $m->issued_at ?? $m->created_at);
    $kota    = data_get($s, 'letter.city', 'Pamekasan');
    $sanksi  = data_get($s, 'letter.sanction') ?: 'Tidak naik kelas';
    $kodeForm = data_get($s, 'letter.form_code'); // SKET tidak memakai kode form (footer disembunyikan bila kosong)

    $nama    = data_get($s, 'student.name');
    $kelas   = data_get($s, 'student.class');
    $program = data_get($s, 'student.major') ?: data_get($s, 'student.program');
    $waliKelas = data_get($s, 'student.homeroom_teacher');
    $ortu      = data_get($s, 'student.parent_name');

    // Butir perjanjian baku; surat lama tanpa 'pledges' di snapshot memakai butir bawaan ini.
    $pledges = array_values(array_filter((array) data_get($s, 'letter.pledges', [])));
    if (!$pledges) {
        $pledges = [
            'Melanggar peraturan sekolah',
            'Tidak aktif sekolah',
            'Tidak terlambat selama pelaksanaan ujian',
            'Mempunyai alpa 1 di semester ganjil dan alpa 3 di semester genap',
        ];
    }

    // Garis titik-titik tempat tanda tangan (sama dengan SP)
    $dots = fn ($w) => '<svg width="' . $w . '" height="6" viewBox="0 0 ' . $w . ' 6" style="display:block;overflow:hidden"><line x1="1.5" y1="1.5" x2="' . $w . '" y2="1.5" stroke="#000" stroke-width="3" stroke-linecap="round" stroke-dasharray="0 5.15"/><line x1="0" y1="5.5" x2="' . $w . '" y2="5.5" stroke="#000" stroke-width="1"/></svg>';

    $ttdBk     = data_get($s, 'signatories.counselor') ?: 'ABD. SYUKKUR, SE.';
    $ttdKepsek = data_get($s, 'signatories.principal') ?: 'MUNIRIYANTO S,Pd.I,M,Ps.i';
    $ttdWali   = data_get($s, 'signatories.homeroom_teacher') ?: $waliKelas;
    $ttdOrtu   = data_get($s, 'signatories.parent') ?: $ortu;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Perjanjian {{ $nomor ?: '(Draf)' }}</title>
    <style>
        /* Kertas F4 / Folio 215 x 330 mm, margin kiri-kanan 20 mm (sama dengan SP I-III) */
        @page { size: 215mm 330mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { font-family: Cambria, Caladea, "Times New Roman", "Liberation Serif", serif; font-size: 12pt; color: #000; line-height: 16pt; padding: 24px; background: #f1f5f9; }

        .page { position: relative; width: 215mm; height: 330mm; margin: 0 auto; background: #fff; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .kop { padding: 1.3mm 1mm 0; }
        .kop img { display: block; width: 100%; }
        .body { padding: 0 20mm; }
        p { margin: 0; }
        .gap { margin-top: 16pt; }
        .justify { text-align: justify; }

        /* judul */
        .title { text-align: center; margin-top: 6mm; }
        .title h2 { display: inline-block; font-size: 12pt; font-weight: 700; margin: 0; text-decoration: underline; text-transform: uppercase; line-height: 1.3; }
        .title .nomor { font-size: 12pt; }

        /* data siswa */
        table.info { border-collapse: collapse; }
        table.info td { padding: 0; vertical-align: top; }
        table.info td:first-child { width: 143px; }
        table.info td:nth-child(2) { width: 5px; }

        /* butir perjanjian */
        ul.pledge { list-style: none; margin: 0; padding: 0; }
        ul.pledge li { position: relative; padding-left: 24px; }
        ul.pledge li::before { content: "-"; position: absolute; left: 6px; }

        /* tanda tangan */
        .cols { display: flex; text-align: center; }
        .cols > div { width: 50%; }
        .ttd-date { text-align: right; }
        .dots { display: block; height: 6px; margin: 0 auto; }
        .name { font-family: Arial, "Liberation Sans", Helvetica, sans-serif; font-size: 11pt; font-weight: 700; text-decoration: underline; }
        .center { text-align: center; }
        .sp { display: block; }

        /* kode dokumen (footer), hanya bila ada */
        .doc-line { position: absolute; left: 5.8mm; right: 20.3mm; bottom: 18mm; border-top: 1px solid #d9d9d9; }
        .doc-code { position: absolute; left: 10.5mm; bottom: 14mm; font-size: 9pt; color: #8c8c8c; }

        .toolbar { max-width: 215mm; margin: 0 auto 12px; text-align: right; }
        .toolbar button { padding: 8px 18px; font-size: 14px; border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; cursor: pointer; }

        @media print {
            body { background: #fff; padding: 0; }
            .page { box-shadow: none; margin: 0; }
            .toolbar { display: none; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        @if ($isDraft)
            <span style="margin-right:12px;font-size:12px;color:#b45309">DRAF: surat belum diterbitkan dan belum bernomor.</span>
        @endif
        @unless ($frozen)
            <span style="margin-right:12px;font-size:12px;color:#b45309">Surat ini terbit sebelum fitur snapshot, isinya diambil dari data terkini.</span>
        @endunless
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="page">
        <div class="kop">
            <img src="{{ asset('assets/img/kop.jpeg') }}" alt="Kop Surat">
        </div>

        <div class="body">
            <div class="title">
                <h2>Surat Perjanjian</h2>
                <div class="nomor">Nomor : {{ $nomor ?: '......................................' }}</div>
            </div>

            <p class="gap">Yang bertanda tangan dibawah ini :</p>
            <table class="info">
                <tr><td>Nama</td><td>:</td><td><b>{{ $nama ?: '' }}</b></td></tr>
                <tr><td>Kelas</td><td>:</td><td>{{ $kelas ?: '' }}</td></tr>
                <tr><td>Program Keahlian</td><td>:</td><td>{{ $program ?: '' }}</td></tr>
            </table>

            <div class="gap justify">
                <p>Dengan ini saya berjanji tidak akan mengulangi kesalahan dan melanggar tata tertib sekolah yaitu :</p>
                <ul class="pledge">
                    @foreach ($pledges as $it)
                        <li>{{ $it }}</li>
                    @endforeach
                </ul>
            </div>

            <p class="gap justify">
                <b>Selanjutnya dengan penuh kesadaran dan pertanggung jawaban saya siap menerima sanksi sesuai perjanjian diatas (<i>{{ $sanksi }}</i>)</b>
            </p>

            <p class="gap justify">Surat pernyataan ini saya buat dengan penuh kesadaran tanpa paksaan dari pihak manapun.</p>

            <div class="gap ttd-date">{{ $kota }}, {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}</div>

            {{-- Orang tua/wali & pembuat perjanjian --}}
            <div class="cols">
                <div>Orang Tua/Wali Siswa</div>
                <div>Yang Membuat Pernyataan</div>
            </div>
            <div class="sp" style="height:70px"></div>
            <div class="cols">
                <div><span class="name">{{ $ttdOrtu }}</span></div>
                <div><div class="dots" style="width:195.5px">{!! $dots(195.5) !!}</div></div>
            </div>

            {{-- Bimbingan Konseling & wali kelas --}}
            <div class="sp" style="height:14px"></div>
            <div class="cols">
                <div>Bimbingan Konseling</div>
                <div>Wali Kelas</div>
            </div>
            <div class="sp" style="height:60px"></div>
            <div class="cols">
                <div><span class="name">{{ $ttdBk }}</span></div>
                <div><span class="name">{{ $ttdWali }}</span></div>
            </div>

            {{-- Kepala sekolah --}}
            <div class="center" style="margin-top:14px">
                Menyetujui,<br>
                Kepala Sekolah
            </div>
            <div class="sp" style="height:60px"></div>
            <div class="center"><span class="name">{{ $ttdKepsek }}</span></div>
        </div>

        @if ($kodeForm)
            <div class="doc-line"></div>
            <div class="doc-code">| {{ $kodeForm }}</div>
        @endif
    </div>
</body>
</html>
