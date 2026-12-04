<?php

namespace App\Http\Requests;

use App\Enums\EstadoEquipo;
use App\Services\ImagenEquipoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** RF-08: registro y edición de equipos. */
class EquipoRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('equipo')?->id;
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'categoria_id' => [$requerido, 'integer', 'exists:categorias,id'],
            'nombre' => [$requerido, 'string', 'max:120'],
            'marca' => [$requerido, 'string', 'max:60'],
            'modelo' => ['nullable', 'string', 'max:60'],
            'numero_serie' => [$requerido, 'string', 'max:60', Rule::unique('equipos', 'numero_serie')->ignore($id)],
            'descripcion' => ['nullable', 'string'],
            'tarifa_diaria' => [$requerido, 'numeric', 'min:1', 'max:99999'],
            'monto_deposito' => [$requerido, 'numeric', 'min:0', 'max:99999'],
            'valor_reposicion' => [$requerido, 'numeric', 'min:1', 'max:9999999'],
            'estado' => ['sometimes', Rule::enum(EstadoEquipo::class)],
            'imagen' => ['nullable', ...ImagenEquipoService::REGLAS],
        ];
    }
}
