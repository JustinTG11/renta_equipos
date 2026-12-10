<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** RF-47: cada empresa que alquila equipos con la plataforma (tenant). */
class Empresa extends Model
{
    use HasFactory;

    public const PRINCIPAL = 'renta-equipos';

    protected $fillable = ['nombre', 'slug', 'ruc', 'direccion', 'lema', 'color', 'logo', 'activa'];

    protected $attributes = ['activa' => true, 'color' => '#5b35e0'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    /** Dos letras para el logo de las empresas que no subieron uno: "Sonido Andino" → "SA". */
    public function iniciales(): string
    {
        $palabras = preg_split('/\s+/', trim($this->nombre)) ?: [];

        return Str::upper(count($palabras) > 1
            ? mb_substr($palabras[0], 0, 1).mb_substr($palabras[1], 0, 1)
            : mb_substr($this->nombre, 0, 2));
    }

    /** Ruta de un archivo del logo (simbolo.svg, nombre-claro.svg...) o null si la empresa no tiene logo. */
    public function archivoLogo(string $archivo): ?string
    {
        return $this->logo && is_file(public_path("{$this->logo}/{$archivo}")) ? "{$this->logo}/{$archivo}" : null;
    }

    /**
     * Datos del emisor para la factura (RF-45).
     *
     * @return array{nombre: string, ruc: string, lema: ?string, direccion: string, serie: string}
     */
    public function emisor(): array
    {
        return [
            'nombre' => $this->nombre,
            'ruc' => $this->ruc,
            'lema' => $this->lema,
            'direccion' => $this->direccion,
            'serie' => config('alquiler.emisor.serie'),
        ];
    }

    /** Dirección de la página de inicio de la empresa (también sirve fuera de una petición, por ejemplo en correos). */
    public function url(string $ruta = 'inicio', array $parametros = []): string
    {
        return route($ruta, [...$parametros, 'empresa' => $this->slug]);
    }
}
