@extends('layouts.app')

@section('title', 'Desain Kartu')

@section('content')
<div class="content">
    <form method="POST" action="{{ route('core.card-template.upload-font') }}" enctype="multipart/form-data" id="form-font" class="hidden">
        @csrf
        <input type="file" name="font" id="font" accept=".ttf,.otf,.woff,.woff2" class="hidden">
        <button class="hidden"></button>
    </form>
    <form action="{{ route('core.card-template.update', $template->id) }}"  id="form-edit-card-template" enctype="multipart/form-data" method="post">
        @csrf
        <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
            <div class="intro-y flex items-center mt-5 justify-between col-span-12 overflow-auto lg:overflow-visible">
                <div>
                    <h2 class="intro-y text-lg font-medium">
                        Edit Desain Kartu
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Kelola template dan desain kartu untuk siswa atau guru</p>

                </div>
                <div class="ml-auto">
                    {{-- <nav style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #666;"> --}}
                    <nav class="flex items-center gap-2 text-gray-600">
                        <a href="{{ route('home') }}" style="color: #667eea; text-decoration: none;">Dashboard</a>
                        <span>/</span>
                        <span style="color: #333;">Desain Kartu</span>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Editor layar penuh: hanya menampilkan editor. Tombol Save & Back untuk kembali ke daftar. -->
        <div id="card-editor-root" class="is-fullscreen rounded-xl mt-6 shadow-sm border border-gray-200 dark:border-gray-700 bg-gray-100">
            @include('pages.core.card_template.partials.menu', [
                'template_id' => $template->id
            ])

            <div id="editor-layout">
                <!-- Panel daftar komponen (kiri, seperti Layers di Figma) -->
                <aside id="layers-panel">
                    <div class="layers-header">
                        <span>Komponen</span>
                        <span id="layers-count" class="layers-count">0</span>
                    </div>
                    <div id="layers-list"></div>
                </aside>

                <div id="editor-card-template"
                    class="flex items-center gap-4 justify-center overflow-auto bg-gray-100 border rounded">

                    <!-- Wrapper untuk scale -->
                    <div id="preview-wrapper">
                        <div id="preview-edit-card-template" class="">
                            @if (request()->card == 'back')
                                {!! $template->content_back !!}
                            @else
                                {!! $template->content_front !!}
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Panel properti (kanan): ukuran, teks, warna, dll -->
                @include('pages.core.card_template.partials.properties')
            </div>
        </div>
        <textarea name="content_front" id="content_front" class="hidden"></textarea>
        <textarea name="content_back" id="content_back" class="hidden"></textarea>
    </form>

</div>
@endsection

@section('js')
@include('pages.core.card_template.partials.scripts', [
    'template_id' => $template->id
])
@include('pages.core.card_template.partials.styles')

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tampilkan elements list di Elements tab
    const elementsList = document.getElementById('elements-list');
    if (elementsList && {{ $template->text_elements ? 'true' : 'false' }}) {
        const elements = @json($template->text_elements);
        elementsList.innerHTML = elements.map((element, index) => `
            <div class="element-item">
                <div class="element-info">
                    <h4>${element.label}</h4>
                    <p>${element.variable}</p>
                </div>
                <button type="button" class="delete-element-btn" data-element-id="${element.id}">
                    Hapus
                </button>
            </div>
        `).join('');
    }

    // Handle background image upload
    const backgroundImage = document.getElementById('background-image');
    if (backgroundImage) {
        backgroundImage.addEventListener('change', function() {
            const file = this.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('card-preview').style.backgroundImage = `url('${e.target.result}')`;
                document.getElementById('card-preview').style.backgroundPosition = 'center';
                document.getElementById('card-preview').style.backgroundSize = 'cover';
                document.getElementById('card-preview').style.backgroundRepeat = 'no-repeat';
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>

@endsection