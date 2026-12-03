{{--
    Form akun login + role permission untuk Guru & Staff.
    Param: $p = prefix id ("add" / "edit"), $accountRoles, $canManageAccount
    Field: create_account, account_username, account_password, account_password_confirmation,
           account_role_id, account_status
--}}
@if ($canManageAccount ?? false)
<style>
    .acc-box{margin-top:24px;border:1.5px solid #e2e8f0;border-radius:18px;background:#fff;overflow:hidden}
    .acc-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;background:linear-gradient(180deg,#fff,#f8fafc);border-bottom:1px solid #e2e8f0}
    .acc-title{display:flex;align-items:center;gap:12px}
    .acc-ico{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:#e0e7ff;color:#3730a3}
    .acc-title b{display:block;font-size:15px;color:#0f172a}
    .acc-title small{color:#64748b;font-size:12.5px}
    .acc-switch{position:relative;display:inline-block;width:48px;height:27px;flex:none}
    .acc-switch input{opacity:0;width:0;height:0}
    .acc-switch span{position:absolute;inset:0;cursor:pointer;border-radius:99px;background:#cbd5e1;transition:.2s}
    .acc-switch span::before{content:"";position:absolute;left:3px;top:3px;width:21px;height:21px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:.2s}
    .acc-switch input:checked + span{background:#059669}
    .acc-switch input:checked + span::before{transform:translateX(21px)}
    .acc-switch input:focus-visible + span{outline:3px solid rgba(5,150,105,.35);outline-offset:2px}
    .acc-body{padding:20px;display:none}
    .acc-box.is-on .acc-body{display:block}
    .acc-perm{margin-top:16px;border:1px dashed #cbd5e1;border-radius:14px;background:#f8fafc;padding:14px 16px}
    .acc-perm-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
    .acc-perm-head b{font-size:13px;color:#0f172a}
    .acc-perm-head a{font-size:12.5px;font-weight:600;color:#1d4ed8}
    .acc-perm-empty{font-size:13px;color:#64748b;margin-top:6px}
    .acc-perm-list{margin-top:10px;max-height:240px;overflow:auto;display:grid;gap:12px}
    .acc-grp-t{font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#64748b;margin-bottom:6px}
    .acc-mod{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 10px;border-radius:10px;background:#fff;border:1px solid #e8eef7;margin-bottom:5px;font-size:13px}
    .acc-mod .a{display:flex;gap:4px;flex:none}
    .acc-tag{font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:99px}
    .acc-tag.on{background:#d1fae5;color:#047857}
    .acc-tag.off{background:#f1f5f9;color:#94a3b8;text-decoration:line-through}
    .acc-super{display:inline-block;margin-top:8px;padding:4px 12px;border-radius:99px;background:#fef3c7;color:#b45309;font-size:12px;font-weight:800}
</style>

<div class="acc-box" id="acc-{{ $p }}">
    <div class="acc-head">
        <div class="acc-title">
            <span class="acc-ico">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <div>
                <b>Akun Login &amp; Hak Akses</b>
                <small>Aktifkan agar guru/staff ini bisa masuk ke sistem sesuai role.</small>
            </div>
        </div>
        <label class="acc-switch" title="Aktifkan akun login">
            <input type="checkbox" id="input-{{ $p }}-create_account" name="create_account" value="1">
            <span></span>
        </label>
    </div>

    <div class="acc-body">
        <div class="grid grid-cols-12 gap-x-6">
            <div class="intro-y col-span-12 lg:col-span-6">
                <label for="input-{{ $p }}-account_username" class="form-label">Username</label>
                <input id="input-{{ $p }}-account_username" name="account_username" type="text" class="form-control" placeholder="Username untuk login" autocomplete="off">
                <div class="form-help text-danger err err-account_username"></div>
            </div>
            <div class="intro-y col-span-12 lg:col-span-6">
                <label for="input-{{ $p }}-account_status" class="form-label">Status Akun</label>
                <select id="input-{{ $p }}-account_status" name="account_status" class="form-control">
                    <option value="active">Aktif</option>
                    <option value="inactive">Tidak Aktif</option>
                    <option value="out">Keluar</option>
                </select>
                <div class="form-help text-danger err err-account_status"></div>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-x-6 mt-3">
            <div class="intro-y col-span-12 lg:col-span-6">
                <label for="input-{{ $p }}-account_password" class="form-label">Password{{ $p === 'edit' ? ' (Opsional)' : '' }}</label>
                <input id="input-{{ $p }}-account_password" name="account_password" type="password" class="form-control" autocomplete="new-password"
                       placeholder="{{ $p === 'edit' ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}">
                <div class="form-help text-danger err err-account_password"></div>
            </div>
            <div class="intro-y col-span-12 lg:col-span-6">
                <label for="input-{{ $p }}-account_password_confirmation" class="form-label">Konfirmasi Password</label>
                <input id="input-{{ $p }}-account_password_confirmation" name="account_password_confirmation" type="password" class="form-control" autocomplete="new-password" placeholder="Ulangi password">
            </div>
        </div>

        <div class="mt-3">
            <label for="input-{{ $p }}-account_role_id" class="form-label">Role (Hak Akses)</label>
            <select id="input-{{ $p }}-account_role_id" name="account_role_id" class="form-control">
                <option value="">-- Pilih Role --</option>
                @foreach ($accountRoles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
            <div class="form-help text-danger err err-account_role_id"></div>
        </div>

        <div class="acc-perm" id="acc-{{ $p }}-perm">
            <div class="acc-perm-head">
                <b>Hak akses role</b>
                <a href="#" class="acc-perm-edit" target="_blank" rel="noopener" style="display:none">Atur hak akses role &rarr;</a>
            </div>
            <div class="acc-perm-empty">Pilih role untuk melihat menu yang bisa diakses.</div>
            <div class="acc-perm-list"></div>
        </div>
    </div>
</div>

<script>
(function (p) {
    var box   = document.getElementById('acc-' + p);
    var sw    = document.getElementById('input-' + p + '-create_account');
    var role  = document.getElementById('input-' + p + '-account_role_id');
    var perm  = document.getElementById('acc-' + p + '-perm');
    if (!box || !sw || !role) { return; }
    var empty = perm.querySelector('.acc-perm-empty'), list = perm.querySelector('.acc-perm-list'), link = perm.querySelector('.acc-perm-edit');
    var URL_PERM = '{{ route($route . ".role-permissions", ":id") }}';
    var URL_EDIT = '{{ route("sys.roles.permissions", ":id") }}';
    var LABEL = { view: 'Lihat', create: 'Tambah', edit: 'Ubah', delete: 'Hapus' };
    var token = 0;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function toggle() { box.classList.toggle('is-on', sw.checked); }

    function renderPerm(d) {
        list.innerHTML = '';
        if (d.super) {
            empty.innerHTML = '<span class="acc-super">AKSES PENUH</span><div style="margin-top:6px">Role utama memiliki seluruh hak akses.</div>';
            return;
        }
        if (!d.groups.length) { empty.textContent = 'Role ini belum memiliki hak akses apa pun.'; return; }
        empty.textContent = d.total + ' hak akses aktif pada role "' + d.role + '".';
        list.innerHTML = d.groups.map(function (g) {
            return '<div><div class="acc-grp-t">' + esc(g.group) + '</div>' + g.items.map(function (m) {
                return '<div class="acc-mod"><span>' + esc(m.label) + '</span><span class="a">' + m.actions.map(function (a) {
                    return '<span class="acc-tag ' + (a.on ? 'on' : 'off') + '">' + LABEL[a.key] + '</span>';
                }).join('') + '</span></div>';
            }).join('') + '</div>';
        }).join('');
    }

    function loadPerm() {
        var id = role.value, my = ++token;
        list.innerHTML = '';
        link.style.display = 'none';
        if (!id) { empty.textContent = 'Pilih role untuk melihat menu yang bisa diakses.'; return; }
        empty.textContent = 'Memuat hak akses...';
        $.ajax({ type: 'GET', url: URL_PERM.replace(':id', id) }).done(function (d) {
            if (my !== token) { return; }
            renderPerm(d);
            if (d.can_edit && !d.super) { link.href = URL_EDIT.replace(':id', id); link.style.display = ''; }
        }).fail(function () { if (my === token) { empty.textContent = 'Gagal memuat hak akses role.'; } });
    }

    sw.addEventListener('change', toggle);
    $(role).on('change', loadPerm);

    // dipanggil dari add()/edit() untuk mengisi / mereset form
    window['personnelAccount_' + p] = function (acc) {
        sw.checked = !!acc;
        $('#input-' + p + '-account_username').val(acc ? acc.username : '');
        $('#input-' + p + '-account_status').val(acc ? acc.status : 'active');
        $('#input-' + p + '-account_password, #input-' + p + '-account_password_confirmation').val('');
        role.value = acc && acc.role_id ? String(acc.role_id) : '';
        toggle();
        loadPerm();
    };
    toggle();
})('{{ $p }}');
</script>
@endif
