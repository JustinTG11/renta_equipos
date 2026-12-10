<?php

namespace App\Models\Concerns;

use App\Models\Empresa;
use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aislamiento de datos entre empresas (multitenant):
 *  - toda consulta del modelo se filtra por la empresa actual (scope global);
 *  - todo registro nuevo se guarda con el empresa_id de la empresa actual.
 *
 * Así un controlador escribe Equipo::all() y solo recibe los equipos de su empresa,
 * y un {reserva} de otra empresa en la dirección da 404.
 */
trait PerteneceAEmpresa
{
    public static function bootPerteneceAEmpresa(): void
    {
        static::addGlobalScope('empresa', function (Builder $consulta) {
            $id = app(EmpresaActual::class)->id();

            if ($id !== null) {
                $consulta->where($consulta->qualifyColumn('empresa_id'), $id);
            }
        });

        // Si el registro ya trae empresa_id (aunque sea null, como el superadministrador), se respeta.
        static::creating(function ($modelo) {
            if (! array_key_exists('empresa_id', $modelo->getAttributes())) {
                $modelo->empresa_id = app(EmpresaActual::class)->id();
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
