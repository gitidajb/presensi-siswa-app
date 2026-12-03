<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Siswa</title>

    <style>
        {{-- Font ditanam base64 (lihat StudentCardServices::fontFaceCss) --}}
        {!! $fontCss !!}

        @include('pages.std.student-card.card-base-css')
    </style>
</head>
<body>
    {!! $cardHtml !!}
</body>
</html>