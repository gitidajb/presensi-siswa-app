@php
    use Carbon\Carbon;
    Carbon::setLocale('id');

    $school   = $s['school_institution'] ?? [];
    $class    = $s['class'] ?? [];
    $wali     = $class['homeroom_teacher']['name'] ?? null;
    $sum      = $s['summary'] ?? [];
    $att      = $s['attendance'] ?? [];
    $enr      = collect($s['enrollments'] ?? [])->firstWhere('is_current', true) ?? collect($s['enrollments'] ?? [])->first();
    $tahun    = $enr['academic_year']['name'] ?? null;
    $ttl      = trim(($s['birth_place'] ?? '') . (isset($s['birth_date']) && $s['birth_date'] ? ', ' . Carbon::parse($s['birth_date'])->translatedFormat('d F Y') : ''), ', ');
    $counted  = collect($s['violations'] ?? [])->where('counted', true);
    $grade    = $sum['grade'] ?? ['label' => '-', 'grade' => '-'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Rekomendasi - {{ $s['name'] ?? '' }}</title>
    <style>
        @page { size: A4; margin: 22mm 20mm; }
        * { box-sizing: border-box; }
        body { font-family: "Times New Roman", serif; font-size: 12.5pt; color: #111; line-height: 1.55; margin: 0; padding: 24px; }
        .sheet { max-width: 780px; margin: 0 auto; }
        .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 10px; margin-bottom: 18px; }
        .kop h1 { font-size: 16pt; margin: 0; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 10.5pt; }
        h2 { text-align: center; font-size: 14pt; text-decoration: underline; margin: 18px 0 2px; text-transform: uppercase; }
        .no { text-align: center; margin-bottom: 18px; font-size: 11pt; }
        table.id td { padding: 1px 6px 1px 0; vertical-align: top; }
        table.id td:first-child { width: 170px; }
        table.list { width: 100%; border-collapse: collapse; margin: 8px 0 12px; font-size: 11.5pt; }
        table.list th, table.list td { border: 1px solid #111; padding: 4px 8px; text-align: left; }
        table.list th { background: #eee; }
        .ttd { margin-top: 36px; display: flex; justify-content: space-between; gap: 20px; }
        .ttd div { width: 45%; text-align: center; }
        .ttd .space { height: 72px; }
        .noprint { position: fixed; top: 12px; right: 12px; }
        .noprint button { padding: 8px 16px; font-size: 13px; cursor: pointer; }
        @media print { .noprint { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="noprint"><button onclick="window.print()">Cetak</button></div>
<div class="sheet">
    <div class="kop">
        <h1>{{ $school['institution_name'] ?? 'Sekolah' }}</h1>
        @if(!empty($school['slogan']))<p>{{ $school['slogan'] }}</p>@endif
        <p>
            @if(!empty($school['phone_number']))Telp. {{ $school['phone_number'] }}@endif
            @if(!empty($school['email'])) &middot; {{ $school['email'] }}@endif
        </p>
    </div>

    <h2>Surat Rekomendasi</h2>
    <div class="no">Nomor: ......... / ......... / {{ now()->format('Y') }}</div>

    <p>Yang bertanda tangan di bawah ini, Kepala {{ $school['institution_name'] ?? 'Sekolah' }}, menerangkan bahwa:</p>
    <table class="id">
        <tr><td>Nama</td><td>: <strong>{{ $s['name'] ?? '-' }}</strong></td></tr>
        <tr><td>NISN / NIS</td><td>: {{ $s['nisn'] ?? '-' }} / {{ $s['nipd'] ?? '-' }}</td></tr>
        <tr><td>Tempat, Tanggal Lahir</td><td>: {{ $ttl ?: '-' }}</td></tr>
        <tr><td>Kelas</td><td>: {{ $class['name'] ?? ($s['current_classroom'] ?? '-') }}</td></tr>
        @if($tahun)<tr><td>Tahun Ajaran</td><td>: {{ $tahun }}</td></tr>@endif
        <tr><td>Status</td><td>: {{ $s['status'] ?? '-' }}</td></tr>
    </table>

    <p>
        Berdasarkan catatan sekolah, siswa tersebut memiliki rekam kedisiplinan dengan predikat
        <strong>{{ $grade['label'] }} (Grade {{ $grade['grade'] }})</strong>, dengan perolehan
        <strong>{{ $sum['reward_points'] ?? 0 }}</strong> poin prestasi dan
        <strong>{{ $sum['violation_points'] ?? 0 }}</strong> poin pelanggaran
        (net skor <strong>{{ ($sum['net'] ?? 0) > 0 ? '+' : '' }}{{ $sum['net'] ?? 0 }}</strong> poin).
        @if(($att['percent'] ?? null) !== null)
            Tingkat kehadiran kumulatif tercatat <strong>{{ $att['percent'] }}%</strong>
            (hadir {{ $att['present'] }} dari {{ $att['total'] }} hari).
        @endif
    </p>

    <p>
        Pelanggaran yang tercatat dan telah diproses: <strong>{{ $counted->count() }}</strong> catatan.
        @if(!empty($sum['active_sp_level']))
            Siswa pernah menerima Surat Peringatan tingkat <strong>SP{{ $sum['active_sp_level'] }}</strong>.
        @else
            Siswa tidak sedang menerima Surat Peringatan.
        @endif
    </p>

    <p>Demikian surat rekomendasi ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

    <div class="ttd">
        <div>
            Mengetahui,<br>Wali Kelas
            <div class="space"></div>
            <strong><u>{{ $wali ?? '.........................' }}</u></strong>
        </div>
        <div>
            {{ now()->translatedFormat('d F Y') }}<br>Kepala Sekolah
            <div class="space"></div>
            <strong><u>{{ $school['principal_name'] ?? '.........................' }}</u></strong>
        </div>
    </div>
</div>
</body>
</html>