<?php

namespace App\Console\Commands;

use App\Services\ImagenEquipoService;
use Illuminate\Console\Command;

/** Carga fotos en bloque: database/seeders/imagenes/RE-1001.jpg → equipo con serie RE-1001. */
class CargarFotosEquipos extends Command
{
    protected $signature = 'equipos:cargar-fotos
                            {carpeta? : Carpeta con las fotos (por defecto database/seeders/imagenes)}
                            {--reemplazar : Reemplaza también las fotos que ya existen}';

    protected $description = 'Asigna fotos a los equipos según el nombre del archivo (número de serie)';

    public function handle(ImagenEquipoService $imagenes): int
    {
        $carpeta = $this->argument('carpeta') ?? database_path('seeders/imagenes');

        if (! is_dir($carpeta)) {
            $this->warn("No existe la carpeta {$carpeta}.");

            return self::SUCCESS;
        }

        $r = $imagenes->cargarDesdeCarpeta($carpeta, (bool) $this->option('reemplazar'));

        foreach ($r['cargadas'] as $f) {
            $this->line("  <info>✔</info> {$f}");
        }
        foreach ($r['sin_equipo'] as $f) {
            $this->line("  <comment>?</comment> {$f}: no hay un equipo con ese número de serie");
        }
        $this->info(count($r['cargadas']).' foto(s) cargada(s), '.count($r['omitidas']).' ya tenían foto.');

        return self::SUCCESS;
    }
}
