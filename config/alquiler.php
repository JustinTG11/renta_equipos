<?php

/**
 * Parámetros de las reglas de negocio (sección 3 de REQUERIMIENTOS.md).
 * Se pueden cambiar sin tocar el código.
 */
return [
    // RN-04: minutos que tiene el cliente para pagar antes de que la reserva expire
    'plazo_pago_minutos' => (int) env('ALQUILER_PLAZO_PAGO_MINUTOS', 30),

    // RN-02: descuento por alquiler largo
    'dias_para_descuento' => 7,
    'porcentaje_descuento' => 0.15,

    // RN-05: la multa por día de atraso es tarifa_diaria × este factor
    'factor_multa_retraso' => 1.5,

    // RN-08: política de cancelación
    'horas_cancelacion_sin_penalidad' => 48,
    'porcentaje_reembolso_tardio' => 0.50,

    // RN-10: duración máxima de un alquiler
    'max_dias_alquiler' => 30,

    // RN-14: los precios ya incluyen IVA
    'iva' => 0.15,

    // RF-45: datos ficticios del emisor. Este RUC no existe: no hay provincia 99.
    'emisor' => [
        'nombre' => 'RentaEquipos',
        'ruc' => '9900000000001',
        'lema' => 'Alquiler de equipos por días',
        'direccion' => 'Av. Principal s/n, Ecuador',
        'serie' => '001-001', // establecimiento y punto de emisión
    ],
];
