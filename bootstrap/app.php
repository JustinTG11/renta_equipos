<?php

use App\Enums\RolUsuario;
use App\Http\Middleware\CerrarSesionBloqueados;
use App\Http\Middleware\IdentificarEmpresa;
use App\Http\Middleware\VerificarRol;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway termina el HTTPS en su proxy: se confía en él para generar enlaces https://
        $middleware->trustProxies(at: '*');

        // Multitenant: la empresa se identifica antes que la sesión y el usuario
        $middleware->web(prepend: [IdentificarEmpresa::class], append: [CerrarSesionBloqueados::class]);
        $middleware->api(prepend: [IdentificarEmpresa::class]);

        // Invitados al login que corresponde y usuarios con sesión a su panel
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('plataforma*') ? route('plataforma.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->rol === RolUsuario::SUPERADMIN
            ? route('plataforma.panel')
            : ($request->user()?->empresa?->url('dashboard') ?? route('plataforma.inicio')));

        $middleware->alias([
            'rol' => VerificarRol::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Mensajes en español para los errores más comunes de la API (RNF-11)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Debes iniciar sesión.'], 401);
            }
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Recurso no encontrado.'], 404);
            }
        });
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'No tienes permiso para realizar esta acción.'], 403);
            }
        });
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Demasiadas peticiones. Intenta de nuevo en un momento.'], 429);
            }
        });
    })->create();
