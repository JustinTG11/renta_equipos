<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    use HasFactory, PerteneceAEmpresa;

    protected $attributes = ['activa' => true];

    protected $fillable = ['nombre', 'descripcion', 'activa'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    /**
     * Ícono y color de la categoría en las pantallas.
     *
     * @return array{icono: string, color: string}
     */
    public function estilo(): array
    {
        $nombre = mb_strtolower($this->nombre);

        return match (true) {
            str_contains($nombre, 'cámara') || str_contains($nombre, 'camara') || str_contains($nombre, 'foto') => ['icono' => 'camara', 'color' => 'cielo'],
            str_contains($nombre, 'herramienta') || str_contains($nombre, 'construc') => ['icono' => 'herramienta', 'color' => 'ambar'],
            str_contains($nombre, 'instrumento') || str_contains($nombre, 'música') || str_contains($nombre, 'musica') => ['icono' => 'musica', 'color' => 'rosa'],
            str_contains($nombre, 'sonido') || str_contains($nombre, 'ilumin') || str_contains($nombre, 'audio') => ['icono' => 'parlante', 'color' => 'violeta'],
            default => ['icono' => 'caja', 'color' => 'esmeralda'],
        };
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class);
    }
}
