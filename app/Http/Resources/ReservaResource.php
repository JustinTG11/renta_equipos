<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'estado' => $this->estado->value,
            'cliente' => $this->whenLoaded('cliente', fn () => [
                'id' => $this->cliente->id,
                'nombre' => $this->cliente->name,
                'dni' => $this->cliente->dni,
            ]),
            'fecha_inicio' => $this->fecha_inicio->toDateString(),
            'fecha_fin' => $this->fecha_fin->toDateString(),
            'dias' => $this->dias,
            'montos' => [
                'subtotal' => $this->subtotal,
                'descuento' => $this->descuento,
                'total_alquiler' => $this->total_alquiler,
                'total_deposito' => $this->total_deposito,
                'total_a_pagar' => number_format($this->totalAPagar(), 2, '.', ''),
                'dias_atraso' => $this->dias_atraso,
                'multa_retraso' => $this->multa_retraso,
                'costo_danos' => $this->costo_danos,
                'monto_reembolso' => $this->monto_reembolso,
                'monto_deuda' => $this->monto_deuda,
            ],
            'expira_en' => $this->expira_en?->toIso8601String(),
            'pagado_en' => $this->pagado_en?->toIso8601String(),
            'entregado_en' => $this->entregado_en?->toIso8601String(),
            'devuelto_en' => $this->devuelto_en?->toIso8601String(),
            'cerrado_en' => $this->cerrado_en?->toIso8601String(),
            'cancelado_en' => $this->cancelado_en?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'reserva_item_id' => $item->id,
                'equipo' => $item->relationLoaded('equipo') ? [
                    'id' => $item->equipo->id,
                    'nombre' => $item->equipo->nombre,
                    'numero_serie' => $item->equipo->numero_serie,
                ] : ['id' => $item->equipo_id],
                'tarifa_aplicada' => $item->tarifa_aplicada,
                'deposito_aplicado' => $item->deposito_aplicado,
                'subtotal' => $item->subtotal,
                'multa' => $item->multa,
                'costo_danos' => $item->costo_danos,
                'inspeccion' => $item->relationLoaded('inspeccion') && $item->inspeccion ? [
                    'estado_general' => $item->inspeccion->estado_general,
                    'observaciones' => $item->inspeccion->observaciones,
                    'danos' => $item->inspeccion->danos->map(fn ($d) => [
                        'descripcion' => $d->descripcion,
                        'severidad' => $d->severidad->value,
                        'costo' => $d->costo,
                    ]),
                ] : null,
            ])),
            'pagos' => $this->whenLoaded('pagos', fn () => $this->pagos->map(fn ($p) => [
                'tipo' => $p->tipo->value,
                'monto' => $p->monto,
                'metodo' => $p->metodo?->value,
                'referencia' => $p->referencia,
                'fecha' => $p->created_at->toIso8601String(),
            ])),
            'historial' => $this->whenLoaded('historial', fn () => $this->historial->map(fn ($h) => [
                'de' => $h->estado_anterior?->value,
                'a' => $h->estado_nuevo->value,
                'usuario' => $h->usuario?->name ?? 'Sistema',
                'motivo' => $h->motivo,
                'fecha' => $h->created_at->toIso8601String(),
            ])),
        ];
    }
}
