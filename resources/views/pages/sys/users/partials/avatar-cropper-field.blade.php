{{-- Field foto dengan crop & resize di browser. Param: $prefix (wajib, unik per form), $label, $name, $default, $size --}}
@php
    $name    = $name ?? 'avatar';
    $label   = $label ?? 'Foto';
    $default = $default ?? asset('storage/avatar/user.png');
    $size    = $size ?? 160;
@endphp
<div class="mt-3">
    <label for="{{ $prefix }}-avatar" class="form-label">{{ $label }}</label>

    <div class="image-fit rounded-md overflow-hidden" style="width:{{ $size }}px;height:{{ $size }}px">
        <img id="{{ $prefix }}-avatar-preview" src="{{ $default }}" data-default="{{ $default }}" alt="Foto">
    </div>

    {{-- area crop: tampil menggantikan preview selama foto dipotong --}}
    <div id="{{ $prefix }}-crop-wrap" style="display:none">
        <div style="height:260px;overflow:hidden;background:#f1f5f9;border-radius:6px">
            <img id="{{ $prefix }}-crop-img" alt="Crop" style="display:block;max-width:100%">
        </div>
        <div class="text-slate-500 text-xs mt-2">Geser foto dan atur kotak untuk memilih bagian yang dipakai.</div>
        <div class="flex gap-2 mt-3">
            <button type="button" class="btn btn-primary btn-sm avatar-crop-apply" data-prefix="{{ $prefix }}">Potong &amp; Pakai</button>
            <button type="button" class="btn btn-outline-secondary btn-sm avatar-crop-cancel" data-prefix="{{ $prefix }}">Batal</button>
        </div>
    </div>
    <div id="{{ $prefix }}-avatar-info" class="form-help mt-2"></div>

    <input type="file" id="{{ $prefix }}-avatar" name="{{ $name }}" class="form-control avatar-crop-input mt-2"
           accept="image/jpeg,image/png,image/webp" data-prefix="{{ $prefix }}">
    <div class="form-help">JPG, PNG, atau WEBP. Foto dipotong persegi di preview, lalu diperkecil otomatis di browser (maks. 1 MB) sebelum diunggah.</div>
    <div class="form-help text-danger err err-{{ $name }}"></div>
</div>
