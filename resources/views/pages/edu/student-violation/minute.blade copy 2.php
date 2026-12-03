@php
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $at    = \Carbon\Carbon::parse($m->session_at);
    $school = optional(lembaga())->name;
    $v = $m->violation;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara {{ $m->document_number }}</title>
    <style>
        @page { size: A4; margin: 20mm; }
        * { box-sizing: border-box; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; line-height: 1.5; margin: 0; padding: 24px; background: #f1f5f9; }
        .page { max-width: 800px; margin: 0 auto; background: #fff; padding: 40px 48px; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .head { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        .head h1 { font-size: 15pt; margin: 0; text-transform: uppercase; }
        .title { text-align: center; margin-bottom: 16px; }
        .title h2 { font-size: 13pt; margin: 0; text-decoration: underline; text-transform: uppercase; }
        .title div { font-size: 11pt; }
        table.info td { vertical-align: top; padding: 1px 0; }
        table.info td:first-child { width: 170px; }
        table.info td:nth-child(2) { width: 14px; }
        .block { margin-top: 14px; }
        .block h3 { font-size: 12pt; margin: 0 0 4px; }
        .block p { margin: 0; white-space: pre-line; text-align: justify; }
        .sign { display: flex; justify-content: space-between; margin-top: 36px; text-align: center; }
        .sign div { width: 32%; }
        .sign .space { height: 70px; }
        .toolbar { max-width: 800px; margin: 0 auto 12px; text-align: right; }
        .toolbar button { padding: 8px 18px; font-size: 14px; border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .page { box-shadow: none; padding: 0; max-width: none; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>

    <div class="page">
        <div class="head">
            <h1>{{ $school ?? 'Sekolah' }}</h1>
        </div>

        <div class="title">
            <h2>Berita Acara Pembinaan Siswa</h2>
            <div>Nomor: {{ $m->document_number }}</div>
        </div>

        <p style="text-align:justify">
            Pada hari {{ $hari[$at->dayOfWeek] }}, tanggal {{ $at->day }} {{ $bulan[$at->month] }} {{ $at->year }}, pukul {{ $at->format('H.i') }} WIB,
            telah dilaksanakan pembinaan terhadap siswa dengan data sebagai berikut:
        </p>

        <table class="info">
            <tr><td>Nama</td><td>:</td><td>{{ optional($m->student)->name }}</td></tr>
            <tr><td>NISN</td><td>:</td><td>{{ optional($m->student)->nisn ?? '-' }}</td></tr>
            @if($v)
            <tr><td>Jenis Pelanggaran</td><td>:</td><td>{{ optional($v->category)->name }}</td></tr>
            <tr><td>Poin Pelanggaran</td><td>:</td><td>{{ optional($v->category)->point }}</td></tr>
            <tr><td>Waktu Kejadian</td><td>:</td><td>{{ \Carbon\Carbon::parse($v->occurred_at)->format('d/m/Y H:i') }}</td></tr>
            @endif
        </table>

        <div class="block"><h3>1. Uraian Masalah</h3><p>{{ $m->problem_description ?: '-' }}</p></div>
        <div class="block"><h3>2. Hasil Pembinaan</h3><p>{{ $m->counseling_result ?: '-' }}</p></div>
        <div class="block"><h3>3. Kesepakatan / Tindak Lanjut</h3><p>{{ $m->action_agreement ?: '-' }}</p></div>

        <p class="block" style="text-align:justify">
            Demikian berita acara ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya.
        </p>

        <div class="sign">
            <div>Siswa<div class="space"></div>( {{ optional($m->student)->name }} )</div>
            <div>Orang Tua / Wali<div class="space"></div>( ............................ )</div>
            <div>Guru BK / Wali Kelas<div class="space"></div>( ............................ )</div>
        </div>
    </div>
</body>
</html>
