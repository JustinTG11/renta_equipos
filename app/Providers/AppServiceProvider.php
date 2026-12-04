<?php

namespace App\Providers;

use App\Models\Equipo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paginación de las pantallas web con HTML simple (estilos en public/css/app.css)
        Paginator::defaultView('partials.paginacion');

        // Fotos animadas del login y el registro
        View::composer('layouts.invitado', fn ($vista) => $vista->with('vitrina', Equipo::portada()));

        // RNF-05: 60 peticiones por minuto por usuario
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // RNF-05: 5 intentos de login por minuto por correo + IP
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
    }
}
