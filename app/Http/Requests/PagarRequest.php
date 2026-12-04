<?php

namespace App\Http\Requests;

use App\Enums\MetodoPago;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PagarRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'referencia' => ['nullable', 'string', 'max:60'],
            // RF-45: sin este dato la factura sale con la cédula del cliente
            'factura_con' => ['nullable', Rule::in(['CEDULA', 'RUC'])],
            'ruc' => ['exclude_unless:factura_con,RUC', 'required', 'regex:/^\d{10}001$/'],
            'razon_social' => ['exclude_unless:factura_con,RUC', 'required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'ruc.required' => 'Escribe el RUC de la empresa para la factura.',
            'ruc.regex' => 'El RUC debe tener 13 números y terminar en 001.',
            'razon_social.required' => 'Escribe la razón social de la empresa para la factura.',
        ];
    }

    /** @return array{ruc: string, razon_social: string}|null */
    public function empresa(): ?array
    {
        return $this->safe()->has('ruc') ? $this->safe()->only(['ruc', 'razon_social']) : null;
    }
}
