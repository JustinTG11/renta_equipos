<?php

namespace App\Providers;

use App\Models\Equipo;
use App\Support\EmpresaActual;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Multitenant: una sola "empresa actual" por petición (la fija IdentificarEmpresa)
        $this->app->scoped(EmpresaActual::class);
    }

    public function boot(): void
    {
        // Paginación de las pantallas web con HTML simple (estilos en public/css/app.css)
        Paginator::defaultView('partials.paginacion');

        // RF-46: correos con la API de Brevo (MAIL_MAILER=brevo y BREVO_API_KEY)
        Mail::extend('brevo', fn () => (new BrevoTransportFactory(client: HttpClient::create(['timeout' => 8, 'max_duration' => 15])))
            ->create(new Dsn('brevo+api', 'default', config('services.brevo.key'))));

        // Fotos animadas del login y el registro
        View::composer('layouts.invitado', fn ($vista) => $vista->with('vitrina', Equipo::portada()));

        // RNF-05: 60 peticiones por minuto por usuario
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // RNF-05: 5 intentos de login por minuto por empresa + correo + IP
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(
            (app(EmpresaActual::class)->id() ?? 'plataforma').'|'.strtolower((string) $request->input('email')).'|'.$request->ip()
        ));
    }
}
