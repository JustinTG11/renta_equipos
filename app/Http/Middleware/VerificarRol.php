<?php

namespace App\Http\Middleware;

use App\Enums\RolUsuario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RF-04: restringe una ruta a ciertos roles.
 * Uso en rutas: ->middleware('rol:admin,empleado')
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();
        $permitidos = array_map(fn (string $r) => RolUsuario::from($r), $roles);

        if (! $usuario || ! $usuario->tieneRol(...$permitidos)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'No tienes permiso para realizar esta acción.'], 403);
            }
            abort(403, 'No tienes permiso para ver esta página.');
        }

        return $next($request);
    }
}
