<?php

namespace App\Http\Middleware;

use App\Models\Sys\SchoolInstitution;
use App\Support\Rbac;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cek permission otomatis berdasarkan nama route dan daftar menu (mainMenu()).
 *
 *   sys.academic-year          (GET)    -> sys.academic-year.view
 *   sys.academic-year.store    (POST)   -> sys.academic-year.create
 *   sys.academic-year.edit     (GET)    -> sys.academic-year.edit
 *   sys.academic-year.update   (POST)   -> sys.academic-year.edit
 *   sys.academic-year.destroy  (DELETE) -> sys.academic-year.delete
 *   route lain di bawah menu            -> GET = view, selain GET = edit
 *
 * Route yang tidak berada di bawah menu manapun (profile, logout, dll) tidak dibatasi.
 */
class RoutePermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $this->deny($request, 401);
        }

        // Sama seperti middleware Roles lama: isi session lembaga
        if (!session('lembaga') && $user->school_institution_id) {
            session(['lembaga' => SchoolInstitution::where('id', $user->school_institution_id)->first()]);
        }

        if (Rbac::isSuper($user)) {
            return $next($request);
        }

        $permission = Rbac::permissionForRoute($request->route()?->getName(), $request->method());

        if ($permission === null || $user->can($permission)) {
            return $this->filterDataTableActions($request, $next($request));
        }

        return $this->deny($request, 403, $permission);
    }

    /**
     * Respons DataTables (ajax): hilangkan tombol Ubah / Hapus pada kolom 'action'
     * bila user tidak punya permission edit / delete modul tersebut.
     */
    protected function filterDataTableActions(Request $request, Response $response): Response
    {
        if (!$request->ajax() || !$response instanceof JsonResponse) {
            return $response;
        }

        $payload = $response->getData(true);
        if (!is_array($payload) || !array_key_exists('draw', $payload) || !is_array($payload['data'] ?? null)) {
            return $response;
        }

        $module = Rbac::moduleForRoute($request->route()?->getName());
        if ($module === null || (Rbac::can('edit', $module) && Rbac::can('delete', $module))) {
            return $response;
        }

        foreach ($payload['data'] as $i => $row) {
            if (is_array($row) && is_string($row['action'] ?? null)) {
                $payload['data'][$i]['action'] = Rbac::filterActionHtml($row['action'], $module);
            }
        }

        $response->setData($payload);

        return $response;
    }

    protected function deny(Request $request, int $status, ?string $permission = null): Response
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'status'  => false,
                'error'   => $status === 401 ? 'Unauthorized' : 'Access Denied',
                'message' => $status === 401
                    ? 'Silakan login terlebih dahulu.'
                    : 'Anda tidak memiliki izin untuk aksi ini (' . $permission . ').',
            ], $status);
        }

        return response(view($status === 401 ? 'errors.unauthorized' : 'errors.access-denied'), $status);
    }
}
