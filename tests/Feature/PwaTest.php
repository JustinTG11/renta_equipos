<?php

namespace Tests\Feature;

use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-51: la página se puede instalar como aplicación (PWA), una por empresa. */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_empresa_tiene_su_manifiesto(): void
    {
        Empresa::factory()->create(['nombre' => 'Sonido Andino', 'slug' => 'sonido-andino', 'lema' => 'Sonido para eventos']);

        $this->get('/e/renta-equipos/manifest.webmanifest')->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('name', 'RentaEquipos')
            ->assertJsonPath('start_url', '/e/renta-equipos/dashboard')
            ->assertJsonPath('scope', '/e/renta-equipos/')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('icons.2.purpose', 'maskable');

        $this->get('/e/sonido-andino/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'Sonido Andino')
            ->assertJsonPath('description', 'Sonido para eventos')
            ->assertJsonPath('scope', '/e/sonido-andino/');

        // Dirección completa: la de la plataforma no lleva empresa
        $this->get('http://localhost/manifest.webmanifest')->assertOk()
            ->assertJsonPath('scope', '/')
            ->assertJsonMissingPath('shortcuts');
    }

    public function test_las_paginas_enlazan_el_manifiesto_y_el_service_worker(): void
    {
        $this->get('/e/renta-equipos')->assertOk()
            ->assertSee('/e/renta-equipos/manifest.webmanifest', false)
            ->assertSee("register('/sw.js')", false);
        $this->get('/e/renta-equipos/login')->assertOk()->assertSee('/e/renta-equipos/manifest.webmanifest', false);
        $this->get('http://localhost/')->assertOk()->assertSee('http://localhost/manifest.webmanifest', false);

        foreach (['sw.js', 'offline.html', 'img/marca/icono-192.png', 'img/marca/icono-512.png', 'img/marca/icono-maskable-512.png'] as $archivo) {
            $this->assertFileExists(public_path($archivo));
        }
    }
}
