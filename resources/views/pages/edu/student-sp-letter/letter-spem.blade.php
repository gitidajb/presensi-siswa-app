@php
    // SPEM (Surat Pemanggilan Wali) = surat pendamping SP II (level 2) dan SKET (level 4).
    // Wording & desain mengikuti file SURAT_PEMANGGILAN_WALI_SISWA.docx (F.9-0.1-2019).
    // Kop dan kertas F4 sama dengan letter.blade.php / letter-sket.blade.php.
    // Isi dibaca dari JSON snapshot ($m->snapshot) yang dibekukan saat draf dibuat; nomor SPEM ada di $m->summons_number.
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    $s = json_decode((string) $m->snapshot, true);
    if (is_string($s)) { $s = json_decode($s, true); }
    $frozen = is_array($s) && ($s['version'] ?? null) === 1;
    $s = $frozen ? $s : [];

    // Data SPEM ada di object snapshot.spem (number, issued_at, meeting_date, meeting_day, meeting_time, place).
    // Surat lama masih bisa memakai snapshot.summons.*, dipakai sebagai cadangan.
    $nomor = $m->summons_number ?: (data_get($s, 'spem.number') ?: data_get($s, 'summons.number'));
    $at    = \Carbon\Carbon::parse($m->summons_issued_at ?? data_get($s, 'spem.issued_at') ?? data_get($s, 'summons.issued_at') ?? data_get($s, 'letter.issued_at') ?? $m->issued_at ?? $m->created_at);
    $kota  = data_get($s, 'letter.city', 'Pamekasan');

    // Nama siswa (dicetak pada baris di bawah "Orang Tua/Wali Siswa Dari :")
    $nama = data_get($s, 'student.name');

    // Jadwal dari snapshot.spem (diisi di popup terbit). Bila belum ada, Hari/Tanggal dikosongkan untuk diisi tangan.
    $meeting = data_get($s, 'spem.meeting_date') ?: data_get($s, 'summons.meeting_at');
    $meeting = $meeting ? \Carbon\Carbon::parse($meeting) : null;
    $pukul   = (data_get($s, 'spem.meeting_time') ?: '07:30') . 'WIB';
    $tempat  = data_get($s, 'spem.place') ?: (data_get($s, 'summons.place') ?: 'SMKS Mambaul Ulum Bata-Bata');

    $ttdKesiswaan = data_get($s, 'signatories.student_affairs') ?: 'M.HASANUDIN MAULIDI, M.Pd';
    $ttdBk        = data_get($s, 'signatories.counselor') ?: 'ABD. SYUKUR, S.E';
    $ttdKepsek    = data_get($s, 'signatories.principal') ?: 'MUNIRIYANTO, S.Pd.I, M.Psi.';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pemanggilan Wali {{ $nomor ?: '(Draf)' }}</title>
    <style>
        /* Kertas F4 / Folio 215 x 330 mm. Margin kiri 25 mm, kanan 20 mm (seperti docx) */
        @page { size: 215mm 330mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { font-family: "Times New Roman", "Liberation Serif", serif; font-size: 12pt; color: #000; line-height: 14pt; padding: 24px; background: #f1f5f9; }

        .page { position: relative; width: 215mm; height: 330mm; margin: 0 auto; background: #fff; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .kop { padding: 1.3mm 1mm 0; }
        .kop img { display: block; width: 100%; }
        .body { padding: 0 20mm 0 25mm; }
        p { margin: 0; }
        .gap { margin-top: 14pt; }            /* satu baris kosong */
        .ind { margin-left: 27.5mm; }          /* isi surat menjorok dari blok Nomor */
        .justify { text-align: justify; }

        /* Nomor / Lampiran / Perihal (rata margin kiri, titik dua sejajar) */
        table.head { border-collapse: collapse; }
        table.head td { padding: 0; vertical-align: top; }
        table.head td:nth-child(1) { width: 25.3mm; }
        table.head td:nth-child(2) { width: 2mm; }

        /* Hari / Tanggal / Pukul / Tempat */
        table.info { border-collapse: collapse; }
        table.info td { padding: 0; vertical-align: top; }
        table.info td:nth-child(1) { width: 23mm; }
        table.info td:nth-child(2) { width: 2mm; }

        /* tanda tangan (tabel 2 kolom tanpa garis, seperti di docx) */
        table.ttd { width: 140mm; border-collapse: collapse; margin-top: 14pt; table-layout: fixed; }
        table.ttd td { padding: 0; vertical-align: top; text-align: center; }
        table.ttd td:nth-child(1) { width: 63mm; }
        table.ttd td:nth-child(2) { width: 77mm; }
        .name { font-weight: 700; text-decoration: underline; }
        .sp { display: block; height: 15mm; }

        .footer-code { position: absolute; left: 25mm; bottom: 10mm; font-size: 10pt; }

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
            <table class="head" style="margin-top:6mm">
                <tr><td>Nomor</td><td>:</td><td>{{ $nomor ?: '......................................' }}</td></tr>
                <tr><td>Lampiran</td><td>:</td><td>1 lembar</td></tr>
                <tr><td>Perihal</td><td>:</td><td><b>Surat Pemanggilan Orang Tua/Wali Siswa</b></td></tr>
            </table>

            <div class="ind gap">
                <p>Yang Terhormat</p>
                <p>Orang Tua/Wali Siswa&nbsp; Dari :</p>
                <p class="gap"><b>{{ $nama ?: '…………………..' }}</b></p>
                <p>di-</p>
                <p style="padding-left:10.5mm">Tempat</p>
            </div>

            <div class="ind justify">
                <p class="gap"><b>Assalamu’alaikum Warahmatullahi Wabarakatuh</b></p>
                <p>
                    Salam silaturrahmi kami sampaikan. Semoga Bapak/Ibu/Wali Siswa senantiasa berada dalam
                    lindungan cahaya Ilahi Rabbi. Aamiin Ya Rabbal ‘Alamin.
                </p>

                <p class="gap">
                    Dalam rangka menjalin komunikasi yang baik antara pihak sekolah dengan orang tua/wali siswa,
                    serta demi kelancaran proses belajar mengajar dan kesinambungan pendidikan peserta didik antara
                    lingkungan sekolah dan keluarga, maka dengan ini kami mengundang Bapak/Ibu untuk hadir pada:
                </p>
            </div>

            <table class="info ind gap" style="margin-left:27.5mm">
                <tr><td>Hari</td><td>:</td><td>{{ $meeting ? $hari[$meeting->dayOfWeek] : '' }}</td></tr>
                <tr><td>Tanggal</td><td>:</td><td>{{ $meeting ? $meeting->day . ' ' . $bulan[$meeting->month] . ' ' . $meeting->year : '' }}</td></tr>
                <tr><td>Pukul</td><td>:</td><td>{{ $pukul }}</td></tr>
                <tr><td>Tempat</td><td>:</td><td>{{ $tempat }}</td></tr>
            </table>

            <div class="ind justify">
                <p class="gap">
                    Mengingat pentingnya hal tersebut, kami sangat mengharapkan kehadiran Bapak/Ibu tepat waktu
                    sesuai jadwal yang telah ditentukan.
                </p>

                <p class="gap">
                    Demikian surat undangan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.
                </p>
                <p><b>Wassalamu’alaikum Warahmatullahi Wabarakatuh</b></p>
            </div>

            <table class="ttd" style="margin-left:27.5mm">
                <tr>
                    <td>
                        <br>
                        WAKA. Kesiswaan
                        <span class="sp"></span>
                        <span class="name">{{ $ttdKesiswaan }}</span>
                    </td>
                    <td>
                        {{ $kota }}, {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}<br>
                        Kor. Bimbingan Konseling
                        <span class="sp"></span>
                        <span class="name">{{ $ttdBk }}</span>
                    </td>
                </tr>
                <tr>
                    <td style="padding-top:14pt">
                        Mengetahui,<br>
                        Kepala Sekolah
                        <span class="sp"></span>
                        <span class="name">{{ $ttdKepsek }}</span>
                    </td>
                    <td></td>
                </tr>
            </table>
        </div>

        <div class="footer-code">F.9-0.1-2019</div>
    </div>
</body>
</html>