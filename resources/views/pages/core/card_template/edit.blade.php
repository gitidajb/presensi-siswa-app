@extends('layouts.admin')

@section('title', 'Buat sertifikat')

@section('content')
@include('layouts.partials.admin.breadcrumb', [
    'title' => 'Buat sertifikat',
    'breadcrumbs' => [
        ['name' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['name' => 'Sertifikat', 'url' => route('admin.certificates.index')],
        ['name' => 'Buat sertifikat', 'url' => '#'],
    ]
])

<form action="{{ route('admin.certificates.upload.font') }}" id="form-font" enctype="multipart/form-data" method="post">
    @csrf
    <input type="file" name="font" class="hidden" id="font" accept=".woff,.woff2,.ttf,.otf">
</form>

<form action="{{ route('admin.certificates.store') }}" id="form-edit-certificates" enctype="multipart/form-data" method="POST">
    @csrf
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h1 class="card-title">Buat sertifikat</h1>
                    <p class="card-subtitle">Kelola sertifikat untuk siswa</p>
                </div>
            </div>
        </div>
            
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <div class="grid sm:grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- Nama sertifikat --}}
                <div class="">
                    <label for="name" class="block text-sm font-medium mb-2 text-gray-700 dark:text-gray-300">
                        Nama Sertifikat <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="name" id="name" 
                        value="{{$certificate->name}}"
                        class="py-3 px-6 pe-9 block w-full border-gray-200 rounded-lg text-sm 
                        focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 
                        disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 
                        dark:text-gray-400 dark:focus:ring-gray-600" placeholder="Masukkan nama sertifikat" required>
                    @error('name')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
            </div>
        </div>

            

    </div>

    <div class="rounded-xl mt-6 shadow-sm border border-gray-200 dark:border-gray-700 bg-gray-100">
        @include('admin.certificates.partials.menu')
        
        <div class="grid">
            <div id="editor-certificate"
                class="w-full flex justify-center overflow-auto bg-gray-100 border rounded"
                style="max-height: calc(100vh - 15rem); padding: 2rem;">

                <!-- Wrapper untuk scale -->
                <div id="preview-wrapper" class="flex justify-center" style="display: inline-block; position: relative;">
                    <div id="preview-edit-certificate"
                        style="background: #fff url('{{ asset('storage/' . $certificate->template_path) }}') center/cover no-repeat;
                                border: 1px solid #ccc;
                                overflow: hidden;
                                position: relative;">
                        {!! $certificate->template_content !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
    <textarea name="template_content" class="hidden" id="template_content" ></textarea>
</form>

@php
    $certificate_id = $certificate->id;
@endphp

@push('scripts')
@include('admin.certificates.partials.scripts', [
    'sertificate_id' => $certificate_id
])
@include('admin.certificates.partials.styles', [
    'width' => $size->width,
    'height' => $size->height,
    'units' => $size->units,
    'fonts' => $fonts,
])




<script>

$(document).ready(function() {
    $('.icon-info').hover(
        function() {
            // Saat mouse masuk
            $(this).find('.small').addClass('hidden');
            $(this).find('.length').removeClass('hidden');
        },
        function() {
            // Saat mouse keluar
            $(this).find('.small').removeClass('hidden');
            $(this).find('.length').addClass('hidden');
        }
    );

    $('.toggle-info').hover(
        function() {
            // Saat mouse masuk
            $(this).parent().find('p').removeClass('hidden');
        },
        function() {
            // Saat mouse keluar
            $(this).parent().find('p').addClass('hidden');
        }
    )

    $('#certificate').change(function() {
        var file = this.files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#preview-edit-certificate').css('background-image', 'url(' + e.target.result + ')');
        };
        reader.readAsDataURL(file);
    })
});
</script>

@endpush
@endsection