<?php

namespace App\Models;

use App\Enums\EstadoReserva;
use App\Models\Concerns\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reserva extends Model
{
    use PerteneceAEmpresa;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoReserva::class,
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total_alquiler' => 'decimal:2',
            'total_deposito' => 'decimal:2',
            'multa_retraso' => 'decimal:2',
            'costo_danos' => 'decimal:2',
            'monto_reembolso' => 'decimal:2',
            'monto_deuda' => 'decimal:2',
            'expira_en' => 'datetime',
            'pagado_en' => 'datetime',
            'entregado_en' => 'datetime',
            'devuelto_en' => 'datetime',
            'cerrado_en' => 'datetime',
            'cancelado_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservaItem::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function comprobantes(): HasMany
    {
        return $this->hasMany(Comprobante::class)->orderBy('id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialEstado::class)->orderBy('id');
    }

    /** RF-43: solo hay comprobante si la reserva se pagó (aunque después se cancele). */
    public function tieneComprobante(): bool
    {
        return $this->pagado_en !== null;
    }

    public function totalAPagar(): float
    {
        return round((float) $this->total_alquiler + (float) $this->total_deposito, 2);
    }

    /**
     * RN-01: reservas que ocupan sus equipos en el rango [desde, hasta).
     * Dos rangos se cruzan si inicio_A < fin_B y fin_A > inicio_B.
     * Si ya pasó la fecha de fin y el cliente no devolvió, el equipo sigue ocupado hoy.
     */
    public function scopeOcupanEntre(Builder $query, string $desde, string $hasta): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q
                ->whereIn('estado', EstadoReserva::valoresActivos())
                ->where('fecha_inicio', '<', $hasta)
                ->where('fecha_fin', '>', $desde))
            ->when($desde <= today()->toDateString(), fn (Builder $q) => $q->orWhere(fn (Builder $q) => $q
                ->sinDevolver()
                ->where('fecha_inicio', '<', $hasta)
                ->where('fecha_fin', '<', today()->toDateString()))));
    }

    /** Reservas cuyos equipos están en manos del cliente. */
    public function scopeSinDevolver(Builder $query): Builder
    {
        return $query->whereIn('estado', [EstadoReserva::EN_CURSO, EstadoReserva::RETRASADA]);
    }
}
