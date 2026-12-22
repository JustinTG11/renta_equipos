<?php

namespace App\Services;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Enums\MetodoPago;
use App\Enums\SeveridadDano;
use App\Enums\TipoPago;
use App\Exceptions\ReglaNegocioException;
use App\Jobs\EnviarComprobante;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Toda la lógica del flujo de alquiler vive aquí (RNF-12).
 * Los controladores solo validan la entrada y llaman a estos métodos.
 */
class ReservaService
{
    public function __construct(private readonly ComprobanteService $comprobantes) {}

    /**
     * CU-01: crear una reserva (RF-12 a RF-15, RN-01, RN-02, RN-03, RN-09, RN-10, RN-11).
     *
     * @param  list<int>  $equipoIds
     */
    public function crear(User $cliente, array $equipoIds, string $fechaInicio, string $fechaFin): Reserva
    {
        $cliente->refresh(); // leemos la deuda y el bloqueo actuales, no una copia vieja

        if (! $cliente->puedeReservar()) {
            throw ReglaNegocioException::prohibido(
                $cliente->bloqueado
                    ? 'Tu cuenta está bloqueada. Comunícate con el administrador.'
                    : "Tienes una deuda pendiente de $ {$cliente->deuda}. Págala para poder reservar."
            );
        }

        $inicio = Carbon::parse($fechaInicio)->startOfDay();
        $fin = Carbon::parse($fechaFin)->startOfDay();
        $dias = (int) $inicio->diffInDays($fin);

        if ($dias < 1 || $dias > config('alquiler.max_dias_alquiler')) {
            throw new ReglaNegocioException('La duración del alquiler debe estar entre 1 y '.config('alquiler.max_dias_alquiler').' días.', 422);
        }

        $equipoIds = array_values(array_unique($equipoIds));

        return DB::transaction(function () use ($cliente, $equipoIds, $inicio, $fin, $dias) {
            // Bloqueamos las filas de los equipos: si otra petición intenta reservar
            // los mismos equipos al mismo tiempo, espera aquí hasta que terminemos (RNF-08).
            $equipos = Equipo::whereIn('id', $equipoIds)->orderBy('id')->lockForUpdate()->get();

            if ($equipos->count() !== count($equipoIds)) {
                throw new ReglaNegocioException('Uno o más equipos no existen.', 404);
            }

            $noDisponibles = $equipos->filter(fn (Equipo $e) => $e->estado !== EstadoEquipo::DISPONIBLE);
            if ($noDisponibles->isNotEmpty()) {
                throw new ReglaNegocioException('Hay equipos que no están disponibles para alquilar.', 409, [
                    'equipos' => $noDisponibles->map(fn (Equipo $e) => ['id' => $e->id, 'nombre' => $e->nombre, 'estado' => $e->estado->value])->values(),
                ]);
            }

            $ocupados = Equipo::whereIn('id', $equipoIds)
                ->ocupadosEntre($inicio->toDateString(), $fin->toDateString())
                ->get(['id', 'nombre']);
            if ($ocupados->isNotEmpty()) {
                throw new ReglaNegocioException('Hay equipos ya reservados en esas fechas.', 409, [
                    'equipos' => $ocupados->map(fn (Equipo $e) => ['id' => $e->id, 'nombre' => $e->nombre])->values(),
                ]);
            }

            // RN-02 y RN-03: cálculo de montos
            $subtotal = $equipos->sum(fn (Equipo $e) => (float) $e->tarifa_diaria * $dias);
            $descuento = $dias >= config('alquiler.dias_para_descuento')
                ? round($subtotal * config('alquiler.porcentaje_descuento'), 2)
                : 0;
            $deposito = $equipos->sum(fn (Equipo $e) => (float) $e->monto_deposito);

            $reserva = Reserva::create([
                'empresa_id' => $cliente->empresa_id, // RF-48: la reserva es de la empresa del cliente
                'codigo' => 'RES-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'cliente_id' => $cliente->id,
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'dias' => $dias,
                'estado' => EstadoReserva::PENDIENTE_PAGO,
                'subtotal' => round($subtotal, 2),
                'descuento' => $descuento,
                'total_alquiler' => round($subtotal - $descuento, 2),
                'total_deposito' => round($deposito, 2),
                'expira_en' => now()->addMinutes(config('alquiler.plazo_pago_minutos')),
            ]);

            foreach ($equipos as $equipo) {
                // RN-12: guardamos el precio del momento
                $reserva->items()->create([
                    'equipo_id' => $equipo->id,
                    'tarifa_aplicada' => $equipo->tarifa_diaria,
                    'deposito_aplicado' => $equipo->monto_deposito,
                    'subtotal' => round((float) $equipo->tarifa_diaria * $dias, 2),
                ]);
            }

            $this->registrarHistorial($reserva, null, EstadoReserva::PENDIENTE_PAGO, $cliente, 'Reserva creada');

            return $reserva;
        });
    }

    /**
     * RF-16: pagar alquiler + depósito. RF-45: emite la factura, con cédula o con los datos de una empresa.
     *
     * @param  array{ruc: string, razon_social: string}|null  $empresa
     */
    public function pagar(Reserva $reserva, User $cliente, MetodoPago $metodo, ?string $referencia = null, ?array $empresa = null): Reserva
    {
        [$reserva, $comprobante] = DB::transaction(function () use ($reserva, $cliente, $metodo, $referencia, $empresa) {
            $reserva = $this->bloquear($reserva);

            if ($reserva->estado === EstadoReserva::PENDIENTE_PAGO && $reserva->expira_en->isPast()) {
                // El plazo venció pero la tarea automática aún no la procesó.
                throw new ReglaNegocioException('El plazo de pago de esta reserva ya venció. Crea una nueva reserva.');
            }

            $this->cambiarEstado($reserva, EstadoReserva::CONFIRMADA, $cliente, "Pago con {$metodo->value}");

            $this->registrarPago($reserva, $cliente, TipoPago::ALQUILER, (float) $reserva->total_alquiler, $metodo, $referencia);
            $this->registrarPago($reserva, $cliente, TipoPago::DEPOSITO, (float) $reserva->total_deposito, $metodo, $referencia);

            $reserva->update(['pagado_en' => now()]);

            return [$reserva, $this->comprobantes->emitirPorPago($reserva, $empresa)];
        });

        // Fuera de la transacción: el correo con el PDF se procesa en la cola (worker) y no bloquea filas.
        EnviarComprobante::dispatch($comprobante);

        return $reserva;
    }

    /** RF-17 y RN-08: cancelar con política de reembolso. */
    public function cancelar(Reserva $reserva, User $usuario, ?string $motivo = null): Reserva
    {
        [$reserva, $nota] = DB::transaction(function () use ($reserva, $usuario, $motivo) {
            $reserva = $this->bloquear($reserva);
            $estabaPagada = $reserva->estado === EstadoReserva::CONFIRMADA;

            $this->cambiarEstado($reserva, EstadoReserva::CANCELADA, $usuario, $motivo ?? 'Cancelada por el usuario');

            $reembolso = 0.0;
            $nota = null;
            if ($estabaPagada) {
                $horasDeAnticipacion = now()->diffInHours($reserva->fecha_inicio->copy()->startOfDay(), false);
                $porcentaje = $horasDeAnticipacion >= config('alquiler.horas_cancelacion_sin_penalidad')
                    ? 1.0
                    : config('alquiler.porcentaje_reembolso_tardio');

                // El depósito siempre se devuelve completo.
                $reembolso = round((float) $reserva->total_alquiler * $porcentaje + (float) $reserva->total_deposito, 2);
                $this->registrarPago($reserva, $reserva->cliente, TipoPago::REEMBOLSO, $reembolso, null, 'Cancelación');
                $nota = $this->comprobantes->emitirNotaCredito($reserva, round($reembolso - (float) $reserva->total_deposito, 2));
            }

            $reserva->update(['cancelado_en' => now(), 'monto_reembolso' => $reembolso]);

            return [$reserva, $nota];
        });

        if ($nota) {
            EnviarComprobante::dispatch($nota);
        }

        return $reserva;
    }

    /** RF-20 y RF-21: el empleado entrega los equipos. */
    public function entregar(Reserva $reserva, User $empleado): Reserva
    {
        return DB::transaction(function () use ($reserva, $empleado) {
            $reserva = $this->bloquear($reserva);

            if ($reserva->estado === EstadoReserva::CONFIRMADA && today()->lt($reserva->fecha_inicio)) {
                throw new ReglaNegocioException('No se puede entregar antes de la fecha de inicio ('.$reserva->fecha_inicio->toDateString().').');
            }

            if ($reserva->estado === EstadoReserva::CONFIRMADA) {
                $this->verificarEquiposEnAlmacen($reserva);
            }

            $this->cambiarEstado($reserva, EstadoReserva::EN_CURSO, $empleado, 'Equipos entregados al cliente');
            $reserva->update(['entregado_en' => now()]);

            return $reserva;
        });
    }

    /** RF-22 y RN-05: el cliente devuelve los equipos; se calcula la multa por retraso. */
    public function devolver(Reserva $reserva, User $empleado): Reserva
    {
        return DB::transaction(function () use ($reserva, $empleado) {
            $reserva = $this->bloquear($reserva);

            $diasAtraso = max(0, (int) $reserva->fecha_fin->diffInDays(today(), false));
            $factor = config('alquiler.factor_multa_retraso');

            $this->cambiarEstado(
                $reserva,
                EstadoReserva::DEVUELTA,
                $empleado,
                $diasAtraso > 0 ? "Devuelta con {$diasAtraso} día(s) de atraso" : 'Devuelta a tiempo'
            );

            $multaTotal = 0.0;
            foreach ($reserva->items as $item) {
                $multa = round($diasAtraso * (float) $item->tarifa_aplicada * $factor, 2);
                $item->update(['multa' => $multa]);
                $multaTotal += $multa;
            }

            $reserva->update([
                'devuelto_en' => now(),
                'dias_atraso' => $diasAtraso,
                'multa_retraso' => round($multaTotal, 2),
            ]);

            return $reserva;
        });
    }

    /**
     * RF-23 a RF-25, RN-06 y RN-07: inspección de cada equipo y liquidación final.
     *
     * @param  list<array{reserva_item_id:int, observaciones?:string, danos?:list<array{descripcion:string, severidad:string, foto_url?:string}>}>  $inspecciones
     */
    public function inspeccionar(Reserva $reserva, User $empleado, array $inspecciones): Reserva
    {
        return DB::transaction(function () use ($reserva, $empleado, $inspecciones) {
            $reserva = $this->bloquear($reserva);

            if ($reserva->estado !== EstadoReserva::DEVUELTA) {
                throw ReglaNegocioException::transicionInvalida($reserva->estado->value, EstadoReserva::CERRADA->value);
            }

            $items = $reserva->items()->with('equipo')->get()->keyBy('id');
            $enviados = collect($inspecciones)->pluck('reserva_item_id')->map(fn ($id) => (int) $id)->sort()->values();

            if ($enviados->all() !== $items->keys()->sort()->values()->all()) {
                throw new ReglaNegocioException('Debes inspeccionar cada equipo de la reserva exactamente una vez.', 422, [
                    'reserva_item_ids_esperados' => $items->keys()->values(),
                ]);
            }

            $costoDanosTotal = 0.0;

            foreach ($inspecciones as $datos) {
                $item = $items[(int) $datos['reserva_item_id']];
                $danos = $datos['danos'] ?? [];

                $inspeccion = $item->inspeccion()->create([
                    'empleado_id' => $empleado->id,
                    'estado_general' => empty($danos) ? 'BUENO' : 'CON_DANOS',
                    'observaciones' => $datos['observaciones'] ?? null,
                ]);

                $valorReposicion = (float) $item->equipo->valor_reposicion;
                $costoItem = 0.0;
                $peorSeveridad = null;

                foreach ($danos as $d) {
                    $severidad = SeveridadDano::from($d['severidad']);
                    $costo = round($valorReposicion * $severidad->porcentaje(), 2);

                    $inspeccion->danos()->create([
                        'descripcion' => $d['descripcion'],
                        'severidad' => $severidad,
                        'costo' => $costo,
                        'foto_url' => $d['foto_url'] ?? null,
                    ]);

                    $costoItem += $costo;
                    if ($peorSeveridad === null || $severidad->porcentaje() > $peorSeveridad->porcentaje()) {
                        $peorSeveridad = $severidad;
                    }
                }

                // Nunca se cobra más que el valor del equipo.
                $costoItem = min($costoItem, $valorReposicion);
                $item->update(['costo_danos' => $costoItem]);
                $costoDanosTotal += $costoItem;

                // RF-25: un equipo dañado sale de circulación.
                if ($peorSeveridad !== null && $peorSeveridad !== SeveridadDano::LEVE) {
                    $item->equipo->update(['estado' => $peorSeveridad->estadoEquipoResultante()]);
                }
            }

            // RN-07: liquidación
            $multa = (float) $reserva->multa_retraso;
            $costoDanosTotal = round($costoDanosTotal, 2);
            $saldo = round((float) $reserva->total_deposito - $multa - $costoDanosTotal, 2);
            $cliente = $reserva->cliente;

            if ($multa > 0) {
                $this->registrarPago($reserva, $cliente, TipoPago::MULTA, $multa, null, 'Descontado del depósito');
            }
            if ($costoDanosTotal > 0) {
                $this->registrarPago($reserva, $cliente, TipoPago::DANO, $costoDanosTotal, null, 'Descontado del depósito');
            }

            $reembolso = max(0, $saldo);
            $deuda = max(0, -$saldo);

            if ($reembolso > 0) {
                $this->registrarPago($reserva, $cliente, TipoPago::REEMBOLSO, $reembolso, null, 'Devolución de depósito');
            }
            if ($deuda > 0) {
                // RF-27: el cliente no podrá reservar hasta pagar (RN-09).
                $cliente->update(['deuda' => round((float) $cliente->deuda + $deuda, 2)]);
            }

            $this->cambiarEstado(
                $reserva,
                EstadoReserva::CERRADA,
                $empleado,
                $deuda > 0 ? "Liquidada con deuda de $ {$deuda}" : "Liquidada con reembolso de $ {$reembolso}"
            );

            $reserva->update([
                'costo_danos' => $costoDanosTotal,
                'monto_reembolso' => $reembolso,
                'monto_deuda' => $deuda,
                'cerrado_en' => now(),
            ]);

            return $reserva;
        });
    }

    /** RF-28: el cliente paga (total o parcialmente) su deuda. */
    public function pagarDeuda(User $cliente, float $monto, MetodoPago $metodo, ?string $referencia = null): User
    {
        return DB::transaction(function () use ($cliente, $monto, $metodo, $referencia) {
            $cliente = User::whereKey($cliente->id)->lockForUpdate()->firstOrFail();
            $deuda = (float) $cliente->deuda;

            if ($deuda <= 0) {
                throw new ReglaNegocioException('No tienes deudas pendientes.');
            }
            if ($monto > $deuda) {
                throw new ReglaNegocioException("El monto supera tu deuda ($ {$cliente->deuda}).", 422);
            }

            $cliente->pagos()->create([
                'empresa_id' => $cliente->empresa_id,
                'tipo' => TipoPago::PAGO_DEUDA,
                'monto' => $monto,
                'metodo' => $metodo,
                'referencia' => $referencia,
            ]);
            $cliente->update(['deuda' => round($deuda - $monto, 2)]);

            return $cliente;
        });
    }

    /** RF-29: tarea automática. Devuelve cuántas reservas expiraron. */
    public function expirarVencidas(): int
    {
        $ids = Reserva::where('estado', EstadoReserva::PENDIENTE_PAGO)
            ->where('expira_en', '<=', now())
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $reserva = Reserva::whereKey($id)->lockForUpdate()->first();
                // Puede que el cliente haya pagado justo ahora.
                if ($reserva?->estado === EstadoReserva::PENDIENTE_PAGO) {
                    $this->cambiarEstado($reserva, EstadoReserva::EXPIRADA, null, 'No se pagó dentro del plazo');
                }
            });
        }

        return $ids->count();
    }

    /** RF-30: tarea automática. Devuelve cuántas reservas se marcaron como retrasadas. */
    public function marcarRetrasadas(): int
    {
        $ids = Reserva::where('estado', EstadoReserva::EN_CURSO)
            ->whereDate('fecha_fin', '<', today())
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $reserva = Reserva::whereKey($id)->lockForUpdate()->first();
                if ($reserva?->estado === EstadoReserva::EN_CURSO) {
                    $this->cambiarEstado($reserva, EstadoReserva::RETRASADA, null, 'Pasó la fecha de devolución');
                }
            });
        }

        return $ids->count();
    }

    // ---------------------------------------------------------------------
    // Ayudantes internos
    // ---------------------------------------------------------------------

    /** Vuelve a leer la reserva bloqueando su fila hasta el fin de la transacción. */
    private function bloquear(Reserva $reserva): Reserva
    {
        return Reserva::whereKey($reserva->id)->lockForUpdate()->firstOrFail();
    }

    /** RN-13: solo se entregan equipos operativos y que no tenga otro cliente. */
    private function verificarEquiposEnAlmacen(Reserva $reserva): void
    {
        // Se bloquean las filas para que dos entregas simultáneas no usen el mismo equipo.
        $equipos = Equipo::whereIn('id', $reserva->items()->pluck('equipo_id'))->orderBy('id')->lockForUpdate()->get();
        $detalle = fn ($lista) => ['equipos' => $lista->map(fn (Equipo $e) => ['id' => $e->id, 'nombre' => $e->nombre])->values()];

        $noOperativos = $equipos->filter(fn (Equipo $e) => $e->estado !== EstadoEquipo::DISPONIBLE);
        if ($noOperativos->isNotEmpty()) {
            throw new ReglaNegocioException('No se puede entregar: hay equipos en mantenimiento o dados de baja.', 409, $detalle($noOperativos));
        }

        $sinDevolver = Equipo::whereIn('id', $equipos->modelKeys())
            ->whereHas('reservaItems.reserva', fn ($q) => $q->sinDevolver()->whereKeyNot($reserva->id))
            ->get();
        if ($sinDevolver->isNotEmpty()) {
            throw new ReglaNegocioException('No se puede entregar: otro cliente todavía no devuelve estos equipos.', 409, $detalle($sinDevolver));
        }
    }

    /** Aplica la máquina de estados (sección 3.1) y deja registro en la auditoría (RF-32). */
    private function cambiarEstado(Reserva $reserva, EstadoReserva $nuevo, ?User $usuario, ?string $motivo): void
    {
        $anterior = $reserva->estado;

        if (! $anterior->puedePasarA($nuevo)) {
            throw ReglaNegocioException::transicionInvalida($anterior->value, $nuevo->value);
        }

        $reserva->update(['estado' => $nuevo]);
        $this->registrarHistorial($reserva, $anterior, $nuevo, $usuario, $motivo);
    }

    private function registrarHistorial(Reserva $reserva, ?EstadoReserva $anterior, EstadoReserva $nuevo, ?User $usuario, ?string $motivo): void
    {
        $reserva->historial()->create([
            'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo,
            'usuario_id' => $usuario?->id,
            'motivo' => $motivo,
        ]);
    }

    private function registrarPago(Reserva $reserva, User $usuario, TipoPago $tipo, float $monto, ?MetodoPago $metodo, ?string $referencia): void
    {
        $reserva->pagos()->create([
            'empresa_id' => $reserva->empresa_id,
            'usuario_id' => $usuario->id,
            'tipo' => $tipo,
            'monto' => round($monto, 2),
            'metodo' => $metodo,
            'referencia' => $referencia,
        ]);
    }
}
