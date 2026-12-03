@extends('layouts.app')

@section('title')
    {{ ucfirst(segments()) }}
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('library/selectric/public/selectric.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">

    <style>
        .pt-form{--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--bg:#f8fafc;
            font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink)}
        .pt-group{margin-bottom:26px}
        .pt-group-head{display:flex;align-items:center;gap:12px;margin-bottom:14px}
        .pt-group-head h3{margin:0;font-size:16px;font-weight:800;letter-spacing:-.01em}
        .pt-group-head p{margin:2px 0 0;font-size:13px;color:var(--muted)}
        .pt-pill{width:6px;align-self:stretch;border-radius:99px}
        .pt-group.bad  {--c:#e11d48;--cs:#fff1f2;--cl:#fecdd3}
        .pt-group.good {--c:#059669;--cs:#ecfdf5;--cl:#a7f3d0}
        .pt-pill{background:var(--c)}

        .pt-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        @media(max-width:900px){.pt-grid{grid-template-columns:1fr}}

        .pt-card{position:relative;display:flex;flex-direction:column;gap:14px;padding:16px 18px;border-radius:18px;background:#fff;
            border:1.5px solid var(--line);box-shadow:0 4px 14px rgba(15,23,42,.04);transition:border-color .2s,box-shadow .2s,transform .2s}
        .pt-card:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(15,23,42,.08)}
        .pt-card:focus-within{border-color:var(--c);box-shadow:0 0 0 4px var(--cs)}
        .pt-top{display:flex;align-items:center;gap:12px}
        .pt-ico{flex:none;width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:var(--cs);color:var(--c)}
        .pt-label{font-size:14px;font-weight:800;letter-spacing:.06em;line-height:1.2}
        .pt-tag{display:inline-block;margin-top:4px;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700;background:var(--cs);color:var(--c);border:1px solid var(--cl)}
        .pt-desc{margin:0;font-size:13px;line-height:1.55;color:var(--muted)}

        .pt-field{display:flex;align-items:stretch;border-radius:14px;overflow:hidden;border:1.5px solid var(--line);background:var(--bg);transition:border-color .2s,background .2s}
        .pt-card:focus-within .pt-field{border-color:var(--c);background:#fff}
        .pt-field input{flex:1;min-width:0;border:0;outline:0;background:transparent;padding:12px 16px;font-size:20px;font-weight:800;
            font-variant-numeric:tabular-nums;color:var(--ink);-moz-appearance:textfield}
        .pt-field input::-webkit-outer-spin-button,.pt-field input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
        .pt-unit{display:flex;align-items:center;padding:0 16px;font-size:12px;font-weight:800;letter-spacing:.1em;color:var(--c);background:var(--cs);border-left:1.5px solid var(--cl)}

        .pt-foot{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding-top:18px;border-top:1px dashed #cbd5e1}
        .pt-hint{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted)}
        .pt-save{display:inline-flex;align-items:center;gap:8px;border:0;cursor:pointer;color:#fff;font-weight:800;font-size:14px;padding:12px 26px;border-radius:14px;
            background:linear-gradient(90deg,#059669,#10b981);box-shadow:0 8px 20px rgba(5,150,105,.28);transition:filter .15s,transform .15s}
        .pt-save:hover{filter:brightness(1.07);transform:translateY(-1px)}
        .pt-save:active{transform:scale(.97)}
        .pt-save:focus-visible{outline:3px solid rgba(5,150,105,.35);outline-offset:2px}
    </style>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.form-update').on('submit', function(e) {
                e.preventDefault();
                var key = $(this).attr('data-key');
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    cache: false,
                    beforeSend: function() {
                        $('#loading').removeClass('hide');
                    },
                    error: function(err) {
                        $('#loading').addClass('hide');
                        swal.fire({
                            title: 'Error',
                            text: 'Pengaturan gagal disimpan',
                            icon: 'error'
                        })
                    },
                    success: function(response) {
                        $('#loading').addClass('hide');
                        if (key == 'app_prefix') {
                            window.location.href = url + response.data.value + '/setting';
                        }

                        if (key == 'app_color') {
                            window.location.reload();
                        }

                        if (key == 'app_logo') {
                            $('.result_app_logo_text').html(url + 'storage/' + response.data
                                .value);
                            $('.result_app_logo_img img').attr('src', url + 'storage/' +
                                response.data.value);
                        }

                        if (key == 'app_logo_lg') {
                            $('.result_app_logo_lg_text').html(url + 'storage/' + response.data
                                .value);
                            $('.result_app_logo_lg_img img').attr('src', url + 'storage/' +
                                response.data.value);
                        }

                        if (key == 'app_favicon') {
                            $('.result_app_favicon_text').html(url + 'storage/' + response.data
                                .value);
                            $('.result_app_favicon_img img').attr('src', url + 'storage/' +
                                response.data.value);
                        }


                        if (key == 'app_loader') {
                            $('.result_app_loader_text').html(url + 'storage/' + response.data
                                .value);
                            $('.result_app_loader_img img').attr('src', url + 'storage/' +
                                response.data.value);
                        }


                        if (key == 'app_foto_kepsek') {
                            $('.result_app_foto_kepsek_text').html(url + 'storage/' + response
                                .data.value);
                            $('.result_app_foto_kepsek_img img').attr('src', url + 'storage/' +
                                response.data.value);
                        }

                        swal.fire({
                            title: 'Success',
                            text: 'Pengaturan berhasil disimpan',
                            icon: 'success'
                        })
                        $('.result_' + key).html(response.data.value);

                    }
                })
            })
        })
    </script>
    <script>
        // Accordion pengaturan: 1 kali klik langsung buka/tutup
        $(function() {
            var $acc = $('#faq-accordion-2');
            var busy = false;

            function setState($btn, open) {
                $btn.attr('aria-expanded', open ? 'true' : 'false').toggleClass('collapsed', !open);
            }

            function closePanel($panel) {
                if (!$panel.hasClass('show')) return;
                setState($acc.find('[data-accordion-toggle][data-tw-target="#' + $panel.attr('id') + '"]'), false);
                $panel.stop(true, true).slideUp(150, function() {
                    $panel.removeClass('show').css('display', '');
                });
            }

            function openPanel($panel) {
                if ($panel.hasClass('show')) return;
                setState($acc.find('[data-accordion-toggle][data-tw-target="#' + $panel.attr('id') + '"]'), true);
                $panel.addClass('show').hide().stop(true, true).slideDown(150, function() {
                    $panel.css('display', '');
                    // rapikan kolom DataTables yang tadinya tersembunyi
                    if ($.fn.dataTable) {
                        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                    }
                });
            }

            // samakan kondisi awal tombol dengan panelnya
            $acc.find('[data-accordion-toggle]').each(function() {
                var $btn = $(this);
                setState($btn, $($btn.attr('data-tw-target')).hasClass('show'));
            });

            $acc.on('click', '[data-accordion-toggle]', function(e) {
                e.preventDefault();
                var $panel = $($(this).attr('data-tw-target'));
                if ($panel.hasClass('show')) {
                    closePanel($panel);
                } else {
                    $acc.find('.accordion-collapse.show').each(function() {
                        closePanel($(this));
                    });
                    openPanel($panel);
                }
            });
        });
    </script>
    <script>
        $('.wysewyg').summernote({
            placeholder: 'Tentang Aplikasi',
            tabsize: 2,
            height: 200,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                // ['table', ['table']],
                // ['insert', ['link', 'picture', 'video']],
                // ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });


        function hapus(route, dataTableMedsos) {
            Swal.fire({
                title: 'Hapus Data?',
                text: "Data yang dihapus tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: 'DELETE',
                        url: route,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.status) {
                                $('#'+dataTableMedsos).DataTable().ajax.reload();
                                Swal.fire('Terhapus!', response.message, 'success');
                            } else {
                                Swal.fire('Error!', response.message, 'error');
                            }
                        },
                        error: function(err) {
                            Swal.fire('Terjadi kesalahan!', err.responseJSON.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
    {!! $dataTableMedsos->scripts() !!}
    {!! $portalCeritaAlumniDataTable->scripts() !!}
    {!! $homePageDataTable->scripts() !!}

    @include('pages.portal.tampilan.modal-medsos')
    @include('pages.portal.tampilan.modal-cerita-alumni')
    @include('pages.portal.tampilan.modal-home-page')
@endsection

@section('content')
    <div class="content">
        <h2 class="intro-y text-lg font-medium mt-10">
            Atur Tampilan Web Sekolah
        </h2>
        <a href="{{ url('/') }}" target="_blank" class="flex">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="lucide w-5 h-5 mr-2 lucide-chrome">
                <circle cx="12" cy="12" r="10" />
                <circle cx="12" cy="12" r="4" />
                <line x1="21.17" x2="12" y1="8" y2="8" />
                <line x1="3.95" x2="8.54" y1="6.06" y2="14" />
                <line x1="10.88" x2="15.46" y1="21.94" y2="14" />
            </svg>
            {{ url('/') }}
        </a>
        <div class="grid pt-0 grid-cols-12 mt-5">
            <div class="col-span-12">
                <div id="faq-accordion-2" class="accordion accordion-boxed">

                    <div class="box accordion-item">
                        <div id="faq-app_name" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_name" aria-expanded="true" aria-controls="app_name">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-layout-grid">
                                        <rect width="7" height="7" x="3" y="3" rx="1" />
                                        <rect width="7" height="7" x="14" y="3" rx="1" />
                                        <rect width="7" height="7" x="14" y="14" rx="1" />
                                        <rect width="7" height="7" x="3" y="14" rx="1" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    APP NAME
                                    <div class="text-xs text-slate-500 result_app_name">{{ getConfig('app_name') }}</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_name" class="accordion-collapse collapse" aria-labelledby="faq-app_name"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_name', 'id')) }}"
                                            class="form-update" data-key="app_name" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ getConfig('app_name', 'id') }}">
                                            <input type="hidden" name="key" value="app_name">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="text" name="value" value="{{ getConfig('app_name') }}"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_description" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_description" aria-expanded="false" aria-controls="app_description">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-layout-panel-left">
                                        <rect width="7" height="18" x="3" y="3" rx="1" />
                                        <rect width="7" height="7" x="14" y="3" rx="1" />
                                        <rect width="7" height="7" x="14" y="14" rx="1" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    APP DESCRIPTION
                                    <div class="text-xs text-slate-500 result_app_description">
                                        {{ getConfig('app_description') }}</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_description" class="accordion-collapse collapse"
                            aria-labelledby="faq-app_description" data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_description', 'id')) }}"
                                            class="form-update" data-key="app_description" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_description', 'id') }}">
                                            <input type="hidden" name="key" value="app_description">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="text" name="value"
                                                    value="{{ getConfig('app_description') }}"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_foto_kepsek" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_foto_kepsek" aria-expanded="false" aria-controls="app_foto_kepsek">
                                <div class="mt-2"><svg xmlns="http://www.w3.org/2000/svg" width="24"
                                        height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-image">
                                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                                        <circle cx="9" cy="9" r="2" />
                                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                                    </svg></div>
                                <div class="ml-3 text-lg">
                                    KEPALA SEKOLAH
                                    <div class="text-xs text-slate-500 result_app_foto_kepsek_text">
                                        {{ asset('storage/' . getConfig('app_foto_kepsek')) }}</div>
                                </div>
                                <div class="result_app_foto_kepsek_img ml-auto w-9 h-9 flex items-center justify-center">
                                    <img src="{{ asset('storage/' . getConfig('app_foto_kepsek')) }}" alt="APP LOGO"
                                        class="max-h-9 max-w-full">
                                </div>
                            </button>
                        </div>
                        <div id="app_foto_kepsek" class="accordion-collapse collapse" aria-labelledby="faq-app_foto_kepsek"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_foto_kepsek', 'id')) }}"
                                            class="form-update" data-key="app_foto_kepsek" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_foto_kepsek', 'id') }}">
                                            <input type="hidden" name="key" value="app_foto_kepsek">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="file" name="value"
                                                    accept="image/*"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                            <div class="text-slate-500 mt-3 text-sm">Logo kecil Format PNG/JPG/WEBP, maks 2 MB.</div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    

                    <div class="box accordion-item">
                        <div id="faq-app_kepsek" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_kepsek" aria-expanded="false" aria-controls="app_kepsek">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-square-text preview-icon"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 8h8"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    NAMA KEPALA SEKOLAH
                                    <div class="text-xs text-slate-500 result_app_kepsek">{{ getConfig('app_kepsek') }}</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_kepsek" class="accordion-collapse collapse" aria-labelledby="faq-app_kepsek"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_kepsek', 'id')) }}"
                                            class="form-update" data-key="app_kepsek" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_kepsek', 'id') }}">
                                            <input type="hidden" name="key" value="app_kepsek">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="text" name="value"
                                                    value="{{ getConfig('app_kepsek') }}"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="box accordion-item">
                        <div id="faq-app_sambutan_kepsek" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_sambutan_kepsek" aria-expanded="false" aria-controls="app_sambutan_kepsek">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-square-text preview-icon"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 8h8"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    SAMBUTAN KEPALA SEKOLAH
                                    <div class="text-xs text-slate-500">Sambutan kepala sekolah</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_sambutan_kepsek" class="accordion-collapse collapse" aria-labelledby="faq-app_sambutan_kepsek"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_sambutan_kepsek', 'id')) }}"
                                            class="form-update" data-key="app_sambutan_kepsek" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_sambutan_kepsek', 'id') }}">
                                            <input type="hidden" name="key" value="app_sambutan_kepsek">
                                            <div class="">
                                                <textarea name="value" class="form-controll w-full wysewyg">{{ getConfig('app_sambutan_kepsek') }}</textarea>
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit"
                                                        class="btn mt-3 btn-sm btn-success">Simpan</button>
                                                @endif
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="box accordion-item">
                        <div id="faq-app_visi" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_visi" aria-expanded="false" aria-controls="app_visi">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-square-text preview-icon"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 8h8"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    VISI
                                    <div class="text-xs text-slate-500">Visi</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_visi" class="accordion-collapse collapse" aria-labelledby="faq-app_visi"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_visi', 'id')) }}"
                                            class="form-update" data-key="app_visi" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_visi', 'id') }}">
                                            <input type="hidden" name="key" value="app_visi">
                                            <div class="">
                                                <textarea name="value" class="form-controll w-full wysewyg">{{ getConfig('app_visi') }}</textarea>
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit"
                                                        class="btn mt-3 btn-sm btn-success">Simpan</button>
                                                @endif
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_misi" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_misi" aria-expanded="false" aria-controls="app_misi">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-square-text preview-icon"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 8h8"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    MISI
                                    <div class="text-xs text-slate-500">Misi</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_misi" class="accordion-collapse collapse" aria-labelledby="faq-app_misi"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_misi', 'id')) }}"
                                            class="form-update" data-key="app_misi" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_misi', 'id') }}">
                                            <input type="hidden" name="key" value="app_misi">
                                            <div class="">
                                                <textarea name="value" class="form-controll w-full wysewyg">{{ getConfig('app_misi') }}</textarea>
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit"
                                                        class="btn mt-3 btn-sm btn-success">Simpan</button>
                                                @endif
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_tentang" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_tentang" aria-expanded="false" aria-controls="app_tentang">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house">
                                        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                                        <path
                                            d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    APP ABOUT ME
                                    <div class="text-xs text-slate-500">Tentang Saya</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_tentang" class="accordion-collapse collapse" aria-labelledby="faq-app_tentang"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_tentang', 'id')) }}"
                                            class="form-update" data-key="app_tentang" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_tentang', 'id') }}">
                                            <input type="hidden" name="key" value="app_tentang">
                                            <div class="">
                                                <textarea name="value" class="form-controll w-full wysewyg">{{ getConfig('app_tentang') }}</textarea>
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit"
                                                        class="btn mt-3 btn-sm btn-success">Simpan</button>
                                                @endif
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_email" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_email" aria-expanded="false" aria-controls="app_email">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-mail-check">
                                        <path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12c0 1.1.9 2 2 2h8" />
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                        <path d="m16 19 2 2 4-4" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    EMAIL
                                    <div class="text-xs text-slate-500 result_app_email">{{ getConfig('app_email') }}
                                    </div>
                                </div>
                            </button>
                        </div>
                        <div id="app_email" class="accordion-collapse collapse" aria-labelledby="faq-app_email"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_email', 'id')) }}"
                                            class="form-update" data-key="app_email" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_email', 'id') }}">
                                            <input type="hidden" name="key" value="app_email">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="text" name="value"
                                                    value="{{ getConfig('app_email') }}"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="box accordion-item">
                        <div id="faq-app_phone" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_phone" aria-expanded="false" aria-controls="app_phone">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-phone-call">
                                        <path
                                            d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                        <path d="M14.05 2a9 9 0 0 1 8 7.94" />
                                        <path d="M14.05 6A5 5 0 0 1 18 10" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    PHONE NUMBER
                                    <div class="text-xs text-slate-500 result_app_phone">{{ getConfig('app_phone') }}</div>
                                </div>
                            </button>
                        </div>
                        <div id="app_phone" class="accordion-collapse collapse" aria-labelledby="faq-app_phone"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_phone', 'id')) }}"
                                            class="form-update" data-key="app_phone" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_phone', 'id') }}">
                                            <input type="hidden" name="key" value="app_phone">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="text" name="value"
                                                    value="{{ getConfig('app_phone') }}"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_address" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_address" aria-expanded="false" aria-controls="app_address">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-map-pin-house">
                                        <path
                                            d="M15 22a1 1 0 0 1-1-1v-4a1 1 0 0 1 .445-.832l3-2a1 1 0 0 1 1.11 0l3 2A1 1 0 0 1 22 17v4a1 1 0 0 1-1 1z" />
                                        <path
                                            d="M18 10a8 8 0 0 0-16 0c0 4.993 5.539 10.193 7.399 11.799a1 1 0 0 0 .601.2" />
                                        <path d="M18 22v-3" />
                                        <circle cx="10" cy="10" r="3" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    ADDRESS
                                    <div class="text-xs text-slate-500 result_app_address">{{ getConfig('app_address') }}
                                    </div>
                                </div>
                            </button>
                        </div>
                        <div id="app_address" class="accordion-collapse collapse" aria-labelledby="faq-app_address"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_address', 'id')) }}"
                                            class="form-update" data-key="app_address" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_address', 'id') }}">
                                            <input type="hidden" name="key" value="app_address">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="text" name="value"
                                                    value="{{ getConfig('app_address') }}"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- <div class="box accordion-item">
                        <div id="faq-app_color" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_color" aria-expanded="false" aria-controls="app_color">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-paintbrush">
                                        <path d="m14.622 17.897-10.68-2.913" />
                                        <path
                                            d="M18.376 2.622a1 1 0 1 1 3.002 3.002L17.36 9.643a.5.5 0 0 0 0 .707l.944.944a2.41 2.41 0 0 1 0 3.408l-.944.944a.5.5 0 0 1-.707 0L8.354 7.348a.5.5 0 0 1 0-.707l.944-.944a2.41 2.41 0 0 1 3.408 0l.944.944a.5.5 0 0 0 .707 0z" />
                                        <path
                                            d="M9 8c-1.804 2.71-3.97 3.46-6.583 3.948a.507.507 0 0 0-.302.819l7.32 8.883a1 1 0 0 0 1.185.204C12.735 20.405 16 16.792 16 15" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    TEXT COLOR
                                    <div class="text-xs text-slate-500 result_app_color">
                                        rgb({{ getConfig('app_color') }})</div>
                                </div>
                                <div style="background-color:rgb({{ getConfig('app_color') }});color:#000000"
                                    class="w-32 h-9 border text-dark text-center pt-2 ml-auto result_app_color">
                                    {{ getConfig('app_color') }}
                                </div>
                            </button>
                        </div>
                        <div id="app_color" class="accordion-collapse collapse" aria-labelledby="faq-app_color"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_color', 'id')) }}"
                                            class="form-update" data-key="app_color" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_color', 'id') }}">
                                            <input type="hidden" name="key" value="app_color">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <div class="input-group w-full ml-3">
                                                    <div id="input-group-4" class="input-group-text">RGB</div>
                                                    <input type="text" name="value"
                                                        value="{{ getConfig('app_color') }}"
                                                        class="form-controll w-full">
                                                </div>
                                            </div>
                                            <div class="text-slate-500 mt-3 text-sm"> Contoh hasil : rgb(19 162 190) dan
                                                kosongkan jika ingin menggunakan warna default</div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> --}}

                    <div class="box accordion-item">
                        <div id="faq-app_bg_color" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_bg_color" aria-expanded="false" aria-controls="app_bg_color">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-paintbrush">
                                        <path d="m14.622 17.897-10.68-2.913" />
                                        <path
                                            d="M18.376 2.622a1 1 0 1 1 3.002 3.002L17.36 9.643a.5.5 0 0 0 0 .707l.944.944a2.41 2.41 0 0 1 0 3.408l-.944.944a.5.5 0 0 1-.707 0L8.354 7.348a.5.5 0 0 1 0-.707l.944-.944a2.41 2.41 0 0 1 3.408 0l.944.944a.5.5 0 0 0 .707 0z" />
                                        <path
                                            d="M9 8c-1.804 2.71-3.97 3.46-6.583 3.948a.507.507 0 0 0-.302.819l7.32 8.883a1 1 0 0 0 1.185.204C12.735 20.405 16 16.792 16 15" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    BACKGROUND COLOR
                                    <div class="text-xs text-slate-500 result_app_bg_color">
                                        rgb({{ getConfig('app_bg_color') }})</div>
                                </div>
                                <div style="background-color:rgb({{ getConfig('app_bg_color') }});color:#000000"
                                    class="w-32 h-9 border text-dark text-center pt-2 ml-auto result_app_bg_color">
                                    {{ getConfig('app_bg_color') }}
                                </div>
                            </button>
                        </div>
                        <div id="app_bg_color" class="accordion-collapse collapse" aria-labelledby="faq-app_bg_color"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_bg_color', 'id')) }}"
                                            class="form-update" data-key="app_bg_color" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_bg_color', 'id') }}">
                                            <input type="hidden" name="key" value="app_bg_color">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <div class="input-group w-full ml-3">
                                                    <div id="input-group-4" class="input-group-text">RGB</div>
                                                    <input type="text" name="value"
                                                        value="{{ getConfig('app_bg_color') }}"
                                                        class="form-controll w-full">
                                                </div>
                                            </div>
                                            <div class="text-slate-500 mt-3 text-sm"> Contoh hasil : rgb(19 162 190) dan
                                                kosongkan jika ingin menggunakan warna default</div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_embed_map" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_embed_map" aria-expanded="false" aria-controls="app_embed_map">
                                <div class="mt-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin">
                                        <path
                                            d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    EMBED MAP
                                    <div class="text-xs text-slate-500"> Embed Map </div>
                                </div>
                            </button>
                        </div>
                        <div id="app_embed_map" class="accordion-collapse collapse" aria-labelledby="faq-app_embed_map"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_embed_map', 'id')) }}"
                                            class="form-update" data-key="app_embed_map" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_embed_map', 'id') }}">
                                            <input type="hidden" name="key" value="app_embed_map">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <textarea type="text" name="value" class="form-controll w-full ml-3">{!! getConfig('app_embed_map') !!}</textarea>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_logo" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_logo" aria-expanded="false" aria-controls="app_logo">
                                <div class="mt-2"><svg xmlns="http://www.w3.org/2000/svg" width="24"
                                        height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-image">
                                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                                        <circle cx="9" cy="9" r="2" />
                                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                                    </svg></div>
                                <div class="ml-3 text-lg">
                                    APP LOGO
                                    <div class="text-xs text-slate-500 result_app_logo_text">
                                        {{ asset('storage/' . getConfig('app_logo')) }}</div>
                                </div>
                                <div class="result_app_logo_img ml-auto w-9 h-9 flex items-center justify-center">
                                    <img src="{{ asset('storage/' . getConfig('app_logo')) }}" alt="APP LOGO"
                                        class="max-h-9 max-w-full">
                                </div>
                            </button>
                        </div>
                        <div id="app_logo" class="accordion-collapse collapse" aria-labelledby="faq-app_logo"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_logo', 'id')) }}"
                                            class="form-update" data-key="app_logo" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_logo', 'id') }}">
                                            <input type="hidden" name="key" value="app_logo">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="file" name="value"
                                                    accept="image/*"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                            <div class="text-slate-500 mt-3 text-sm">Logo kecil (sidebar / header). Format
                                                PNG/JPG/WEBP/ICO, maks 2 MB.</div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-app_favicon" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#app_favicon" aria-expanded="false" aria-controls="app_favicon">
                                <div class="mt-2"><svg xmlns="http://www.w3.org/2000/svg" width="24"
                                        height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        class="lucide w-8 h-8 lucide-image">
                                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                                        <circle cx="9" cy="9" r="2" />
                                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                                    </svg></div>
                                <div class="ml-3 text-lg">
                                    APP FAVICON
                                    <div class="text-xs text-slate-500 result_app_favicon_text">
                                        {{ asset('storage/' . getConfig('app_favicon')) }}</div>
                                </div>
                                <div class="result_app_favicon_img ml-auto w-9 h-9 flex items-center justify-center">
                                    <img src="{{ asset('storage/' . getConfig('app_favicon')) }}" alt="APP FAVICON"
                                        class="max-h-9 max-w-full">
                                </div>
                            </button>
                        </div>
                        <div id="app_favicon" class="accordion-collapse collapse" aria-labelledby="faq-app_favicon"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        <form action="{{ route('portal.display.update', getConfig('app_favicon', 'id')) }}"
                                            class="form-update" data-key="app_favicon" enctype="multipart/form-data"
                                            method="post">
                                            @csrf
                                            <input type="hidden" name="id"
                                                value="{{ getConfig('app_favicon', 'id') }}">
                                            <input type="hidden" name="key" value="app_favicon">
                                            <div class="flex">
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                                @endif

                                                <input type="file" name="value"
                                                    accept="image/png,image/jpeg,image/webp,image/x-icon"
                                                    class="form-controll w-full ml-3">
                                            </div>
                                            <div class="text-slate-500 mt-3 text-sm">Ikon tab browser. Format
                                                PNG/JPG/WEBP/ICO, maks 2 MB.</div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-medsos" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#medsos" aria-expanded="false" aria-controls="medsos">
                                <div>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rss">
                                        <path d="M4 11a9 9 0 0 1 9 9" />
                                        <path d="M4 4a16 16 0 0 1 16 16" />
                                        <circle cx="5" cy="19" r="1" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    MEDSOS
                                </div>
                            </button>
                        </div>
                        <div id="medsos" class="accordion-collapse collapse" aria-labelledby="faq-medsos"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        @if (\App\Support\Rbac::can('create'))
                                            <button class="btn btn-sm btn-success" data-tw-toggle="modal"
                                                data-tw-target="#modal-add-medsos">Tambah Media Sosial</button>
                                        @endif
                                        {{ $dataTableMedsos->table() }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-home-page" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#home_page" aria-expanded="false" aria-controls="home_page">
                                <div>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-layers">
                                        <path
                                            d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" />
                                        <path
                                            d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" />
                                        <path
                                            d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    HOME PAGE
                                </div>
                            </button>
                        </div>
                        <div id="home_page" class="accordion-collapse collapse" aria-labelledby="faq-home-page"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        @if (\App\Support\Rbac::can('create'))
                                            <button class="btn btn-sm btn-success" data-tw-toggle="modal"
                                                onclick="return addHomePage()"
                                                data-tw-target="#modal-add-home-page">Tambah
                                                Section Home Page</button>
                                        @endif
                                        {{ $homePageDataTable->table() }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-home-page" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#absensi" aria-expanded="false" aria-controls="absensi">
                                <div>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-scan-barcode preview-icon"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M8 7v10"/><path d="M12 7v10"/><path d="M17 7v10"/></svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    ABSENSI
                                </div>
                            </button>
                        </div>
                        <div id="absensi" class="accordion-collapse collapse" aria-labelledby="faq-home-page"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        {{-- Tampilan baru form poin absensi. Action, nama field, class & data-key form tidak diubah. --}}
                                        @php
                                            $svg = fn ($d) => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';

                                            $groups = [
                                                [
                                                    'tone'  => 'bad',
                                                    'title' => 'Pelanggaran',
                                                    'sub'   => 'Poin otomatis masuk ke menu Pelanggaran di detail siswa.',
                                                    'items' => [
                                                        ['key' => 'absensi_violation_alpa', 'label' => 'ALPA', 'tag' => 'Tidak check in', 'sub' => 'diterapkan ketika siswa tidak melakukan check in',
                                                            'icon' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>'],
                                                        ['key' => 'absensi_violation_late', 'label' => 'LAMBAT', 'tag' => 'Terlambat check in', 'sub' => 'diterapkan ketika siswa terlambat melakukan check in',
                                                            'icon' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
                                                        ['key' => 'absensi_violation_tolerance', 'label' => 'TOLERANSI', 'tag' => 'Ambang toleransi', 'sub' => 'diterapkan ketika siswa melakukan check in di ambang toleransi',
                                                            'icon' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>'],
                                                        ['key' => 'absensi_violation_early', 'label' => 'LEBIH AWAL', 'tag' => 'Check out lebih awal', 'sub' => 'diterapkan ketika siswa melakukan check out lebih awal',
                                                            'icon' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>'],
                                                    ],
                                                ],
                                                [
                                                    'tone'  => 'good',
                                                    'title' => 'Prestasi',
                                                    'sub'   => 'Poin otomatis masuk ke menu Prestasi di detail siswa.',
                                                    'items' => [
                                                        ['key' => 'absensi_achievement_in_ontime', 'label' => 'CHECK IN TEPAT WAKTU', 'tag' => 'Masuk tepat waktu', 'sub' => 'diterapkan ketika siswa melakukan check in tepat waktu',
                                                            'icon' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/>'],
                                                        ['key' => 'absensi_achievement_out_ontime', 'label' => 'CHECK OUT TEPAT WAKTU', 'tag' => 'Pulang tepat waktu', 'sub' => 'diterapkan ketika siswa melakukan check out tepat waktu',
                                                            'icon' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>'],
                                                    ],
                                                ],
                                            ];
                                        @endphp


                                        <form action="{{ route('portal.display.update', 'array') }}"
                                            class="form-update pt-form" data-key="absensi_violation_alpa" enctype="multipart/form-data" method="post">
                                            @csrf
                                            <input type="hidden" name="name" value="array">
                                            {{-- <input type="hidden" name="value" value="array"> --}}

                                            @foreach ($groups as $g)
                                                <section class="pt-group {{ $g['tone'] }}">
                                                    <div class="pt-group-head">
                                                        <span class="pt-pill"></span>
                                                        <div>
                                                            <h3>{{ $g['title'] }}</h3>
                                                            <p>{{ $g['sub'] }}</p>
                                                        </div>
                                                    </div>

                                                    <div class="pt-grid">
                                                        @foreach ($g['items'] as $it)
                                                            <label class="pt-card" for="pt-{{ $it['key'] }}">
                                                                <div class="pt-top">
                                                                    <span class="pt-ico">{!! $svg($it['icon']) !!}</span>
                                                                    <div>
                                                                        <div class="pt-label">{{ $it['label'] }}</div>
                                                                        <span class="pt-tag">{{ $it['tag'] }}</span>
                                                                    </div>
                                                                </div>

                                                                <p class="pt-desc">Konfigurasi [{{ $it['label'] }}] {{ $it['sub'] }}, maka otomatis poin akan ditambahkan di {{ strtolower($g['title']) }} pada menu detail siswa.</p>

                                                                <div class="pt-field">
                                                                    <input type="number" id="pt-{{ $it['key'] }}" name="key[{{ getConfig($it['key'], 'id') }}]"
                                                                        value="{{ getConfig($it['key']) }}" placeholder="0">
                                                                    <span class="pt-unit">POIN</span>
                                                                </div>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </section>
                                            @endforeach

                                            <div class="pt-foot">
                                                <div class="pt-hint">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                                    Perubahan berlaku untuk absensi berikutnya.
                                                </div>
                                                @if (\App\Support\Rbac::can('edit'))
                                                    <button type="submit" class="pt-save">
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                                        Simpan
                                                    </button>
                                                @endif
                                            </div>
                                        </form>
                                        
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box accordion-item">
                        <div id="faq-cerita-alumni" class="accordion-header">
                            <button class="accordion-button flex" type="button" data-accordion-toggle
                                data-tw-target="#cerita_alumni" aria-expanded="false" aria-controls="cerita_alumni">
                                <div>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book-user">
                                        <path d="M15 13a3 3 0 1 0-6 0" />
                                        <path
                                            d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" />
                                        <circle cx="12" cy="8" r="2" />
                                    </svg>
                                </div>
                                <div class="ml-3 text-lg">
                                    CERITA ALUMNI
                                </div>
                            </button>
                        </div>
                        <div id="cerita_alumni" class="accordion-collapse collapse" aria-labelledby="faq-cerita-alumni"
                            data-accordion-parent="#faq-accordion-2">
                            <div class="accordion-body leading-relaxed">
                                <div class="grid grid-cols-12 gap-5 mt-5">
                                    <div class="col-span-12">
                                        @if (\App\Support\Rbac::can('create'))
                                            <button class="btn btn-sm btn-success" data-tw-toggle="modal"
                                                data-tw-target="#modal-add-cerita-alumni">Tambah Cerita Alumni</button>
                                        @endif
                                        {{ $portalCeritaAlumniDataTable->table() }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                </div>
            </div>
        </div>
    </div>
@endsection