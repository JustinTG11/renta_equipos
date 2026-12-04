<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'numero_serie' => $this->numero_serie,
            'descripcion' => $this->descripcion,
            'imagen_url' => $this->imagenUrl(),
            'categoria' => $this->whenLoaded('categoria', fn () => [
                'id' => $this->categoria->id,
                'nombre' => $this->categoria->nombre,
            ]),
            'tarifa_diaria' => $this->tarifa_diaria,
            'monto_deposito' => $this->monto_deposito,
            'valor_reposicion' => $this->valor_reposicion,
            'estado' => $this->estado->value,
        ];
    }
}
