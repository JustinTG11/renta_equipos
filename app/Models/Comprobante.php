<?php

namespace App\Models;

use App\Enums\EstadoCorreo;
use App\Enums\TipoComprobante;
use App\Models\Concerns\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RF-45: factura o nota de crédito simulada. No tiene valor tributario. */
class Comprobante extends Model
{
    use PerteneceAEmpresa;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoComprobante::class,
            'correo_estado' => EstadoCorreo::class,
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
            'emitido_en' => 'datetime',
            'correo_en' => 'datetime',
        ];
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    /** La factura que modifica una nota de crédito. */
    public function referencia(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referencia_id');
    }

    /** 001-001-000000001 */
    public function codigo(): string
    {
        return $this->serie.'-'.str_pad((string) $this->numero, 9, '0', STR_PAD_LEFT);
    }

    /** Las facturas y las notas de crédito tienen numeración propia: el nombre lleva el tipo. */
    public function archivo(): string
    {
        return str_replace('_', '-', strtolower($this->tipo->value))."-{$this->codigo()}.pdf";
    }

    public function esNota(): bool
    {
        return $this->tipo === TipoComprobante::NOTA_CREDITO;
    }

    public function tipoDocumento(): string
    {
        return strlen($this->receptor_documento) === 13 ? 'RUC' : 'Cédula';
    }

    /** Resumen de los datos: si alguien cambia un monto en la base de datos, deja de coincidir. */
    public function calcularHash(): string
    {
        return hash('sha256', implode('|', [
            $this->clave_acceso, $this->codigo(), $this->emitido_en->format('Y-m-d H:i:s'),
            $this->receptor_documento, $this->subtotal, $this->iva, $this->total,
        ]));
    }

    public function esIntegro(): bool
    {
        return hash_equals($this->hash, $this->calcularHash());
    }
}
