<?php

namespace App\Http\Requests;

use App\Support\ReglasEmpresa;
use Illuminate\Foundation\Http\FormRequest;

class CategoriaRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('categoria')?->id;
        $requerido = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'nombre' => [$requerido, 'string', 'max:80', ReglasEmpresa::unico('categorias', 'nombre')->ignore($id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }
}
