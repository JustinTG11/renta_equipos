<?php

namespace App\Models;

use App\Enums\EstadoReserva;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RF-32: auditoría de cambios de estado. */
class HistorialEstado extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'historial_estados';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'estado_anterior' => EstadoReserva::class,
            'estado_nuevo' => EstadoReserva::class,
        ];
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
