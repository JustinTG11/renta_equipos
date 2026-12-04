<?php

namespace App\Services;

use App\Models\Equipo;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * RF-42: guarda la foto de un equipo en storage/app/public/equipos
 * y borra la foto anterior para no dejar archivos huérfanos.
 */
class ImagenEquipoService
{
    public const CARPETA = 'equipos';

    public const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];

    /** Reglas de validación de la foto: JPG, PNG o WEBP de hasta 3 MB. */
    public const REGLAS = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'];

    public function guardar(Equipo $equipo, UploadedFile|File $archivo): Equipo
    {
        $extension = strtolower($archivo instanceof UploadedFile ? $archivo->getClientOriginalExtension() : $archivo->getExtension());
        $nombre = str($equipo->numero_serie)->slug()->append('-', now()->format('YmdHis'), '.', $extension ?: 'jpg');

        $ruta = Storage::disk('public')->putFileAs(self::CARPETA, $archivo, (string) $nombre);
        $anterior = $equipo->imagen;

        $equipo->update(['imagen' => $ruta]);

        if ($anterior && $anterior !== $ruta) {
            Storage::disk('public')->delete($anterior);
        }

        return $equipo;
    }

    public function quitar(Equipo $equipo): Equipo
    {
        if ($equipo->imagen) {
            Storage::disk('public')->delete($equipo->imagen);
            $equipo->update(['imagen' => null]);
        }

        return $equipo;
    }

    /**
     * Carga fotos en bloque desde una carpeta. Cada archivo se llama como el
     * número de serie del equipo, por ejemplo RE-1001.jpg.
     *
     * @return array{cargadas: list<string>, sin_equipo: list<string>, omitidas: list<string>}
     */
    public function cargarDesdeCarpeta(string $carpeta, bool $reemplazar = false): array
    {
        $resultado = ['cargadas' => [], 'sin_equipo' => [], 'omitidas' => []];

        foreach (glob(rtrim($carpeta, '/').'/*') ?: [] as $ruta) {
            $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
            if (! is_file($ruta) || ! in_array($extension, self::EXTENSIONES, true)) {
                continue;
            }

            $serie = pathinfo($ruta, PATHINFO_FILENAME);
            $equipo = Equipo::where('numero_serie', $serie)->first();

            if (! $equipo) {
                $resultado['sin_equipo'][] = basename($ruta);
            } elseif ($equipo->imagen && ! $reemplazar && Storage::disk('public')->exists($equipo->imagen)) {
                $resultado['omitidas'][] = basename($ruta);
            } else {
                $this->guardar($equipo, new File($ruta));
                $resultado['cargadas'][] = basename($ruta);
            }
        }

        return $resultado;
    }
}
