<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReservaItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tarifa_aplicada' => 'decimal:2',
            'deposito_aplicado' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'multa' => 'decimal:2',
            'costo_danos' => 'decimal:2',
        ];
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public function inspeccion(): HasOne
    {
        return $this->hasOne(Inspeccion::class);
    }
}
