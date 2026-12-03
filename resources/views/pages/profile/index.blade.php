@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('css')
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            function errorText(err) {
                var json = err.responseJSON || {};
                if (err.status === 429) {
                    return 'Terlalu banyak percobaan. Silakan coba lagi beberapa saat lagi.';
                }
                return json.message || json.error || 'Terjadi kesalahan.';
            }

            function showErrors($form, err) {
                var json = err.responseJSON || {};
                if (err.status === 422 && json.errors) {
                    $.each(json.errors, function(key, value) {
                        $form.find('.err-' + key).text(value[0]);
                    });
                } else {
                    Swal.fire('Gagal', errorText(err), 'error');
                }
            }

            // Preview foto sebelum disimpan
            $('#input-avatar').on('change', function() {
                var file = this.files && this.files[0];
                if (file) {
                    $('#avatar-preview').attr('src', URL.createObjectURL(file));
                }
            });

            // ===== Update profile =====
            $('#form-profile').on('submit', function(e) {
                e.preventDefault();
                var $form = $(this);
                var $btn = $('#btn-profile');
                $form.find('.err').text('');
                $btn.prop('disabled', true).text('Menyimpan...');

                $.ajax({
                    type: 'POST',
                    url: '{{ route('profile.update') }}',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    cache: false,
                    success: function(response) {
                        if (response.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(function() {
                                // muat ulang agar foto/username di header ikut berubah
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Gagal', response.message, 'error');
                        }
                    },
                    error: function(err) {
                        showErrors($form, err);
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('Simpan Profile');
                    }
                });
            });

            // ===== Ganti password =====
            $('#form-password').on('submit', function(e) {
                e.preventDefault();
                var $form = $(this);
                var $btn = $('#btn-password');
                $form.find('.err').text('');
                $btn.prop('disabled', true).text('Menyimpan...');

                $.ajax({
                    type: 'POST',
                    url: '{{ route('profile.password') }}',
                    data: $form.serialize(),
                    success: function(response) {
                        if (response.status) {
                            $form[0].reset();
                            $('#show-password').prop('checked', false).trigger('change');
                            Swal.fire('Berhasil', response.message, 'success');
                        } else {
                            Swal.fire('Gagal', response.message, 'error');
                        }
                    },
                    error: function(err) {
                        showErrors($form, err);
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('Ganti Password');
                    }
                });
            });

            // Tampilkan / sembunyikan isi 3 kolom password sekaligus
            $('#show-password').on('change', function() {
                $('#form-password input.pw').attr('type', this.checked ? 'text' : 'password');
            });
        });
    </script>
@endsection

@section('content')
    <div class="content">
        <div class="intro-y flex items-center mt-8">
            <h2 class="text-lg font-medium mr-auto">Profile Saya</h2>
        </div>

        <div class="grid grid-cols-12 gap-6 mt-5">
            {{-- ===== Data profile ===== --}}
            <div class="intro-y col-span-12 lg:col-span-6">
                <div class="box p-5">
                    <h3 class="font-medium text-base border-b border-slate-200/60 pb-4 mb-5">Data Profile</h3>

                    <form id="form-profile" enctype="multipart/form-data" method="post" autocomplete="off">
                        @csrf
                        <div class="flex items-center mb-5">
                            <div class="w-20 h-20 rounded-full overflow-hidden shadow-lg image-fit">
                                <img id="avatar-preview" alt="Foto profile"
                                    src="{{ $data->avatar_url }}">
                            </div>
                            <div class="ml-4 flex-1">
                                <label for="input-avatar" class="form-label">Foto (Opsional)</label>
                                <input type="file" id="input-avatar" name="avatar" class="form-control"
                                    accept=".png,.jpg,.jpeg,.webp">
                                <div class="form-help">Max: 2MB, Format: PNG, JPG, JPEG, WEBP</div>
                                <div class="form-help text-danger err err-avatar"></div>
                            </div>
                        </div>

                        <div>
                            <label for="input-username" class="form-label">Username</label>
                            <input id="input-username" name="username" type="text" class="form-control"
                                placeholder="Username" value="{{ $data->username }}">
                            <div class="form-help text-danger err err-username"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-email" class="form-label">Email</label>
                            <input id="input-email" name="email" type="email" class="form-control"
                                placeholder="Email" value="{{ $data->email }}">
                            <div class="form-help">Email juga dipakai untuk login.</div>
                            <div class="form-help text-danger err err-email"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-phone_number" class="form-label">No. Telepon (Opsional)</label>
                            <input id="input-phone_number" name="phone_number" type="text" class="form-control"
                                placeholder="08xxxxxxxxxx" value="{{ $data->phone_number }}">
                            <div class="form-help text-danger err err-phone_number"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-gender" class="form-label">Jenis Kelamin</label>
                            <select name="gender" id="input-gender" class="form-control">
                                <option value="male" @selected($data->gender === 'male')>Laki-laki</option>
                                <option value="female" @selected($data->gender === 'female')>Perempuan</option>
                            </select>
                            <div class="form-help text-danger err err-gender"></div>
                        </div>

                        <div class="mt-5">
                            <button type="submit" id="btn-profile" class="btn btn-custom-warning w-40">Simpan
                                Profile</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ===== Ganti password ===== --}}
            <div class="intro-y col-span-12 lg:col-span-6">
                <div class="box p-5">
                    <h3 class="font-medium text-base border-b border-slate-200/60 pb-4 mb-5">Ganti Password</h3>

                    <form id="form-password" method="post" autocomplete="off">
                        @csrf
                        <div>
                            <label for="input-old_password" class="form-label">Password Lama</label>
                            <input id="input-old_password" name="old_password" type="password"
                                class="form-control pw" placeholder="Password lama" autocomplete="current-password">
                            <div class="form-help text-danger err err-old_password"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-new_password" class="form-label">Password Baru</label>
                            <input id="input-new_password" name="new_password" type="password"
                                class="form-control pw" placeholder="Minimal 8 karakter" autocomplete="new-password">
                            <div class="form-help text-danger err err-new_password"></div>
                        </div>

                        <div class="mt-3">
                            <label for="input-new_password_confirmation" class="form-label">Konfirmasi Password
                                Baru</label>
                            <input id="input-new_password_confirmation" name="new_password_confirmation"
                                type="password" class="form-control pw" placeholder="Ulangi password baru"
                                autocomplete="new-password">
                            <div class="form-help text-danger err err-new_password_confirmation"></div>
                        </div>

                        <div class="form-check mt-4">
                            <input id="show-password" class="form-check-input" type="checkbox">
                            <label class="form-check-label" for="show-password">Tampilkan password</label>
                        </div>

                        <div class="mt-5">
                            <button type="submit" id="btn-password" class="btn btn-custom-warning w-40">Ganti
                                Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection