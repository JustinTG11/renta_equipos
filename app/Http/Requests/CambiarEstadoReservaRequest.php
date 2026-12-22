<?php

namespace App\Http\Requests;

use App\Enums\EstadoReserva;
use Illuminate\Validation\Rule;

/**
 * PUT /reservas/{id}/estado. Hereda de CancelarRequest para aceptar también el "motivo".
 * Confirmar (pagar) y cerrar (inspección) necesitan más datos, así que tienen su propia ruta.
 */
class CambiarEstadoReservaRequest extends CancelarRequest
{
    public const PERMITIDOS = [EstadoReserva::EN_CURSO, EstadoReserva::DEVUELTA, EstadoReserva::CANCELADA];

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'estado' => ['required', Rule::in(array_map(fn (EstadoReserva $e) => $e->value, self::PERMITIDOS))],
        ];
    }

    public function messages(): array
    {
        return [
            'estado.required' => 'Indica el nuevo estado de la reserva.',
            'estado.in' => 'Solo se puede cambiar a EN_CURSO, DEVUELTA o CANCELADA. Para confirmar usa /pagar y para cerrar /inspeccion.',
        ];
    }

    public function estado(): EstadoReserva
    {
        return EstadoReserva::from($this->validated('estado'));
    }
}
