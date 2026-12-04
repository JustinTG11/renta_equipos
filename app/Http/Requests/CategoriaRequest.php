<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('categoria')?->id;
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'nombre' => [$requerido, 'string', 'max:80', Rule::unique('categorias', 'nombre')->ignore($id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }
}
