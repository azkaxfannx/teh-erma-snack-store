<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Layar kasir hanya untuk akun aktif berperan pemilik, admin, atau kasir. */
class EnsureKasir
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('kasir.login'));
        }

        if (! $user->canUseKasir()) {
            abort(403, 'Akun ini tidak punya akses kasir.');
        }

        return $next($request);
    }
}
