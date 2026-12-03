<?php

namespace App\Http\Controllers\Sys;

use App\Helpers\ResponderHelper;
use App\Models\Sys\Role;
use App\Support\Rbac;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    use ResponderHelper;

    protected $viewDir = 'pages.sys.roles.';

    /** Halaman matriks hak akses sebuah role. */
    public function edit(string $id)
    {
        $role = Role::findOrFail($id);

        Rbac::syncPermissions();            // pastikan permission menu terbaru sudah ada
        $acl = Rbac::syncRole($role);       // pastikan role spatie-nya ada

        $granted = $acl->permissions()->pluck('name')->all();
        $custom  = Permission::query()
            ->where('guard_name', Rbac::GUARD)
            ->whereNotIn('name', Rbac::permissionNames())
            ->orderBy('name')
            ->pluck('name')
            ->all();
        $custom = [];

        return view($this->viewDir . 'permissions', [
            'title'   => 'Hak Akses',
            'role'    => $role,
            'groups'  => Rbac::grouped(),
            'actions' => Rbac::ACTIONS,
            'granted' => $granted,
            'custom'  => $custom,
            'locked'  => (bool) $role->is_main,
        ]);
    }

    /** Simpan permission untuk role. */
    public function update(Request $request, string $id)
    {
        $role = Role::findOrFail($id);

        if ($role->is_main) {
            return $this->responseFailed('Role utama memiliki akses penuh dan tidak dapat diubah.', 403);
        }

        $request->validate([
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:255'],
        ]);

        $valid = Permission::query()
            ->where('guard_name', Rbac::GUARD)
            ->whereIn('name', $request->input('permissions', []))
            ->pluck('name')
            ->all();

        // Aksi tambah/ubah/hapus tanpa "lihat" tidak berguna -> otomatis sertakan view
        $names = $valid;
        foreach ($valid as $name) {
            if (preg_match('/^(.+)\.(create|edit|delete)$/', $name, $m)) {
                $names[] = $m[1] . '.view';
            }
        }

        $names = Permission::query()
            ->where('guard_name', Rbac::GUARD)
            ->whereIn('name', array_unique($names))
            ->pluck('name')
            ->all();

        Rbac::syncRole($role)->syncPermissions($names);

        return $this->responseSuccess(200, 'Hak akses berhasil disimpan.', ['total' => count($names)]);
    }

    /** Tombol "Sinkron menu": buat permission untuk menu baru. */
    public function sync(Request $request)
    {
        $result = Rbac::syncPermissions($request->boolean('prune'));

        return $this->responseSuccess(
            200,
            count($result['created']) . ' permission baru, ' . count($result['pruned']) . ' dihapus.',
            $result
        );
    }
}
