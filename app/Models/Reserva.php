<?php

namespace App\Models;

use App\Enums\EstadoReserva;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reserva extends Model
{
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

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialEstado::class)->orderBy('id');
    }

    public function totalAPagar(): float
    {
        return round((float) $this->total_alquiler + (float) $this->total_deposito, 2);
    }
}
