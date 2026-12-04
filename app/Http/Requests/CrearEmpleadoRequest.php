<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CrearEmpleadoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'cedula' => ['required', 'digits:10', 'unique:users,cedula'],
            'telefono' => ['nullable', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'rol' => ['required', Rule::in([RolUsuario::EMPLEADO->value, RolUsuario::ADMIN->value])],
        ];
    }
}
