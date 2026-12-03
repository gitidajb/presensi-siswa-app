<?php

namespace App\Http\Middleware;

use App\Support\Rbac;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya Super Admin yang boleh lewat (dipakai route /google/*). */
class SuperAdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Rbac::isSuper($request->user()), 403);

        return $next($request);
    }
}