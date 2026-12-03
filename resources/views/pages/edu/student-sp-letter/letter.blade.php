@php
    // Isi surat dibaca dari JSON snapshot ($m->snapshot) yang dibekukan saat surat dibuat
    // (StudentViolationServices::createSpLetter). Surat lama tanpa snapshot memakai kolom surat sebagai cadangan.
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $roman = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V'];

    $s = json_decode((string) $m->snapshot, true);
    if (is_string($s)) { $s = json_decode($s, true); }
    $frozen = is_array($s) && ($s['version'] ?? null) === 1;
    $s = $frozen ? $s : [];

    $isDraft    = $m->status === 'draft';
    $nomor      = data_get($s, 'letter.number') ?? $m->letter_number;
    $at         = \Carbon\Carbon::parse(data_get($s, 'letter.issued_at') ?? $m->issued_at ?? $m->created_at);
    $kota       = data_get($s, 'letter.city', 'Pamekasan');
    $kodeForm   = data_get($s, 'letter.form_code', 'F.9.2-05-2019');
    $sanksi     = data_get($s, 'letter.sanction', 'TIDAK BISA MENGIKUTI UJIAN');
    $lv         = (int) data_get($s, 'sp.level'); // 1 = SP I, 2 = SP II, selain itu = layout SP III
    $levelRoman = $roman[$lv] ?? '';
    $semester   = data_get($s, 'period.semester_label') ?: 'Genap/Ganjil';

    $nama      = data_get($s, 'student.name');
    $kelas     = data_get($s, 'student.class');
    $program   = data_get($s, 'student.major') ?: data_get($s, 'student.program'); // jurusan; snapshot lama hanya punya program
    $waliKelas = data_get($s, 'student.homeroom_teacher');
    $ortu      = data_get($s, 'student.parent_name');
    $alamat    = data_get($s, 'student.address');

    // SP I & II memuat 2 baris pelanggaran, SP III 3 baris (sesuai template)
    $maxItems = in_array($lv, [1, 2], true) ? 2 : 3;
    $items = collect(data_get($s, 'violations', []))->pluck('label')->filter()->take($maxItems)->values()->all();
    while (count($items) < $maxItems) { $items[] = ''; }

    // Garis titik-titik tempat tanda tangan
    $dots = fn ($w) => '<svg width="' . $w . '" height="6" viewBox="0 0 ' . $w . ' 6" style="display:block;overflow:hidden"><line x1="1.5" y1="1.5" x2="' . $w . '" y2="1.5" stroke="#000" stroke-width="3" stroke-linecap="round" stroke-dasharray="0 5.15"/><line x1="0" y1="5.5" x2="' . $w . '" y2="5.5" stroke="#000" stroke-width="1"/></svg>';

    // "?:" (bukan default data_get): snapshot lama bisa menyimpan false / kosong untuk penandatangan
    $ttdKesiswaan = data_get($s, 'signatories.student_affairs') ?: 'M. HASANUDIN MAULIDI, M.Pd.';
    $ttdBk        = data_get($s, 'signatories.counselor') ?: 'ABD. SYUKKUR, SE.';
    $ttdKepsek    = data_get($s, 'signatories.principal') ?: 'MUNIRIYANTO S,Pd.I,M,Ps.i';
    $ttdWali      = data_get($s, 'signatories.homeroom_teacher') ?: $waliKelas;
    $ttdOrtu      = data_get($s, 'signatories.parent') ?: $ortu;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pernyataan {{ $levelRoman }} {{ $nomor ?: '(Draf)' }}</title>
    <style>
        /* Kertas F4 / Folio 215 x 330 mm, margin kiri-kanan 20 mm (sesuai contoh) */
        @page { size: 215mm 330mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { font-family: Cambria, Caladea, "Times New Roman", "Liberation Serif", serif; font-size: 12pt; color: #000; line-height: 14pt; padding: 24px; background: #f1f5f9; }

        .page { position: relative; width: 215mm; height: 330mm; margin: 0 auto; background: #fff; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .kop { padding: 1.3mm 1mm 0; }
        .kop img { display: block; width: 100%; }
        .body { padding: 0 20mm; }
        p { margin: 0; }

        /* judul */
        .title { text-align: center; }
        .title h2 { display: inline-block; font-size: 20pt; font-weight: 700; margin: 0; text-decoration: underline; text-transform: uppercase; line-height: 1.15; margin-top: -3px; }
        .title .nomor { font-size: 12pt; margin-top: -2px; }
        .sp-title { height: 17px; }

        /* data */
        table.info { border-collapse: collapse; }
        .sp-title + p + table.info { margin-top: 2px; }
        table.info td { padding: 0; vertical-align: top; }
        table.info td:first-child { width: 143px; }
        table.info td:nth-child(2) { width: 5px; }
        .gap { margin-top: 14pt; }

        /* uraian pelanggaran */
        .para.gap { margin-top: calc(14pt - 1.5px); }
        .para, .para li { line-height: 16pt; }
        ol.list { list-style: none; counter-reset: n; margin: 0; padding: 0; }
        ol.list li { counter-increment: n; position: relative; padding-left: 24px; min-height: 16pt; }
        ol.list li::before { content: counter(n) "."; position: absolute; left: 0; }
        ol.list.alpha { margin-left: 14px; }
        ol.list.alpha li::before { content: counter(n, lower-alpha) "."; }
        .justify { text-align: justify; }

        /* tanda tangan */
        .ttd { line-height: 16pt; }
        .ttd-right { margin-left: 121mm; }
        .ttd-right em { font-style: italic; }
        .cols { display: flex; text-align: center; }
        .cols > div:first-child { width: 333px; }
        .cols > div:last-child  { width: 294px; }
        .dots { display: block; height: 6px; margin: 0 auto; }
                .name { font-family: Arial, "Liberation Sans", Helvetica, sans-serif; font-size: 11pt; font-weight: 700; text-decoration: underline; }
        .center { text-align: center; }
        .sp { display: block; }

        /* kode dokumen (footer) */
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
                <h2>Surat Pernyataan {{ $levelRoman }}</h2>
                <div class="nomor">Nomor : {{ $nomor ?: '......................................' }}</div>
            </div>

            <div class="sp-title"></div>
            <p>Yang Bertanda Tangan Dibawah Ini :</p>
            <table class="info">
                <tr><td>Nama</td><td>:</td><td>{{ $nama ?: '' }}</td></tr>
                <tr><td>Kelas</td><td>:</td><td>{{ $kelas ?: '' }}</td></tr>
                <tr><td>Program Keahlian</td><td>:</td><td>{{ $program ?: '' }}</td></tr>
                <tr><td>Nama Wali Kelas</td><td>:</td><td>{{ $waliKelas ?: '' }}</td></tr>
                <tr><td>Nama Orang Tua</td><td>:</td><td>{{ $ortu ?: '' }}</td></tr>
                <tr><td>Alamat Rumah</td><td>:</td><td>{{ $alamat ?: '' }}</td></tr>
            </table>

            <p class="gap">Menerangkan Bahwa Pada :</p>
            <table class="info">
                <tr><td>Hari/Tanggal</td><td>:</td><td>{{ $hari[$at->dayOfWeek] }}, {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}</td></tr>
                <tr><td>Pukul</td><td>:</td><td>{{ $at->format('H.i') }} WIB</td></tr>
            </table>

            <div class="para gap">
                <p>Saya telah melakukan pelanggaran terhadap tata tertib sekolah, berupa :</p>
                <ol class="list">
                    @foreach($items as $it)
                        <li>{{ $it }}</li>
                    @endforeach
                </ol>
                @if (in_array($lv, [1, 2], true))
                    <div class="justify">
                        <p>
                            Maka saya dengan sadar atas kesalahan tersebut akan menerima sanksi dari sekolah dan selanjutnya saya berjanji dengan rasa penuh kesadaran untuk tidak melakukan kesalahan yang sama atau yang lainnya, apabila dengan sengaja saya melakukan Pelanggaran peraturan sekolah saya bersedia menerima sanksi berupa :
                        </p>
                        <ol class="list alpha">
                            <li>Panggilan Siswa</li>
                            <li>Panggilan Orang Tua</li>
                            @if ($lv === 1)
                                <li>Mengisi surat pernyataan II yang diketahui oleh orang tua, Wali Kelas Bimbingan Konseling dan kepala sekolah.</li>
                            @else
                                <li>Mengisi surat pernyataan III yang diketahui oleh orang tua, kepala sekolah dan dinyatakan tidak bisa mengikuti ujian di semester ({{ $semester }}).</li>
                            @endif
                        </ol>
                    </div>
                @else
                    <p>
                        Maka saya dengan sadar atas kesalahan tersebut dan siap&nbsp; menerima sanksi dari sekolah berupa
                        <b>{{ $sanksi }}</b> di semester ({{ $semester }}).
                    </p>
                @endif
                <p>Surat pernyataan ini saya buat dengan penuh kesadaran tanpa paksaan dari pihak manapun.</p>
            </div>

            @if ($lv === 1)
            <div class="ttd">
                {{-- Wali Kelas (kiri) sebaris dengan pembuat pernyataan (kanan) --}}
                <div class="sp" style="height:11px"></div>
                <div class="cols">
                    <div style="padding-top:16pt">Wali Kelas</div>
                    <div>{{ $kota }}, {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}<br>Yang Membuat Pernyataan</div>
                </div>
                <div class="sp" style="height:80px"></div>
                <div class="cols">
                    <div><span class="name">{{ $ttdWali }}</span></div>
                    <div><div class="dots" style="width:195.5px">{!! $dots(195.5) !!}</div></div>
                </div>

                {{-- Waka Kesiswaan & BK --}}
                <div class="sp" style="height:8px"></div>
                <div class="cols">
                    <div>WAKA. Kesiswaan</div>
                    <div>Bimbingan Konseling</div>
                </div>
                <div class="sp" style="height:53px"></div>
                <div class="cols">
                    <div><span class="name">{{ $ttdKesiswaan }}</span></div>
                    <div><span class="name">{{ $ttdBk }}</span></div>
                </div>
            </div>
            @elseif ($lv === 2)
            <div class="ttd">
                {{-- Pembuat pernyataan --}}
                <div class="sp" style="height:11px"></div>
                <div class="ttd-right">
                    <em>{{ $kota }}, {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}</em><br>
                    Yang Membuat Pernyataan
                </div>
                <div class="sp" style="height:70px"></div>
                <div class="ttd-right"><div class="dots" style="margin:0 0 0 -6px;width:195.5px">{!! $dots(195.5) !!}</div></div>

                {{-- Orang tua & wali kelas --}}
                <div class="sp" style="height:10px"></div>
                <div class="cols">
                    <div>Orang Tua/Wali Siswa</div>
                    <div>Wali Kelas</div>
                </div>
                <div class="sp" style="height:50px"></div>
                <div class="cols">
                    <div><span class="name">{{ $ttdOrtu }}</span></div>
                    <div><span class="name">{{ $ttdWali }}</span></div>
                </div>

                {{-- Waka Kesiswaan & BK --}}
                <div class="sp" style="height:10px"></div>
                <div class="cols">
                    <div>WAKA. Kesiswaan</div>
                    <div>Bimbingan Konseling</div>
                </div>
                <div class="sp" style="height:50px"></div>
                <div class="cols">
                    <div><span class="name">{{ $ttdKesiswaan }}</span></div>
                    <div><span class="name">{{ $ttdBk }}</span></div>
                </div>

                {{-- Kepala sekolah --}}
                <div class="center" style="line-height:13.5pt;margin-top:6px">
                    Mengetahui dan Menyetujui,<br>
                    Kepala Sekolah
                </div>
                <div class="sp" style="height:50px"></div>
                <div class="center"><span class="name">{{ $ttdKepsek }}</span></div>
            </div>
            @else
            <div class="ttd">
                {{-- Pembuat pernyataan --}}
                <div class="sp" style="height:11px"></div>
                <div class="ttd-right">
                    <em>{{ $kota }}, {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}</em><br>
                    Yang Membuat Pernyataan
                </div>
                <div class="sp" style="height:80px"></div>
                <div class="ttd-right"><div class="dots" style="margin:0 0 0 -6px;width:195.5px"><svg width="195.5" height="6" viewBox="0 0 195.5 6" style="display:block;overflow:hidden"><line x1="1.5" y1="1.5" x2="195.5" y2="1.5" stroke="#000" stroke-width="3" stroke-linecap="round" stroke-dasharray="0 5.15"/><line x1="0" y1="5.5" x2="195.5" y2="5.5" stroke="#000" stroke-width="1"/></svg></div></div>

                {{-- Orang tua & wali kelas --}}
                <div class="sp" style="height:20px"></div>
                <div class="cols">
                    <div>Orang Tua/Wali Siswa</div>
                    <div>Wali Kelas</div>
                </div>
                <div class="sp" style="height:65px"></div>
                <div class="cols">
                    <div><span class="name">{{ $ttdOrtu }}</span></div>
                    <div><span class="name">{{ $ttdWali }}</span></div>
                </div>

                {{-- Waka Kesiswaan & BK --}}
                <div class="sp" style="height:14px"></div>
                <div class="cols">
                    <div>WAKA. Kesiswaan</div>
                    <div>Bimbingan Konseling</div>
                </div>
                <div class="sp" style="height:53px"></div>
                <div class="cols">
                    <div><span class="name">{{ $ttdKesiswaan }}</span></div>
                    <div><span class="name">{{ $ttdBk }}</span></div>
                </div>

                {{-- Kepala sekolah --}}
                <div class="center" style="line-height:13.5pt;margin-top:0">
                    Mengetahui dan Menyetujui,<br>
                    Kepala Sekolah
                </div>
                <div class="sp" style="height:68px"></div>
                <div class="center"><span class="name">{{ $ttdKepsek }}</span></div>
            </div>
            @endif
        </div>

        <div class="doc-line"></div>
        <div class="doc-code">| {{ $kodeForm }}</div>
    </div>
</body>
</html>