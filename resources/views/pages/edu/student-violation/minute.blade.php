@php
    // Isi dokumen dibaca dari JSON snapshot ($m->snapshot) yang dibekukan saat berita acara dibuat
    // (StudentCounselingMinuteServices::buildSnapshot), sehingga hasil cetak tidak berubah walau data siswa/pelanggaran berubah.
    // Berita acara lama tanpa snapshot dibekukan otomatis oleh controller saat pertama kali dicetak.
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tgl   = fn ($d) => $d ? \Carbon\Carbon::parse($d)->day . ' ' . $bulan[\Carbon\Carbon::parse($d)->month] . ' ' . \Carbon\Carbon::parse($d)->year : '';

    $s = (new \App\Services\Edu\StudentCounselingMinuteServices())->decodeSnapshot($m->snapshot) ?? [];

    $nomor    = data_get($s, 'minute.number') ?? $m->document_number;
    $sesi     = data_get($s, 'minute.session_at') ?? $m->session_at;
    $kota     = data_get($s, 'minute.city', 'Pamekasan');
    $statusBA = data_get($s, 'minute.status') ?? $m->status;

    $nama      = data_get($s, 'student.name');
    $alamat    = data_get($s, 'student.address');
    $kelas     = data_get($s, 'student.class');
    $program   = data_get($s, 'student.major_code') ?: data_get($s, 'student.program'); // jurusan; snapshot lama hanya punya program
    $kamar     = data_get($s, 'student.dormitory');
    $ortu      = data_get($s, 'student.parent_name');

    $pelanggaran = data_get($s, 'violation');
    $kejadian    = data_get($pelanggaran, 'occurred_at') ?? $sesi;
    $gejala      = data_get($pelanggaran, 'category');
    if ($gejala && filled(data_get($pelanggaran, 'point'))) { $gejala .= ' (' . data_get($pelanggaran, 'point') . ' poin)'; }

    $uraian  = data_get($s, 'content.problem');
    $hasil   = data_get($s, 'content.result');
    $rencana = data_get($s, 'content.agreement');

    $konselor = data_get($s, 'signatories.counselor') ?: null;
    $mengetahui = data_get($s, 'signatories.acknowledger') ?: data_get($s, 'signatories.principal') ?: null; // false dari snapshot lama dianggap kosong

    // [X] / [ ]
    $cek = fn ($on) => $on ? '[X]' : '[ ]';
    $statusAkhir = [
        'selesai'  => $statusBA === 'completed',
        'monitor'  => $statusBA === 'in_progress',
        'referral' => $statusBA === 'escalated',
        'ortu'     => false,
    ];

    $titik = '(' . str_repeat('.', 44) . ')';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Layanan Konseling {{ $nomor }}</title>
    <style>
        /* Kertas Letter 8.5 x 11 in, margin 1 in (sesuai contoh Laporan Layanan Konseling & Catatan Kasus Murid) */
        @page { size: 8.5in 11in; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { font-family: Arial, "Liberation Sans", Helvetica, sans-serif; font-size: 10pt; color: #000; line-height: 1.25; padding: 24px; background: #f1f5f9; }
        p { margin: 0; }

        .sheet { position: relative; width: 8.5in; min-height: 10.98in; margin: 0 auto 24px; padding: 1in; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.12); break-after: page; page-break-after: always; }
        .sheet:last-of-type { break-after: auto; page-break-after: auto; margin-bottom: 0; }

        .kop img { display: block; width: 100%; }
        .title { margin: 26pt 0 0; text-align: center; font-size: 14.3pt; font-weight: bold; color: #1b5e20; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 10pt; font-style: italic; color: #b71c1c; }
        .sec { margin: 16pt 0 0; font-size: 11pt; font-weight: bold; color: #1b5e20; text-transform: uppercase; }
        .sec.first { margin-top: 13pt; }

        /* I. data identitas: label | : garis isian */
        .idrow { display: flex; height: 68pt; }
        .idrow .lbl { width: 240pt; padding: 0 0 0 5pt; font-weight: bold; }
        .idrow .val { flex: 1; display: flex; align-items: flex-start; }
        .idrow .colon { width: 10pt; flex: none; }
        .line { flex: 1; min-height: 14pt; border-bottom: 1px solid #000; padding-bottom: 1pt; word-break: break-word; }
        .idrow .sep { padding: 0 4pt; }
        .idrows { margin-top: 12pt; }

        /* II & IV: tabel 2 kolom */
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.box { margin-top: 11pt; }
        table.box td { border: 1px solid #000; vertical-align: top; padding: 6pt 6pt 4pt; font-size: 10pt; }
        table.box td.lbl { width: 50%; font-weight: bold; }
        .fill { display: inline-block; min-width: 1.9in; border-bottom: 1px solid #000; padding: 0 2pt; }
        .multi { white-space: pre-line; word-break: break-word; text-align: justify; }
        .ck span { margin-right: 12pt; }
        .ck .row { display: block; margin: 0; }
        .lainnya { margin-top: 1pt; border-bottom: 1px solid #000; padding-bottom: 1pt; }

        /* III: tabel tahapan konseling */
        .note { margin: 12pt 0 0; font-style: italic; }
        table.steps { margin-top: 11pt; }
        table.steps th { background: #1b5e20; color: #fff; border: 1px solid #000; height: 50pt; padding: 6pt 4pt; text-align: center; font-weight: bold; vertical-align: top; }
        table.steps td { border: 1px solid #000; height: 75pt; padding: 6pt 6pt 4pt; vertical-align: top; font-size: 10pt; word-break: break-word; }
        table.steps td.no { text-align: center; }
        table.steps.cont { margin-top: 0; }

        /* tanda tangan */
        .sign { display: flex; margin-top: 54pt; font-family: "Times New Roman", "Liberation Serif", serif; font-size: 10pt; text-align: center; }
        .sign > div { width: 100% }
        .sign .hd { height: 26pt; display: flex; align-items: center; justify-content: center; }
        /* .sign > div:nth-child(2) { margin-left: 16pt; flex-basis: 126pt; }
        .sign > div:nth-child(3) { margin-left: 40pt; flex-basis: 136pt; } */
        .sign .space { height: 76pt; }
        .sign .name { overflow-wrap: anywhere; }

        .toolbar { max-width: 8.5in; margin: 0 auto 12px; text-align: right; }
        .toolbar button { padding: 8px 18px; font-size: 14px; border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; cursor: pointer; }

        @media print {
            body { background: #fff; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .sheet { margin: 0; box-shadow: none; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>

    {{-- ================= HALAMAN 1 ================= --}}
    <div class="sheet">
        <div class="kop">
            <img src="{{ asset('assets/img/kop.jpeg') }}" alt="Kop Surat">
        </div>

        <div class="title">LAPORAN LAYANAN KONSELING &amp; CATATAN KASUS MURID</div>
        <div class="subtitle">KASUS: RAHASIA / INTERNAL</div>

        <div class="sec">I. DATA IDENTITAS MURID</div>

        <div class="idrows">
            <div class="idrow"><div class="lbl">Nama Lengkap Murid</div><div class="val"><span class="colon">:</span><div class="line">{{ $nama }}</div></div></div>
            <div class="idrow"><div class="lbl">Alamat lengkap murid</div><div class="val"><span class="colon">:</span><div class="line">{{ $alamat }}</div></div></div>
            <div class="idrow"><div class="lbl">Kelas / Kompetensi Keahlian</div><div class="val"><span class="colon">:</span><div class="line" style="flex:0 0 1.4in">{{ $kelas }}</div><span class="sep">/</span><div class="line">{{ $program }}</div></div></div>
            <div class="idrow"><div class="lbl">Kamar / Wilayah Pesantren</div><div class="val"><span class="colon">:</span><div class="line">{{ $kamar }}</div></div></div>
            <div class="idrow"><div class="lbl">Nama Orang Tua / Wali Asuh</div><div class="val"><span class="colon">:</span><div class="line">{{ $ortu }}</div></div></div>
            <div class="idrow"><div class="lbl">Guru BK / Konselor Pendamping</div><div class="val"><span class="colon">:</span><div class="line">{{ $konselor }}</div></div></div>
        </div>
    </div>

    {{-- ================= HALAMAN 2 ================= --}}
    <div class="sheet">
        <div class="sec first">II. DESKRIPSI KASUS / MASALAH</div>

        <table class="box">
            <tr style="height:58pt">
                <td class="lbl">Tanggal Temuan/Laporan</td>
                <td>
                    : <span class="fill">{{ $tgl($kejadian) }}</span>
                    <div style="margin-top:12pt">Waktu: <span class="fill" style="min-width:.85in;text-align:center">{{ $kejadian ? \Carbon\Carbon::parse($kejadian)->format('H.i') : '' }}</span> WIB</div>
                </td>
            </tr>
            <tr style="height:112pt">
                <td class="lbl">Kategori Masalah</td>
                <td class="ck">
                    <span>{{ $cek(false) }} Kedisiplinan Sekolah</span><span>{{ $cek((bool) $pelanggaran) }} Pelanggaran Aturan sekolah</span><br>
                    <span>{{ $cek(false) }} Akademik/Kejuruan</span><span>{{ $cek(false) }} Pribadi / Sosial / Mental</span>
                    <div class="lainnya">{{ $cek(false) }} Lainnya:</div>
                </td>
            </tr>
            <tr style="height:95pt">
                <td class="lbl">Gejala / Perilaku yang Teramati</td>
                <td class="multi">{{ $gejala }}</td>
            </tr>
            <tr style="height:124pt">
                <td class="lbl">Kronologi / Uraian Masalah</td>
                <td class="multi">{{ $uraian }}</td>
            </tr>
        </table>

        <div class="sec" style="margin-top:14pt">III. PROSES LAYANAN PENDAMPINGAN DAN KONSELING</div>
        <div class="note">Catatan tahapan konseling yang telah dilaksanakan:</div>

        <table class="steps">
            <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Hasil Wawancara / Konseling</th>
                <th>Rencana Tindak Lanjut</th>
            </tr>
            <tr>
                <td class="no">1</td>
                <td>{{ $sesi ? \Carbon\Carbon::parse($sesi)->format('d/m/Y') : '' }}</td>
                <td class="multi" style="text-align:left">{{ $hasil }}</td>
                <td class="multi" style="text-align:left">{{ $rencana }}</td>
            </tr>
        </table>
    </div>

    {{-- ================= HALAMAN 3 ================= --}}
    <div class="sheet">
        <table class="steps cont">
            <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
            <tr><td class="no">2</td><td></td><td></td><td></td></tr>
            <tr><td class="no">3</td><td></td><td></td><td></td></tr>
        </table>

        <div class="sec" style="margin-top:15pt">IV. KESIMPULAN AKHIR &amp; REKOMENDASI</div>

        <table class="box">
            <tr style="height:86pt">
                <td class="lbl">Status Akhir Kasus</td>
                <td class="ck">
                    <span class="row">{{ $cek($statusAkhir['selesai']) }} Selesai / Teratasi</span>
                    <span class="row">{{ $cek($statusAkhir['monitor']) }} Pemantauan Berkala (Monitoring)</span>
                    <span class="row">{{ $cek($statusAkhir['referral']) }} Alih Tangan Kasus (Referral) ke Pengurus Pusat / sekolah</span>
                    <span class="row">{{ $cek($statusAkhir['ortu']) }} Pemanggilan Orang Tua / Wali</span>
                </td>
            </tr>
            <tr style="height:88pt">
                <td class="lbl">Rekomendasi / Solusi Jangka Panjang</td>
                <td></td>
            </tr>
        </table>

        <div class="sign">
            <div><div class="hd"><span>Murid yang bersangkutan</span></div><div class="space"></div><span class="name">{{ filled($nama) ? '( ' . $nama . ' )' : $titik }}</span></div>
            <div><div class="hd"><span>Mengetahui,<br>Kepala Sekolah / Wali Kelas</span></div><div class="space"></div><span class="name">{{ filled($mengetahui) ? '( ' . $mengetahui . ' )' : $titik }}</span></div>
            <div><div class="hd"><span>{{ $kota }}, {{ $tgl($sesi) ?: '_______________ 2026' }}<br>Guru BK / Konselor,</span></div><div class="space"></div><span class="name">{{ filled($konselor) ? '( ' . $konselor . ' )' : $titik }}</span></div>
        </div>
    </div>
</body>
</html>