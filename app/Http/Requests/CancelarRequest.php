<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelarRequest extends FormRequest
{
    public function rules(): array
    {
        return ['motivo' => ['nullable', 'string', 'max:255']];
    }
}
