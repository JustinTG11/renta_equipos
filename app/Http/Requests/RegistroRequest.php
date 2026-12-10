<?php

namespace App\Http\Requests;

use App\Support\ReglasEmpresa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegistroRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'cedula' => ['required', 'digits:10', ReglasEmpresa::unico('users', 'cedula')],
            'telefono' => ['nullable', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:255', ReglasEmpresa::unico('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
