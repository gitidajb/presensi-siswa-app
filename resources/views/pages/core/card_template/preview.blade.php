<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Siswa</title>

    {{-- Load Fonts: ditanam sebagai data URI karena Browsershot::html() tidak bisa membaca path filesystem sebagai URL font --}}
    @foreach ($fonts as $item)
        @php
            $fontPath = storage_path('app/public/' . $item->file_path);
            $fontExt = strtolower(pathinfo($fontPath, PATHINFO_EXTENSION));
            $fontFormats = ['ttf' => 'truetype', 'otf' => 'opentype', 'woff' => 'woff', 'woff2' => 'woff2'];
            $fontMimes = ['ttf' => 'font/ttf', 'otf' => 'font/otf', 'woff' => 'font/woff', 'woff2' => 'font/woff2'];
        @endphp
        @if (file_exists($fontPath))
            <style>
                @font-face {
                    font-family: '{{ $item->font_family }}';
                    font-style: normal;
                    font-weight: normal;
                    src: url('data:{{ $fontMimes[$fontExt] ?? 'font/ttf' }};base64,{{ base64_encode(file_get_contents($fontPath)) }}') format('{{ $fontFormats[$fontExt] ?? 'truetype' }}');
                }
            </style>
        @endif
    @endforeach

    <style>

        /* ====================================
           SAMAKAN DASAR RENDER DENGAN EDITOR
           (editor memakai Tailwind preflight:
            box-sizing border-box, line-height 1.5, font sans-serif)
        ==================================== */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, 'Liberation Sans', Helvetica, sans-serif;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ====================================
           A4 TANPA CELAH
        ==================================== */
        @page {
            size: A4;
            margin: 0; /* tidak boleh ada margin */
        }

        html, body {
            width: 210mm;
            min-height: 297mm;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden;
        }
        body {
            padding: 1mm;
        }

        /* ====================================
           PAGE BREAK OTOMATIS
        ==================================== */
        .page-break {
            break-after: page;
            page-break-after: always;
            height: 0;
            margin: 0;
            padding: 0;
            border: none;
        }

        /* ====================================
           KARTU TANPA CELAH
        ==================================== */
        :root{
            --card-scale: 1;
            --card-width-mm: 85.6mm;
            --card-height-mm: 53.98mm;
            --card-radius-mm: 3.2mm;
            --card-padding-mm: 3mm;
            --card-bg: linear-gradient(180deg, #ffffff 0%, #f6f8fb 100%);
            --card-border: .1px solid rgb(183, 183, 183);
            --card-shadow: 0 6px 18px rgba(20,30,50,0.08);
        }

        #preview-wrapper {
            display: grid;
            grid-template-columns: repeat(2, var(--card-width-mm)); /* 2 kolom rapat */
            grid-auto-rows: auto;      /* tinggi baris mengikuti kartu (landscape maupun portrait) */
            align-items: start;
            justify-items: start;
            gap: 2px; /* TANPA CELAH */
            width: 100%;
            margin: 0;
            padding: 0;
        }

        /* Kartu: ukuran asli ada di inline style (orientasi), ini hanya nilai bawaan */
        #preview-edit-card-template-front,
        #preview-edit-card-template-back {
            width: var(--card-width-mm);
            height: var(--card-height-mm);
            border: var(--card-border);
            border-radius: var(--card-radius-mm);
            padding: var(--card-padding-mm);
            background-size: cover;
            background-position: center;
            overflow: hidden;
            position: relative;
        }

        /* Aturan komponen disamakan dengan editor (styles.blade.php) */
        .draggable {
            position: absolute;
            min-width: 50px;
            min-height: 20px;
            box-sizing: border-box;
        }

        /* Sisa elemen editor yang mungkin ikut tersimpan di HTML template */
        .draggable.active {
            color: inherit;
        }

        .draggable .resize-handle {
            display: none !important;
        }

    </style>
</head>
<body>

    <div id="preview-wrapper">
        @foreach ($renderStudentCard as $item)
            {!! $item['front'] !!}
            {!! $item['back'] !!}
        @endforeach
    </div>

</body>
</html>