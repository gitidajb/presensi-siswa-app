{{-- Field form user. Param: $p = prefix id ("add" / "edit"), $roles, $personnels --}}
<div>
    <label for="input-{{ $p }}-username" class="form-label">Username</label>
    <input id="input-{{ $p }}-username" name="username" type="text" class="form-control" placeholder="Username" autocomplete="off">
    <div class="form-help text-danger err err-username"></div>
</div>

<div class="mt-3">
    <label for="input-{{ $p }}-email" class="form-label">Email</label>
    <input id="input-{{ $p }}-email" name="email" type="email" class="form-control" placeholder="Email" autocomplete="off">
    <div class="form-help text-danger err err-email"></div>
</div>

<div class="mt-3">
    <label for="input-{{ $p }}-phone_number" class="form-label">No. Telepon (Opsional)</label>
    <input id="input-{{ $p }}-phone_number" name="phone_number" type="text" class="form-control" placeholder="08xxxxxxxxxx">
    <div class="form-help text-danger err err-phone_number"></div>
</div>

<div class="grid grid-cols-12 gap-3 mt-3">
    <div class="col-span-6">
        <label for="input-{{ $p }}-gender" class="form-label">Jenis Kelamin</label>
        <select name="gender" class="form-control" id="input-{{ $p }}-gender">
            <option value="male">Laki-laki</option>
            <option value="female">Perempuan</option>
        </select>
        <div class="form-help text-danger err err-gender"></div>
    </div>
    <div class="col-span-6">
        <label for="input-{{ $p }}-status" class="form-label">Status</label>
        <select name="status" class="form-control" id="input-{{ $p }}-status">
            <option value="active">Aktif</option>
            <option value="inactive">Tidak Aktif</option>
            <option value="out">Keluar</option>
        </select>
        <div class="form-help text-danger err err-status"></div>
    </div>
</div>

<div class="mt-3">
    <label for="input-{{ $p }}-role_id" class="form-label">Role</label>
    <select name="role_id" class="form-control" id="input-{{ $p }}-role_id">
        <option value="">-- Pilih Role --</option>
        @foreach ($roles as $role)
            <option value="{{ $role->id }}">{{ $role->name }}</option>
        @endforeach
    </select>
    <div class="form-help text-danger err err-role_id"></div>
</div>

<div class="mt-3">
    <label for="input-{{ $p }}-personnel_id" class="form-label">Personnel (Opsional)</label>
    <select name="personnel_id" class="form-control" id="input-{{ $p }}-personnel_id">
        <option value="">-- Pilih Personnel --</option>
        @foreach ($personnels as $personnel)
            <option value="{{ $personnel->id }}">{{ $personnel->name }}</option>
        @endforeach
    </select>
    <div class="form-help text-danger err err-personnel_id"></div>
</div>

<div class="mt-3">
    <label for="input-{{ $p }}-password" class="form-label">Password{{ $p === 'edit' ? ' (Opsional)' : '' }}</label>
    <input id="input-{{ $p }}-password" name="password" type="password" class="form-control"
           placeholder="{{ $p === 'edit' ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 8 karakter' }}" autocomplete="new-password">
    <div class="form-help text-danger err err-password"></div>
</div>

@include('pages.sys.users.partials.avatar-cropper-field', ['prefix' => 'user-' . $p, 'label' => 'Foto (Opsional)', 'name' => 'avatar'])
@include('pages.sys.users.partials.avatar-cropper-script')