<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BendaharaMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isBendahara()) {
            abort(403, 'Akses khusus Bendahara Rayon.');
        }

        return $next($request);
    }
}
