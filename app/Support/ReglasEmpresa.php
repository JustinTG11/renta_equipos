<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas de validación que miran solo los datos de la empresa actual.
 * Ejemplo: el mismo correo puede registrarse en dos empresas distintas,
 * pero no dos veces en la misma; y no se puede usar una categoría de otra empresa.
 */
class ReglasEmpresa
{
    public static function unico(string $tabla, string $columna): Unique
    {
        return Rule::unique($tabla, $columna)->where('empresa_id', app(EmpresaActual::class)->id());
    }

    public static function existe(string $tabla, string $columna = 'id'): Exists
    {
        return Rule::exists($tabla, $columna)->where('empresa_id', app(EmpresaActual::class)->id());
    }
}
