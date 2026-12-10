<?php

namespace App\Http\Requests;

use App\Support\ReglasEmpresa;
use Illuminate\Foundation\Http\FormRequest;

/** RF-12 y RN-10 */
class CrearReservaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'equipos' => ['required', 'array', 'min:1', 'max:10'],
            'equipos.*' => ['integer', 'distinct', ReglasEmpresa::existe('equipos')],
            'fecha_inicio' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after:fecha_inicio'],
        ];
    }
}
