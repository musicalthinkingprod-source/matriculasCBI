<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Solo familias identificadas y habilitadas para matrícula. */
class RequiereIngreso
{
    public function handle(Request $request, Closure $next)
    {
        $ingreso = session('ingreso');

        if (! $ingreso) {
            return redirect()->route('ingreso');
        }
        if (! $ingreso['habilitado']) {
            return redirect()->route('no_habilitado');
        }

        return $next($request);
    }
}
