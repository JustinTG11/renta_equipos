<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;

/**
 * RF-51: manifiesto de la aplicación instalable (PWA).
 * Cada empresa tiene el suyo: al instalarla, el ícono abre esa empresa y lleva su nombre.
 */
class ManifestController extends Controller
{
    public function __invoke(EmpresaActual $actual): JsonResponse
    {
        $empresa = $actual->empresa();
        $base = $empresa ? "/e/{$empresa->slug}/" : '/';

        $manifiesto = [
            'id' => $base,
            'name' => $empresa->nombre ?? 'RentaEquipos',
            'short_name' => $empresa->nombre ?? 'RentaEquipos',
            'description' => $empresa?->lema ?? 'Alquiler de equipos por días: reserva en línea y recoge en el almacén.',
            'lang' => 'es',
            'start_url' => $empresa ? $base.'dashboard' : '/',
            'scope' => $base,
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#f4f5fb',
            'theme_color' => '#1b1446',
            'icons' => [
                ['src' => asset('img/marca/icono-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('img/marca/icono-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('img/marca/icono-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];

        if ($empresa) {
            // Accesos directos al mantener presionado el ícono
            $manifiesto['shortcuts'] = [
                ['name' => 'Catálogo', 'url' => $base.'catalogo', 'icons' => [['src' => asset('img/marca/icono-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Mi panel', 'url' => $base.'dashboard', 'icons' => [['src' => asset('img/marca/icono-192.png'), 'sizes' => '192x192']]],
            ];
        }

        return response()->json($manifiesto, 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
