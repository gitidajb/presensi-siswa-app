<?php

namespace App\Support;

use App\Models\Sys\Role as SysRole;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as AclRole;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pusat logika RBAC.
 *
 * - Daftar permission DIBANGUN OTOMATIS dari mainMenu() (Helpers.php):
 *   setiap menu yang punya 'route' => permission "{route}.view|create|edit|delete".
 * - sys_roles tetap jadi master role (users.role_id); tiap sys_role dicerminkan
 *   ke tabel spatie (acl_roles) dengan id yang sama.
 */
class Rbac
{
    public const GUARD = 'web';

    /** Route yang selalu boleh diakses dan tidak dibuatkan permission. */
    public const ALWAYS_ALLOWED = ['home'];

    public const ACTIONS = [
        'view'   => 'Lihat',
        'create' => 'Tambah',
        'edit'   => 'Ubah',
        'delete' => 'Hapus',
    ];

    protected static ?array $leaves = null;
    protected static ?array $sort_ordered = null;
    protected static array $superCache = [];
    protected static ?bool $ready = null;
    protected static ?bool $flatMenu = null;
    protected static ?array $prefixMap = null;

    /**
     * Modul yang punya route tetapi belum ada di sidebar. Tetap dikenai permission
     * (muncul di matriks hak akses pada grup "Tanpa Menu") supaya tidak terbuka untuk semua user.
     */
    public const EXTRA_MODULES = [
        'edu.session-time'    => 'Jam Pelajaran',
        'edu.schedule'        => 'Jadwal Pelajaran',
        'edu.teacher-journal' => 'Jurnal Guru',
    ];

    /**
     * Batas jumlah parent menu (group level teratas) yang boleh dilihat user.
     * Jika jumlah parent < batas ini, menu ditampilkan datar (tanpa dropdown).
     * Jika >= batas ini, menu tampil normal (dropdown).
     */
    public const FLAT_MENU_THRESHOLD = 3;

    // ------------------------------------------------------------------
    // MENU -> PERMISSION
    // ------------------------------------------------------------------

    /** Semua menu "daun" (yang punya route) dari mainMenu(), keyed by route. */
    public static function leaves(): array
    {
        if (static::$leaves !== null) {
            return static::$leaves;
        }

        $out = [];
        static::walk(mainMenu(), [], $out);

        // foreach (static::EXTRA_MODULES as $route => $label) {
        //     $out[$route] ??= [
        //         'route'   => $route,
        //         'label'   => $label,
        //         'group'   => 'Tanpa Menu',
        //         'actions' => array_keys(static::ACTIONS),
        //         'covers'  => [],
        //     ];
        // }

        return static::$leaves = $out;
    }

    protected static function walk(array $nodes, array $path, array &$out): void
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }

            if (isset($node['items']) && is_array($node['items'])) {
                $next = !empty($node['label']) ? array_merge($path, [$node['label']]) : $path;
                static::walk($node['items'], $next, $out);
                continue;
            }

            $route = $node['route'] ?? null;
            if (!$route || in_array($route, static::ALWAYS_ALLOWED, true) || isset($out[$route])) {
                continue;
            }

            // Menu boleh membatasi aksi: 'actions' => ['view', 'edit']
            $allowed = $node['actions'] ?? array_keys(static::ACTIONS);
            $actions = array_values(array_intersect(array_keys(static::ACTIONS), $allowed));
            if (!in_array('view', $actions, true)) {
                array_unshift($actions, 'view');
            }

            $out[$route] = [
                'route'   => $route,
                'label'   => $node['label'] ?? $route,
                'group'   => $path ? implode(' › ', $path) : 'Umum',
                'actions' => $actions,
                // Prefix route lain yang ikut dikontrol permission menu ini
                // (mis. route 'core.card-template.store' untuk menu 'core.card-template.index')
                'covers'  => array_values((array) ($node['covers'] ?? [])),
            ];
        }
    }

    /** Menu dikelompokkan per group untuk matriks. */
    public static function grouped(): array
    {
        $groups = [];
        foreach (static::leaves() as $leaf) {
            $groups[$leaf['group']][] = $leaf;
        }

        return $groups;
    }

    /** Semua nama permission yang diturunkan dari menu. */
    public static function permissionNames(): array
    {
        $names = [];
        foreach (static::leaves() as $leaf) {
            foreach ($leaf['actions'] as $action) {
                $names[] = $leaf['route'] . '.' . $action;
            }
        }

        return $names;
    }

    /** Buat permission yang belum ada. $prune = hapus permission menu yang menunya sudah tidak ada. */
    public static function syncPermissions(bool $prune = false): array
    {
        $needed   = static::permissionNames();
        $existing = Permission::query()->where('guard_name', static::GUARD)->pluck('name')->all();
        $missing  = array_values(array_diff($needed, $existing));

        if ($missing) {
            $now = now();
            Permission::query()->insert(array_map(fn ($name) => [
                'name'       => $name,
                'guard_name' => static::GUARD,
                'created_at' => $now,
                'updated_at' => $now,
            ], $missing));
        }

        $pruned = [];
        if ($prune) {
            $pruned = array_values(array_filter(
                array_diff($existing, $needed),
                fn ($name) => (bool) preg_match('/\.(view|create|edit|delete)$/', $name)
            ));
            if ($pruned) {
                Permission::query()->where('guard_name', static::GUARD)->whereIn('name', $pruned)->delete();
            }
        }

        if ($missing || $pruned) {
            static::forgetCache();
        }

        return ['created' => $missing, 'pruned' => $pruned];
    }

    // ------------------------------------------------------------------
    // ROUTE -> PERMISSION (dipakai middleware)
    // ------------------------------------------------------------------

    /** Peta prefix route -> route menu (leaf), diurutkan dari prefix paling spesifik. */
    protected static function prefixMap(): array
    {
        if (static::$prefixMap !== null) {
            return static::$prefixMap;
        }

        $map = [];
        foreach (static::leaves() as $leaf) {
            $map[$leaf['route']] = $leaf['route'];
            foreach ($leaf['covers'] ?? [] as $prefix) {
                $map[$prefix] = $leaf['route'];
            }
        }
        uksort_order($map, fn ($a, $b) => strlen($b) <=> strlen($a));

        return static::$prefixMap = $map;
    }

    /** Cari menu (leaf) yang mengontrol sebuah route. Null bila route tidak dibatasi. */
    public static function moduleForRoute(?string $name): ?string
    {
        return static::resolve($name)[0] ?? null;
    }

    /** @return array{0:string,1:string}|null [route menu, prefix yang cocok] */
    protected static function resolve(?string $name): ?array
    {
        if (!$name) {
            return null;
        }

        foreach (static::prefixMap() as $prefix => $leafRoute) {
            if ($name === $prefix || str_starts_with($name, $prefix . '.')) {
                return [$leafRoute, $prefix];
            }
        }

        return null;
    }

    /**
     * Tentukan permission yang dibutuhkan sebuah route.
     * Return null bila route tidak berada di bawah menu manapun (tidak dibatasi).
     */
    public static function permissionForRoute(?string $name, string $method = 'GET'): ?string
    {
        $found = static::resolve($name);
        if ($found === null) {
            return null;
        }
        [$leafRoute, $prefix] = $found;

        $suffix = $name === $prefix ? '' : substr($name, strlen($prefix) + 1);
        // Segmen akhir yang bermakna ('data' dan segmen kosong diabaikan: portal.medsos.post.data)
        $segments = array_values(array_filter(explode('.', $suffix), fn ($s) => $s !== '' && $s !== 'data'));
        $last     = (string) Arr::last($segments);
        $isRead   = in_array(strtoupper($method), ['GET', 'HEAD'], true);

        $action = match (true) {
            $last === '' && $isRead                                              => 'view',
            in_array($last, ['store', 'store-scan', 'create', 'add', 'post'], true) => 'create',
            in_array($last, ['edit', 'update'], true)                            => 'edit',
            in_array($last, ['destroy', 'delete'], true)                         => 'delete',
            default                                                              => $isRead ? 'view' : 'edit',
        };

        // Bila aksi tidak tersedia di menu itu, nama permission-nya tidak ada
        // sehingga hanya super admin yang lolos (aman secara default).
        return $leafRoute . '.' . $action;
    }

    // ------------------------------------------------------------------
    // PENGECEKAN AKSES
    // ------------------------------------------------------------------

    /** Super admin: role_id 1 atau role dengan is_main = 1. */
    public static function isSuper($user): bool
    {
        if (!$user) {
            return false;
        }

        $roleId = (int) ($user->role_id ?? 0);
        if ($roleId === 1) {
            return true;
        }

        return static::$superCache[$roleId] ??= (bool) SysRole::withoutGlobalScopes()
            ->whereKey($roleId)
            ->where('is_main', true)
            ->exists();
    }

    /** Apakah menu (item atau group) boleh tampil di sidebar untuk user login. */
    public static function canSeeMenu(array $menu): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        if (static::isSuper($user)) {
            return true;
        }

        if (isset($menu['items']) && is_array($menu['items'])) {
            foreach ($menu['items'] as $child) {
                if (is_array($child) && static::canSeeMenu($child)) {
                    return true;
                }
            }

            return false;
        }

        $route = $menu['route'] ?? null;
        if (!$route || in_array($route, static::ALWAYS_ALLOWED, true)) {
            return true;
        }

        return $user->can($route . '.view');
    }

    /** Saring daftar menu (item/group) yang boleh dilihat user login. */
    public static function visibleItems(array $items): array
    {
        return array_values(array_filter($items, fn ($menu) => static::canSeeMenu($menu)));
    }

    /**
     * Cek aksi (view|create|edit|delete) pada sebuah modul untuk user login.
     * Tanpa $module, modul ditentukan dari route yang sedang berjalan.
     * Route yang tidak berada di bawah menu manapun dianggap tidak dibatasi.
     */
    public static function can(string $action, ?string $module = null): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        if (static::isSuper($user)) {
            return true;
        }

        $module ??= static::moduleForRoute(request()->route()?->getName());
        if ($module === null) {
            return true;
        }

        return $user->can($module . '.' . $action);
    }

    /**
     * Buang tombol Ubah / Hapus dari HTML kolom aksi DataTables
     * bila user tidak punya permission edit / delete pada modul tersebut.
     */
    public static function filterActionHtml(string $html, ?string $module = null): string
    {
        $canEdit   = static::can('edit', $module);
        $canDelete = static::can('delete', $module);

        if ($canEdit && $canDelete) {
            return $html;
        }

        return preg_replace_callback('~<(button|a)\b[^>]*>.*?</\1>~is', function (array $m) use ($canEdit, $canDelete) {
            $el = $m[0];

            $isDelete = (bool) preg_match('~fa-trash|\bhapus\(~i', $el);
            $isEdit   = (bool) preg_match('~fa-edit|fa-pen|editData\w*\(|\bedit\(|/edit~i', $el);

            if (($isDelete && !$canDelete) || ($isEdit && !$canEdit)) {
                return '';
            }

            return $el;
        }, $html) ?? $html;
    }

    /** Jumlah parent menu (group level teratas) yang boleh dilihat user login. */
    public static function visibleParentCount(): int
    {
        $count = 0;
        foreach (mainMenu() as $section) {
            foreach ($section['items'] ?? [] as $menu) {
                $isGroup = ($menu['type'] ?? null) === 'group' || isset($menu['items']);
                if ($isGroup && static::canSeeMenu($menu)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Mode menu datar: semua anak parent langsung ditampilkan tanpa dropdown
     * bila parent yang diizinkan kurang dari FLAT_MENU_THRESHOLD.
     */
    public static function useFlatMenu(): bool
    {
        return static::$flatMenu ??= static::visibleParentCount() < static::FLAT_MENU_THRESHOLD;
    }

    // ------------------------------------------------------------------
    // SINKRON sys_roles / users -> spatie
    // ------------------------------------------------------------------

    public static function ready(): bool
    {
        return static::$ready ??= Schema::hasTable(config('permission.table_names.roles', 'roles'))
            && Schema::hasTable('sys_roles');
    }

    public static function aclName(SysRole $role): string
    {
        return 'r' . $role->id . '.' . Str::slug($role->name ?: 'role');
    }

    /** Pastikan role spatie dengan id yang sama dengan sys_roles tersedia. */
    public static function syncRole(SysRole $role): AclRole
    {
        $acl = AclRole::query()->updateOrCreate(
            ['id' => $role->id],
            ['name' => static::aclName($role), 'guard_name' => static::GUARD]
        );
        static::forgetCache();

        return $acl;
    }

    public static function deleteRole(SysRole $role): void
    {
        AclRole::query()->whereKey($role->id)->delete();
        static::forgetCache();
    }

    /** Samakan role spatie milik user dengan users.role_id. */
    public static function syncUser(User $user): void
    {
        if (!static::ready() || !$user->role_id) {
            return;
        }

        $role = SysRole::withoutGlobalScopes()->find($user->role_id);
        if (!$role) {
            return;
        }

        $user->syncRoles([static::syncRole($role)]);
    }

    /** Sinkron penuh: permission, role, dan role semua user. */
    public static function syncAll(bool $prune = false): array
    {
        $permissions = static::syncPermissions($prune);

        $roles = 0;
        SysRole::withoutGlobalScopes()->get()->each(function ($role) use (&$roles) {
            static::syncRole($role);
            $roles++;
        });

        $users = 0;
        User::query()->whereNotNull('role_id')->each(function ($user) use (&$users) {
            static::syncUser($user);
            $users++;
        });

        return ['permissions' => $permissions, 'roles' => $roles, 'users' => $users];
    }

    public static function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}