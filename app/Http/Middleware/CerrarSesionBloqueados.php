<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** RF-05: si el administrador bloquea a un usuario, su sesión web se cierra en la siguiente petición. */
class CerrarSesionBloqueados
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->bloqueado) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Tu cuenta está bloqueada. Comunícate con el administrador.');
        }

        return $next($request);
    }
}
