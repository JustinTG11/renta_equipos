<?php

namespace App\Http\Middleware;

use App\Models\Empresa;
use App\Support\EmpresaActual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RF-48: identifica la empresa (tenant) por la dirección /e/{empresa}/... y aísla sus datos.
 *
 * Va primero en los grupos web y api, antes de la sesión y de la autenticación. Desde aquí:
 *  - las consultas de los modelos solo ven filas de esta empresa (PerteneceAEmpresa);
 *  - una sesión o un token de otra empresa no encuentra a su usuario: queda como invitado (401);
 *  - route('dashboard') genera /e/{empresa}/dashboard sin tener que pasar la empresa.
 */
class IdentificarEmpresa
{
    public function __construct(private readonly EmpresaActual $actual) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route()?->parameter('empresa');

        if ($slug === null) {
            // Rutas de la plataforma (inicio general, panel del superadministrador, verificar facturas)
            $this->actual->activar(null);

            return $next($request);
        }

        $empresa = Empresa::where('slug', $slug)->first();

        if (! $empresa) {
            abort(404, 'No existe una empresa con esa dirección.');
        }

        if (! $empresa->activa) {
            return $request->is('api/*')
                ? response()->json(['message' => 'Esta empresa está suspendida.'], 403)
                : response()->view('empresa-suspendida', ['empresa' => $empresa], 403);
        }

        $this->actual->activar($empresa);

        // Los controladores no reciben la empresa como parámetro: la leen de EmpresaActual.
        $request->route()->forgetParameter('empresa');

        return $next($request);
    }
}
