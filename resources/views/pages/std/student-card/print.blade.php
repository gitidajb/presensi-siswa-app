<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Siswa</title>

    @php
        // Semua angka layout dihitung di StudentCardServices::calculateLayout()
        $paperW = $paper_size['width'];
        $paperH = $paper_size['height'];
        $cellW  = $layout['cell_w'];
        $cellH  = $layout['cell_h'];
        $pages  = array_chunk($cards, $layout['per_page']);
    @endphp

    <style>
        {{-- Font ditanam base64 (lihat StudentCardServices::fontFaceCss) --}}
        {!! $fontCss !!}

        /* ====================================
           SAMAKAN DASAR RENDER DENGAN EDITOR & PREVIEW
           (Tailwind preflight: border-box, line-height 1.5, Arial)
        ==================================== */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, 'Liberation Sans', Helvetica, sans-serif;
            line-height: 1.5;
        }

        html, body {
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        @page {
            size: {{ $paperW }}mm {{ $paperH }}mm;
            margin: 0;
        }

        /* Satu .page = satu lembar kertas. Tinggi dikurangi sedikit ($layout['trim'], 0,5mm
           untuk kertas biasa) agar pembulatan tidak memunculkan halaman kosong di akhir. */
        .page {
            width: {{ $paperW }}mm;
            height: {{ $paperH - $layout['trim'] }}mm;
            padding: {{ $layout['margin'] }}mm;
            overflow: hidden;
        }
        .page + .page {
            break-before: page;
            page-break-before: always;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat({{ $layout['cols'] }}, {{ $cellW }}mm);
            grid-auto-rows: {{ $cellH }}mm;
            gap: {{ $layout['gap'] }}mm;
            justify-content: center;
            align-content: start;
        }

        /* Slot = ukuran sel di kertas (sudah memperhitungkan rotasi) */
        .slot {
            position: relative;
            width: {{ $cellW }}mm;
            height: {{ $cellH }}mm;
            overflow: hidden;
            break-inside: avoid;
        }
        .card-inner {
            position: absolute;
            top: 0;
            left: 0;
            width: {{ $card_width }}mm;
            height: {{ $card_height }}mm;
            transform-origin: top left;
        }
        @if ($layout['rotated'])
        /* Putar 90° searah jarum jam, lalu geser agar tepat mengisi slot */
        .card-inner {
            transform: translateX({{ $card_height }}mm) rotate(90deg);
        }
        @endif

        /* ====================================
           KARTU: sama dengan preview template
           (ukuran asli ada di inline style template; ini hanya nilai bawaan)
        ==================================== */
        :root {
            --card-width-mm: {{ $card_width }}mm;
            --card-height-mm: {{ $card_height }}mm;
            --card-radius-mm: 3.2mm;
            --card-padding-mm: 3mm;
            --card-border: .1px solid rgb(183, 183, 183);
        }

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
        .draggable.active {
            color: inherit;
        }
        .draggable .resize-handle {
            display: none !important;
        }
    </style>
</head>
<body>
    @foreach ($pages as $pageCards)
        <div class="page">
            <div class="grid">
                @foreach ($pageCards as $card)
                    <div class="slot">
                        <div class="card-inner">{!! $card !!}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</body>
</html>