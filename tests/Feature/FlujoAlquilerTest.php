<?php

namespace Tests\Feature;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ReporteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Pruebas de las reglas de negocio del flujo de alquiler (RNF-14).
 * Equipo de referencia: tarifa S/ 80, depósito S/ 500, valor de reposición S/ 2 000.
 */
class FlujoAlquilerTest extends TestCase
{
    use RefreshDatabase;

    private User $cliente;

    private User $empleado;

    private Equipo $camara;

    protected function setUp(): void
    {
        parent::setUp();

        // "Hoy" es lunes 1 de marzo de 2027, 10:00 a. m.
        $this->travelTo(Carbon::parse('2027-03-01 10:00:00'));

        $this->cliente = User::factory()->create();
        $this->empleado = User::factory()->empleado()->create();
        $this->camara = Equipo::factory()->create();
    }

    // ------------------------------------------------------------------
    // Creación y precio (RN-01, RN-02, RN-03, RN-04)
    // ------------------------------------------------------------------

    public function test_crea_reserva_pendiente_de_pago_y_calcula_montos(): void
    {
        $respuesta = $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08');

        $respuesta->assertCreated()
            ->assertJsonPath('data.estado', 'PENDIENTE_PAGO')
            ->assertJsonPath('data.dias', 3)
            ->assertJsonPath('data.montos.total_alquiler', '240.00')
            ->assertJsonPath('data.montos.total_deposito', '500.00')
            ->assertJsonPath('data.montos.total_a_pagar', '740.00')
            ->assertJsonPath('data.expira_en', now()->addMinutes(30)->toIso8601String())
            ->assertJsonCount(1, 'data.historial');
    }

    public function test_aplica_15_por_ciento_de_descuento_desde_7_dias(): void
    {
        $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-12')
            ->assertCreated()
            ->assertJsonPath('data.montos.subtotal', '560.00')
            ->assertJsonPath('data.montos.descuento', '84.00')
            ->assertJsonPath('data.montos.total_alquiler', '476.00');
    }

    public function test_no_permite_reservar_el_mismo_equipo_en_fechas_que_se_cruzan(): void
    {
        $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->assertCreated();

        $otro = User::factory()->create();
        $this->reservar($otro, [$this->camara->id], '2027-03-07', '2027-03-10')
            ->assertStatus(409)
            ->assertJsonPath('detalle.equipos.0.id', $this->camara->id);
    }

    public function test_permite_reservas_consecutivas_sin_cruce(): void
    {
        $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->assertCreated();

        // La siguiente empieza el mismo día en que la anterior se devuelve.
        $this->reservar(User::factory()->create(), [$this->camara->id], '2027-03-08', '2027-03-10')->assertCreated();
    }

    public function test_no_permite_reservar_equipo_en_mantenimiento(): void
    {
        $this->camara->update(['estado' => EstadoEquipo::EN_MANTENIMIENTO]);

        $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->assertStatus(409);
    }

    public function test_reserva_no_pagada_expira_y_libera_el_equipo(): void
    {
        $id = $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->json('data.id');

        $this->travel(31)->minutes();
        $this->artisan('reservas:expirar')->assertSuccessful();

        $this->assertSame(EstadoReserva::EXPIRADA, Reserva::find($id)->estado);
        $this->pagar($this->cliente, $id)->assertStatus(409);
        $this->reservar(User::factory()->create(), [$this->camara->id], '2027-03-05', '2027-03-08')->assertCreated();
    }

    public function test_no_se_puede_pagar_despues_del_plazo_aunque_no_haya_corrido_la_tarea(): void
    {
        $id = $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->json('data.id');

        $this->travel(31)->minutes();

        $this->pagar($this->cliente, $id)->assertStatus(409);
    }

    // ------------------------------------------------------------------
    // Cancelación (RN-08)
    // ------------------------------------------------------------------

    public function test_cancelar_con_48_horas_de_anticipacion_reembolsa_todo(): void
    {
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');

        Sanctum::actingAs($this->cliente);
        $this->postJson("/api/reservas/{$id}/cancelar")
            ->assertOk()
            ->assertJsonPath('data.estado', 'CANCELADA')
            ->assertJsonPath('data.montos.monto_reembolso', '740.00');
    }

    public function test_cancelar_con_menos_de_48_horas_reembolsa_mitad_del_alquiler_y_todo_el_deposito(): void
    {
        $id = $this->reservaPagada('2027-03-02', '2027-03-05');

        Sanctum::actingAs($this->cliente);
        $this->postJson("/api/reservas/{$id}/cancelar")
            ->assertOk()
            ->assertJsonPath('data.montos.monto_reembolso', '620.00'); // 240 × 50 % + 500
    }

    // ------------------------------------------------------------------
    // Flujo completo y liquidación (RN-05, RN-06, RN-07)
    // ------------------------------------------------------------------

    public function test_flujo_completo_con_retraso_y_dano_leve_ejemplo_de_juan(): void
    {
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');

        $this->travelTo(Carbon::parse('2027-03-05 09:00'));
        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/entregar")->assertOk()->assertJsonPath('data.estado', 'EN_CURSO');

        // Pasa la fecha de devolución sin que el cliente devuelva.
        $this->travelTo(Carbon::parse('2027-03-09 08:00'));
        $this->artisan('reservas:marcar-retrasadas')->assertSuccessful();
        $this->assertSame(EstadoReserva::RETRASADA, Reserva::find($id)->estado);

        // Devuelve 2 días tarde.
        $this->travelTo(Carbon::parse('2027-03-10 17:00'));
        $this->postJson("/api/reservas/{$id}/devolver")
            ->assertOk()
            ->assertJsonPath('data.estado', 'DEVUELTA')
            ->assertJsonPath('data.montos.dias_atraso', 2)
            ->assertJsonPath('data.montos.multa_retraso', '240.00'); // 2 × 80 × 1.5

        $itemId = Reserva::find($id)->items()->value('id');
        $this->postJson("/api/reservas/{$id}/inspeccion", [
            'inspecciones' => [[
                'reserva_item_id' => $itemId,
                'observaciones' => 'Rayón en el lente',
                'danos' => [['descripcion' => 'Rayón superficial en el lente', 'severidad' => 'LEVE']],
            ]],
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', 'CERRADA')
            ->assertJsonPath('data.montos.costo_danos', '200.00')     // 10 % de 2 000
            ->assertJsonPath('data.montos.monto_reembolso', '60.00')  // 500 − 240 − 200
            ->assertJsonPath('data.montos.monto_deuda', '0.00')
            ->assertJsonCount(6, 'data.historial');

        $this->assertSame(EstadoEquipo::DISPONIBLE, $this->camara->fresh()->estado);
    }

    public function test_liquidacion_negativa_genera_deuda_que_impide_reservar_hasta_pagarla(): void
    {
        $id = $this->reservaDevuelta();
        $itemId = Reserva::find($id)->items()->value('id');

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/inspeccion", [
            'inspecciones' => [[
                'reserva_item_id' => $itemId,
                'danos' => [['descripcion' => 'Pantalla rota', 'severidad' => 'GRAVE']],
            ]],
        ])
            ->assertOk()
            ->assertJsonPath('data.montos.costo_danos', '1200.00')  // 60 % de 2 000
            ->assertJsonPath('data.montos.monto_deuda', '700.00');  // 1 200 − 500

        $this->assertSame(EstadoEquipo::EN_MANTENIMIENTO, $this->camara->fresh()->estado);
        $this->assertSame('700.00', $this->cliente->fresh()->deuda);

        $otroEquipo = Equipo::factory()->create();
        $this->reservar($this->cliente, [$otroEquipo->id], '2027-03-20', '2027-03-22')->assertForbidden();

        Sanctum::actingAs($this->cliente);
        $this->postJson('/api/perfil/pagar-deuda', ['monto' => 700, 'metodo' => 'EFECTIVO'])
            ->assertOk()
            ->assertJsonPath('usuario.puede_reservar', true);

        $this->reservar($this->cliente, [$otroEquipo->id], '2027-03-20', '2027-03-22')->assertCreated();
    }

    public function test_perdida_total_da_de_baja_el_equipo(): void
    {
        $id = $this->reservaDevuelta();
        $itemId = Reserva::find($id)->items()->value('id');

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/inspeccion", [
            'inspecciones' => [['reserva_item_id' => $itemId, 'danos' => [['descripcion' => 'Robada', 'severidad' => 'PERDIDA_TOTAL']]]],
        ])->assertOk()->assertJsonPath('data.montos.costo_danos', '2000.00');

        $this->assertSame(EstadoEquipo::DADO_DE_BAJA, $this->camara->fresh()->estado);
    }

    public function test_la_inspeccion_debe_incluir_todos_los_equipos_de_la_reserva(): void
    {
        $id = $this->reservaDevuelta();

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/inspeccion", [
            'inspecciones' => [['reserva_item_id' => 999999]],
        ])->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // Máquina de estados y seguridad (RNF-03, RF-04)
    // ------------------------------------------------------------------

    public function test_transicion_invalida_devuelve_409(): void
    {
        $id = $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->json('data.id');

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/devolver")
            ->assertStatus(409)
            ->assertJsonPath('message', 'No se puede pasar la reserva de PENDIENTE_PAGO a DEVUELTA.');
    }

    public function test_no_se_entrega_antes_de_la_fecha_de_inicio(): void
    {
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/entregar")->assertStatus(409);
    }

    public function test_un_equipo_retrasado_sigue_ocupado_hoy_pero_se_puede_reservar_mas_adelante(): void
    {
        $this->reservaRetrasada();
        $otro = User::factory()->create();

        $ids = collect($this->getJson('/api/equipos?desde=2027-03-10&hasta=2027-03-12')->assertOk()->json('data'))->pluck('id');
        $this->assertFalse($ids->contains($this->camara->id));
        $this->getJson("/api/equipos/{$this->camara->id}/disponibilidad")->assertOk()
            ->assertJsonPath('fechas_ocupadas.0.hasta', '2027-03-11');

        $this->reservar($otro, [$this->camara->id], '2027-03-10', '2027-03-12')->assertStatus(409);
        $this->reservar($otro, [$this->camara->id], '2027-03-15', '2027-03-17')->assertCreated();
    }

    public function test_no_se_entrega_un_equipo_que_otro_cliente_no_devolvio(): void
    {
        $retrasada = $this->reservaRetrasada();
        $otro = User::factory()->create();
        $id = $this->reservar($otro, [$this->camara->id], '2027-03-11', '2027-03-13')->assertCreated()->json('data.id');
        $this->pagar($otro, $id)->assertOk();
        $this->travelTo(Carbon::parse('2027-03-11 10:00:00'));

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/entregar")->assertStatus(409)
            ->assertJsonPath('detalle.equipos.0.id', $this->camara->id);
        $this->assertSame(EstadoReserva::CONFIRMADA, Reserva::find($id)->estado);

        $this->postJson("/api/reservas/{$retrasada}/devolver")->assertOk();
        $this->postJson("/api/reservas/{$id}/entregar")->assertOk();
    }

    public function test_no_se_entrega_un_equipo_en_mantenimiento(): void
    {
        $id = $this->reservaPagada('2027-03-01', '2027-03-03');
        $this->camara->update(['estado' => EstadoEquipo::EN_MANTENIMIENTO]);

        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/entregar")->assertStatus(409);
        $this->assertSame(EstadoReserva::CONFIRMADA, Reserva::find($id)->estado);
    }

    public function test_los_ingresos_descuentan_el_alquiler_devuelto_al_cancelar(): void
    {
        $admin = User::factory()->admin()->create();
        $ingresos = function () use ($admin) {
            Sanctum::actingAs($admin);

            return (float) $this->getJson('/api/reportes/ingresos?desde=2027-03-01&hasta=2027-03-01')->assertOk()->json('resumen.ingresos_del_negocio');
        };

        // Alquiler de S/ 240 cancelado con más de 48 h: se devuelve todo.
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');
        $this->assertSame(240.0, $ingresos());
        Sanctum::actingAs($this->cliente);
        $this->postJson("/api/reservas/{$id}/cancelar")->assertOk();
        $this->assertSame(0.0, $ingresos());

        // Cancelado con menos de 48 h: el negocio se queda con la mitad.
        $id = $this->reservaPagada('2027-03-02', '2027-03-05');
        Sanctum::actingAs($this->cliente);
        $this->postJson("/api/reservas/{$id}/cancelar")->assertOk();
        $this->assertSame(120.0, $ingresos());
    }

    public function test_el_ranking_ordena_por_alquileres_y_desempata_por_ingresos(): void
    {
        $barato = Equipo::factory()->create(['tarifa_diaria' => 10]);
        $caro = Equipo::factory()->create(['tarifa_diaria' => 200]);
        $reservas = [[$barato, '2027-03-05', '2027-03-06'], [$caro, '2027-03-05', '2027-03-06'], [$this->camara, '2027-03-05', '2027-03-06'], [$this->camara, '2027-03-10', '2027-03-11']];
        foreach ($reservas as [$equipo, $desde, $hasta]) {
            $id = $this->reservar($this->cliente, [$equipo->id], $desde, $hasta)->assertCreated()->json('data.id');
            $this->pagar($this->cliente, $id)->assertOk();
        }

        $ids = app(ReporteService::class)->equiposMasAlquilados()->pluck('id')->all();

        $this->assertSame([$this->camara->id, $caro->id, $barato->id], $ids);
    }

    /** La cámara debía volver el 8 de marzo; hoy es 10 y el cliente aún la tiene. */
    private function reservaRetrasada(): int
    {
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');
        $this->travelTo(Carbon::parse('2027-03-05 10:00:00'));
        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/entregar")->assertOk();
        $this->travelTo(Carbon::parse('2027-03-10 10:00:00'));
        $this->artisan('reservas:marcar-retrasadas');

        return $id;
    }

    public function test_un_cliente_no_puede_ver_ni_pagar_reservas_ajenas(): void
    {
        $id = $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->json('data.id');
        $intruso = User::factory()->create();

        Sanctum::actingAs($intruso);
        $this->getJson("/api/reservas/{$id}")->assertForbidden();
        $this->pagar($intruso, $id)->assertForbidden();
    }

    public function test_un_cliente_no_puede_hacer_operaciones_de_empleado(): void
    {
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');

        Sanctum::actingAs($this->cliente);
        $this->postJson("/api/reservas/{$id}/entregar")->assertForbidden();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->postJson('/api/reservas', [])->assertUnauthorized();
    }

    public function test_el_catalogo_oculta_equipos_ocupados_en_las_fechas_pedidas(): void
    {
        $libre = Equipo::factory()->create();
        $this->reservar($this->cliente, [$this->camara->id], '2027-03-05', '2027-03-08')->assertCreated();

        $ids = collect($this->getJson('/api/equipos?desde=2027-03-06&hasta=2027-03-07')->assertOk()->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($libre->id));
        $this->assertFalse($ids->contains($this->camara->id));
    }

    public function test_el_admin_registra_equipos_y_el_cliente_no_puede(): void
    {
        $datos = [
            'categoria_id' => $this->camara->categoria_id,
            'nombre' => 'GoPro Hero 12',
            'marca' => 'GoPro',
            'numero_serie' => 'RE-2001',
            'tarifa_diaria' => 45,
            'monto_deposito' => 300,
            'valor_reposicion' => 1600,
        ];

        Sanctum::actingAs($this->cliente);
        $this->postJson('/api/equipos', $datos)->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/equipos', $datos)
            ->assertCreated()
            ->assertJsonPath('data.estado', 'DISPONIBLE');
        $this->postJson('/api/equipos', $datos)->assertStatus(422); // número de serie repetido
    }

    // ------------------------------------------------------------------
    // Ayudantes
    // ------------------------------------------------------------------

    private function reservar(User $cliente, array $equipos, string $inicio, string $fin)
    {
        Sanctum::actingAs($cliente);

        return $this->postJson('/api/reservas', [
            'equipos' => $equipos,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
        ]);
    }

    private function pagar(User $cliente, int $id)
    {
        Sanctum::actingAs($cliente);

        return $this->postJson("/api/reservas/{$id}/pagar", ['metodo' => 'YAPE']);
    }

    private function reservaPagada(string $inicio, string $fin): int
    {
        $id = $this->reservar($this->cliente, [$this->camara->id], $inicio, $fin)->assertCreated()->json('data.id');
        $this->pagar($this->cliente, $id)->assertOk();

        return $id;
    }

    /** Reserva de 3 días entregada y devuelta a tiempo, lista para inspección. */
    private function reservaDevuelta(): int
    {
        $id = $this->reservaPagada('2027-03-05', '2027-03-08');

        $this->travelTo(Carbon::parse('2027-03-05 09:00'));
        Sanctum::actingAs($this->empleado);
        $this->postJson("/api/reservas/{$id}/entregar")->assertOk();

        $this->travelTo(Carbon::parse('2027-03-08 16:00'));
        $this->postJson("/api/reservas/{$id}/devolver")->assertOk()->assertJsonPath('data.montos.multa_retraso', '0.00');

        return $id;
    }
}
