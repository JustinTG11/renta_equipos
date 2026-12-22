<?php

namespace Tests\Feature;

use App\Jobs\EnviarComprobante;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** U4 T1: ruta única PUT /reservas/{id}/estado y envío del comprobante por la cola. */
class EstadoReservaYColaTest extends TestCase
{
    use RefreshDatabase;

    private User $cliente;

    private User $empleado;

    private Equipo $camara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-03-01 10:00:00'));
        $this->cliente = User::factory()->create();
        $this->empleado = User::factory()->empleado()->create();
        $this->camara = Equipo::factory()->create();
    }

    public function test_el_personal_entrega_y_recibe_con_put_estado(): void
    {
        $id = $this->reservaPagada();

        $this->travelTo(Carbon::parse('2027-03-05 09:00'));
        Sanctum::actingAs($this->empleado);
        $this->putJson("/api/reservas/{$id}/estado", ['estado' => 'EN_CURSO'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'EN_CURSO');

        $this->travelTo(Carbon::parse('2027-03-08 16:00'));
        $this->putJson("/api/reservas/{$id}/estado", ['estado' => 'DEVUELTA'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'DEVUELTA');
    }

    public function test_el_cliente_cancela_su_reserva_con_put_estado(): void
    {
        $id = $this->reservaPagada();

        Sanctum::actingAs($this->cliente);
        $this->putJson("/api/reservas/{$id}/estado", ['estado' => 'CANCELADA', 'motivo' => 'Cambio de planes'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'CANCELADA');
    }

    public function test_el_cliente_no_puede_marcar_su_reserva_como_entregada(): void
    {
        $id = $this->reservaPagada();

        Sanctum::actingAs($this->cliente);
        $this->putJson("/api/reservas/{$id}/estado", ['estado' => 'EN_CURSO'])->assertForbidden();
    }

    public function test_rechaza_estados_que_necesitan_su_propia_ruta_y_transiciones_invalidas(): void
    {
        $id = $this->reservaPagada();
        Sanctum::actingAs($this->empleado);

        $this->putJson("/api/reservas/{$id}/estado", ['estado' => 'CERRADA'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('estado');

        // CONFIRMADA → DEVUELTA no está permitida por la máquina de estados
        $this->putJson("/api/reservas/{$id}/estado", ['estado' => 'DEVUELTA'])->assertStatus(409);
    }

    public function test_el_pago_envia_el_comprobante_a_la_cola(): void
    {
        Queue::fake();

        $this->reservaPagada();

        Queue::assertPushed(EnviarComprobante::class, 1);
    }

    private function reservaPagada(): int
    {
        Sanctum::actingAs($this->cliente);
        $id = $this->postJson('/api/reservas', [
            'equipos' => [$this->camara->id],
            'fecha_inicio' => '2027-03-05',
            'fecha_fin' => '2027-03-08',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/reservas/{$id}/pagar", ['metodo' => 'DEUNA'])->assertOk();

        return $id;
    }
}
