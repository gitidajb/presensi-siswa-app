{{-- CSS dasar kartu. Dipakai single-card (Browsershot) dan render gambar di browser (StudentCardServices::browserCards). Butuh $card_width & $card_height. --}}
/* Samakan dasar render dengan editor & preview (Tailwind preflight) */
*, *::before, *::after {
    box-sizing: border-box;
}

body {
    font-family: Arial, 'Liberation Sans', Helvetica, sans-serif;
    line-height: 1.5;
}

@page {
    size: {{ $card_width }}mm {{ $card_height }}mm;
    margin: 0;
}

/* Halaman = tepat satu kartu, tanpa rotasi/scale: ukuran output
   ditentukan oleh windowSize + deviceScaleFactor di Browsershot. */
html, body {
    width: {{ $card_width }}mm;
    height: {{ $card_height }}mm;
    margin: 0;
    padding: 0;
    overflow: hidden;
    background: transparent;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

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
