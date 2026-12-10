<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** RF-50: alta de una empresa nueva en la plataforma. */
class CrearEmpresaRequest extends FormRequest
{
    /** Direcciones que ya usa la aplicación y no pueden ser el nombre de una empresa. */
    private const RESERVADAS = ['plataforma', 'api', 'admin', 'login', 'e'];

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => strtolower(trim((string) $this->slug))]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn(self::RESERVADAS), 'unique:empresas,slug'],
            'ruc' => ['required', 'regex:/^\d{10}001$/', 'unique:empresas,ruc'],
            'direccion' => ['required', 'string', 'max:150'],
            'lema' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'admin_nombre' => ['required', 'string', 'max:120'],
            'admin_cedula' => ['required', 'digits:10'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'La dirección solo puede tener letras minúsculas, números y guiones (por ejemplo: sonido-andino).',
            'slug.not_in' => 'Esa dirección la usa el sistema. Elige otra.',
            'ruc.regex' => 'El RUC tiene 13 dígitos y termina en 001.',
        ];
    }

    public function attributes(): array
    {
        return ['slug' => 'dirección', 'admin_nombre' => 'nombre del administrador', 'admin_cedula' => 'cédula del administrador', 'admin_email' => 'correo del administrador', 'admin_password' => 'contraseña del administrador'];
    }
}
