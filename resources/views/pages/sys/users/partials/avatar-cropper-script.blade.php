{{-- Script crop + resize foto di browser (Cropper.js dimuat saat pertama dipakai). Cukup di-include; aman dipanggil berulang. --}}
@once
<script>
// Crop + resize foto di browser sebelum diunggah (dipakai module student & users).
// Konvensi id per form (prefix): {prefix}-avatar (input file), {prefix}-avatar-preview (img, opsional data-default),
// {prefix}-crop-wrap, {prefix}-crop-img, {prefix}-avatar-info. Input file diberi class .avatar-crop-input + data-prefix.
// Crop tampil di area preview. File asli tidak pernah dikirim: input file diganti dengan hasil potongan
// persegi (JPG) yang dikompres sampai <= MAX_BYTES (1 MB, jauh di bawah batas 2 MB).
// Server tetap memvalidasi ulang lewat ImageUploadService.
window.AvatarCropper = {
    MAX_BYTES: 1024 * 1024,           // target ukuran hasil: <= 1 MB
    MAX_SIDE: 1280,                   // sisi hasil (px); foto lebih kecil tidak diperbesar
    MIN_SIDE: 400,                    // tidak diperkecil di bawah ini saat mengejar target ukuran
    START_QUALITY: 0.92,
    MIN_QUALITY: 0.6,
    MAX_ORIGINAL: 15 * 1024 * 1024,   // batas file asli yang boleh dipilih
    CSS: 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css',
    JS:  'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js',
    _loading: null,
    _state: {},                       // prefix -> { cropper, objectUrl, previewUrl }

    load: function () {
        var self = this;
        if (window.Cropper) { return Promise.resolve(); }
        if (self._loading) { return self._loading; }

        self._loading = new Promise(function (resolve, reject) {
            var css = document.createElement('link');
            css.rel = 'stylesheet'; css.href = self.CSS;
            document.head.appendChild(css);

            var js = document.createElement('script');
            js.src = self.JS;
            js.onload = resolve;
            js.onerror = function () { self._loading = null; reject(new Error('Cropper.js gagal dimuat')); };
            document.head.appendChild(js);
        });

        return self._loading;
    },

    $: function (prefix, part) { return $('#' + prefix + '-' + part); },

    fmtSize: function (bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(2) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    },

    isCropping: function (prefix) { return !!(this._state[prefix] && this._state[prefix].cropper); },

    /** Tutup area crop & kembali menampilkan preview */
    close: function (prefix) {
        var st = this._state[prefix];
        if (st) {
            if (st.cropper) { st.cropper.destroy(); }
            if (st.objectUrl) { URL.revokeObjectURL(st.objectUrl); }
            st.cropper = null; st.objectUrl = null;
        }
        this.$(prefix, 'crop-wrap').hide();
        this.$(prefix, 'avatar-preview').closest('.image-fit').show();
    },

    /** Mulai crop: foto tampil di area preview */
    open: function (input, file) {
        var self = this, prefix = $(input).data('prefix');

        self.close(prefix);
        self._state[prefix] = self._state[prefix] || {};
        var st = self._state[prefix];

        input.value = '';   // file asli tidak ikut terkirim; hanya hasil crop yang akan dimasukkan kembali
        self.$(prefix, 'avatar-info').text('');

        st.objectUrl = URL.createObjectURL(file);

        self.load().then(function () {
            var img = self.$(prefix, 'crop-img')[0];

            self.$(prefix, 'avatar-preview').closest('.image-fit').hide();
            self.$(prefix, 'crop-wrap').show();

            img.onload = function () {
                st.cropper = new Cropper(img, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    background: false,
                    responsive: true,
                    checkOrientation: true   // orientasi EXIF dikoreksi
                });
            };
            img.src = st.objectUrl;
        }).catch(function () {
            // Cropper tidak tersedia (mis. tanpa internet): pakai foto apa adanya, server yang memperkecil
            self.close(prefix);
            self.setInputFile(input, file);
            var reader = new FileReader();
            reader.onload = function (e) { self.$(prefix, 'avatar-preview').attr('src', e.target.result); };
            reader.readAsDataURL(file);
            self.$(prefix, 'avatar-info').text('Crop tidak tersedia, foto dikirim apa adanya (' + self.fmtSize(file.size) + ').');
        });
    },

    toBlob: function (canvas, quality) {
        return new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', quality); });
    },

    /** Potong sesuai kotak, lalu perkecil/kompres sampai <= MAX_BYTES */
    apply: async function (prefix) {
        var self = this, st = self._state[prefix];
        if (!st || !st.cropper) { return; }

        var $btn = $('.avatar-crop-apply[data-prefix="' + prefix + '"]').prop('disabled', true).text('Memproses...');

        try {
            var d = st.cropper.getData(true);
            var side = Math.max(1, Math.min(self.MAX_SIDE, Math.round(Math.min(d.width, d.height))));   // tidak memperbesar
            var quality = self.START_QUALITY, blob = null, canvas = null;

            for (var i = 0; i < 15; i++) {
                canvas = st.cropper.getCroppedCanvas({
                    width: side, height: side,
                    fillColor: '#fff',                 // PNG transparan -> latar putih (hasil JPG)
                    imageSmoothingQuality: 'high'
                });
                blob = await self.toBlob(canvas, quality);

                if (!blob || blob.size <= self.MAX_BYTES) { break; }

                if (quality > self.MIN_QUALITY) {
                    quality = Math.max(self.MIN_QUALITY, quality - 0.08);
                } else {
                    var next = Math.round(side * 0.85);
                    if (next < self.MIN_SIDE) { break; }   // sudah sekecil yang diizinkan
                    side = next;
                }
            }

            if (!blob) { throw new Error('Gagal membuat foto'); }

            var input = $('#' + prefix + '-avatar')[0];
            var dt = new DataTransfer();
            dt.items.add(new File([blob], 'avatar.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
            input.files = dt.files;

            if (st.previewUrl) { URL.revokeObjectURL(st.previewUrl); }
            st.previewUrl = URL.createObjectURL(blob);

            self.close(prefix);
            self.$(prefix, 'avatar-preview').attr('src', st.previewUrl);
            self.$(prefix, 'avatar-info').text('Hasil: ' + canvas.width + ' × ' + canvas.height + ' px · ' + self.fmtSize(blob.size));
        } catch (e) {
            Swal.fire('Gagal', 'Foto tidak dapat diproses. Coba pilih foto lain.', 'error');
        } finally {
            $btn.prop('disabled', false).text('Potong & Pakai');
        }
    },

    /** Kembalikan area foto ke awal: tutup crop, kosongkan input, tampilkan foto $url (atau foto bawaan) */
    reset: function (prefix, url) {
        var st = this._state[prefix];
        this.close(prefix);
        if (st && st.previewUrl) { URL.revokeObjectURL(st.previewUrl); st.previewUrl = null; }

        $('#' + prefix + '-avatar').val('');
        this.$(prefix, 'avatar-info').text('');

        var $p = this.$(prefix, 'avatar-preview');
        $p.attr('src', url || $p.data('default') || $p.attr('src'));
    },

    cancel: function (prefix) {
        this.close(prefix);
        $('#' + prefix + '-avatar').val('');
        this.$(prefix, 'avatar-info').text('');
    }
};

$(document).on('change', '.avatar-crop-input', function () {
    var file = this.files[0];
    if (!file) { return; }

    // cek awal di browser (server tetap memvalidasi ulang hasil akhirnya)
    var okType = /^image\/(jpeg|png|webp)$/.test(file.type);
    if (!okType || file.size > AvatarCropper.MAX_ORIGINAL) {
        this.value = '';
        Swal.fire('Foto tidak valid', !okType ? 'Gunakan foto berformat JPG, PNG, atau WEBP.' : 'Ukuran foto maksimal 15 MB.', 'warning');
        return;
    }

    AvatarCropper.open(this, file);
});

$(document).on('click', '.avatar-crop-apply', function () { AvatarCropper.apply($(this).data('prefix')); });
$(document).on('click', '.avatar-crop-cancel', function () { AvatarCropper.cancel($(this).data('prefix')); });

// Jangan simpan selagi foto masih dalam proses crop (kalau tidak, foto yang dipilih diam-diam tidak ikut tersimpan)
document.addEventListener('submit', function (e) {
    var pending = Object.keys(AvatarCropper._state).some(function (p) {
        return AvatarCropper.isCropping(p) && e.target.contains(document.getElementById(p + '-avatar'));
    });
    if (pending) {
        e.preventDefault();
        e.stopImmediatePropagation();
        Swal.fire('Foto belum dipotong', 'Klik "Potong & Pakai" atau "Batal" pada foto sebelum menyimpan.', 'warning');
    }
}, true);
</script>
@endonce
