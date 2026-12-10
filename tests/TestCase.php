<?php

namespace Tests;

use App\Models\Empresa;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seguro: las pruebas vacían la base de datos (RefreshDatabase), así que
     * nunca deben ejecutarse sobre la base principal. Si la base configurada
     * no termina en "_test", se detienen antes de tocar nada.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $baseDeDatos = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if (! str_ends_with($baseDeDatos, '_test')) {
            throw new RuntimeException("Las pruebas se detuvieron: la base de datos \"{$baseDeDatos}\" no termina en \"_test\".");
        }

        return $app;
    }

    /**
     * Multitenant: salvo que una prueba diga otra cosa, todo pasa dentro de la
     * empresa principal (la crea la migración). Las fábricas guardan su empresa_id
     * y route('dashboard') genera /e/renta-equipos/dashboard.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            $this->app->make(EmpresaActual::class)->activar($this->empresaPrincipal());
        }
    }

    protected function empresaPrincipal(): Empresa
    {
        return Empresa::where('slug', Empresa::PRINCIPAL)->firstOrFail();
    }

    /**
     * Las pruebas escritas antes del multitenant usan /dashboard o /api/reservas.
     * Esas direcciones se envían a la empresa principal: /e/renta-equipos/dashboard
     * y /api/e/renta-equipos/reservas. Las que ya nombran una empresa no cambian.
     */
    protected function prepareUrlForRequest($uri)
    {
        if (! str_starts_with($uri, 'http')) {
            $uri = '/'.ltrim($uri, '/');

            if (! preg_match('#^/(e/|api/e/|plataforma|verificar/|up$)#', $uri)) {
                $uri = str_starts_with($uri, '/api/')
                    ? '/api/e/'.Empresa::PRINCIPAL.substr($uri, 4)
                    : rtrim('/e/'.Empresa::PRINCIPAL.$uri, '/');
            }
        }

        return parent::prepareUrlForRequest($uri);
    }
}
