<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->name,
            'cedula' => $this->cedula,
            'telefono' => $this->telefono,
            'email' => $this->email,
            'rol' => $this->rol->value,
            'bloqueado' => $this->bloqueado,
            'deuda' => $this->deuda,
            'puede_reservar' => $this->puedeReservar(),
            'creado_en' => $this->created_at?->toIso8601String(),
        ];
    }
}
