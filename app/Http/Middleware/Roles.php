<?php

namespace App\Http\Middleware;

use App\Models\LembagaSekolah;
use App\Models\Sys\SchoolInstitution;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Roles
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        
        if (!$user) {
            if (request()->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            } else {
                return response(view('errors.unauthorized'));
            }
        }


        // dd($user->role_id, $roles);
        foreach ($roles as $role) {
            if ($user->role_id == $role) {
                if (!session('lembaga')) {
                    $lembaga = SchoolInstitution::where('id', auth()->user()->school_institution_id)->first();
                    session(['lembaga' => $lembaga]);
                }
                return $next($request);
            }
        }



        if (request()->ajax()) {
            return response()->json(['error' => 'Access Denied'], 403);
        } else {
            return response(view('errors.access-denied'));
        }
    }
}
