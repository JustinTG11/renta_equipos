<?php

namespace App\Models;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipo extends Model
{
    use HasFactory;

    protected $attributes = [
        'estado' => 'DISPONIBLE',
    ];

    protected $fillable = [
        'categoria_id', 'nombre', 'marca', 'modelo', 'numero_serie', 'descripcion', 'imagen',
        'tarifa_diaria', 'monto_deposito', 'valor_reposicion', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'tarifa_diaria' => 'decimal:2',
            'monto_deposito' => 'decimal:2',
            'valor_reposicion' => 'decimal:2',
            'estado' => EstadoEquipo::class,
        ];
    }

    /** URL pública de la foto, o null si el equipo no tiene foto. */
    public function imagenUrl(): ?string
    {
        return $this->imagen ? asset('storage/'.$this->imagen) : null;
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function reservaItems(): HasMany
    {
        return $this->hasMany(ReservaItem::class);
    }

    /**
     * RN-01: equipos que tienen una reserva activa que se cruza con [desde, hasta).
     * Dos rangos se cruzan si inicio_A < fin_B y fin_A > inicio_B.
     */
    public function scopeOcupadosEntre(Builder $query, string $desde, string $hasta): Builder
    {
        return $query->whereHas('reservaItems.reserva', fn (Builder $q) => $q
            ->whereIn('estado', EstadoReserva::valoresActivos())
            ->where('fecha_inicio', '<', $hasta)
            ->where('fecha_fin', '>', $desde));
    }

    public function scopeLibresEntre(Builder $query, string $desde, string $hasta): Builder
    {
        return $query->whereDoesntHave('reservaItems.reserva', fn (Builder $q) => $q
            ->whereIn('estado', EstadoReserva::valoresActivos())
            ->where('fecha_inicio', '<', $hasta)
            ->where('fecha_fin', '>', $desde));
    }
}
