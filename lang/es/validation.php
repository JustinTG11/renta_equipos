<?php

// Mensajes de validación en español (RNF-11). Solo las reglas que usa la API.
return [
    'after' => 'El campo :attribute debe ser una fecha posterior a :date.',
    'after_or_equal' => 'El campo :attribute debe ser una fecha igual o posterior a :date.',
    'array' => 'El campo :attribute debe ser una lista.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'date_format' => 'El campo :attribute debe tener el formato :format.',
    'digits' => 'El campo :attribute debe tener :digits dígitos.',
    'distinct' => 'El campo :attribute tiene un valor repetido.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'enum' => 'El valor de :attribute no es válido.',
    'exists' => 'El :attribute seleccionado no existe.',
    'in' => 'El valor de :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'array' => 'El campo :attribute no debe tener más de :max elementos.',
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elementos.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'password' => [
        'min' => 'La :attribute debe tener al menos :min caracteres.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'required_with' => 'El campo :attribute es obligatorio cuando se envía :values.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'El :attribute ya está registrado.',
    'url' => 'El campo :attribute debe ser una URL válida.',

    'values' => [
        'fecha_inicio' => ['today' => 'hoy'],
    ],

    'attributes' => [
        'name' => 'nombre',
        'cedula' => 'cédula',
        'password' => 'contraseña',
        'email' => 'correo',
        'equipos' => 'equipos',
        'equipos.*' => 'equipo',
        'fecha_inicio' => 'fecha de inicio',
        'fecha_fin' => 'fecha de fin',
        'desde' => 'desde',
        'hasta' => 'hasta',
        'metodo' => 'método de pago',
        'categoria_id' => 'categoría',
        'numero_serie' => 'número de serie',
        'tarifa_diaria' => 'tarifa diaria',
        'monto_deposito' => 'monto de depósito',
        'valor_reposicion' => 'valor de reposición',
        'inspecciones.*.reserva_item_id' => 'ítem de la reserva',
        'inspecciones.*.danos.*.descripcion' => 'descripción del daño',
        'inspecciones.*.danos.*.severidad' => 'severidad',
    ],
];
