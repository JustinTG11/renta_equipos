<?php

namespace App\Http\Requests;

use App\Enums\SeveridadDano;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** RF-23: una inspección por cada equipo de la reserva, con sus daños. */
class InspeccionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'inspecciones' => ['required', 'array', 'min:1'],
            'inspecciones.*.reserva_item_id' => ['required', 'integer', 'distinct'],
            'inspecciones.*.observaciones' => ['nullable', 'string', 'max:1000'],
            'inspecciones.*.danos' => ['nullable', 'array'],
            'inspecciones.*.danos.*.descripcion' => ['required', 'string', 'max:255'],
            'inspecciones.*.danos.*.severidad' => ['required', Rule::enum(SeveridadDano::class)],
            'inspecciones.*.danos.*.foto_url' => ['nullable', 'url', 'max:255'],
        ];
    }
}
