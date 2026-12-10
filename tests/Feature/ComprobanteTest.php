<?php

namespace Tests\Feature;

use App\Enums\EstadoCorreo;
use App\Enums\EstadoReserva;
use App\Enums\TipoComprobante;
use App\Mail\ComprobanteEmitido;
use App\Models\Comprobante;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ComprobanteService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** RF-45 y RF-46: facturación electrónica simulada y envío por correo. */
class ComprobanteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-01 10:00:00'));
    }

    public function test_al_pagar_se_emite_una_factura_solo_por_el_alquiler_y_llega_al_correo(): void
    {
        Mail::fake();
        $reserva = $this->reservar($cliente = User::factory()->create(['email' => 'cliente@correo.com']));
        $this->pagar($reserva)->assertSessionHas('ok', fn ($m) => str_contains($m, 'Factura 001-001-000000001') && str_contains($m, 'cliente@correo.com'));

        $c = Comprobante::sole();
        $this->assertSame(TipoComprobante::FACTURA, $c->tipo);
        $this->assertSame($cliente->cedula, $c->receptor_documento);
        $this->assertSame(['208.70', '31.30', '240.00'], [$c->subtotal, $c->iva, $c->total]); // 3 × 80, sin el depósito de 500
        $this->assertSame(EstadoCorreo::ENVIADO, $c->correo_estado);
        $this->assertTrue($c->esIntegro());

        Mail::assertSent(ComprobanteEmitido::class, function (ComprobanteEmitido $correo) {
            $correo->assertSeeInHtml('001-001-000000001');
            $correo->assertSeeInHtml('sin validez tributaria');

            return $correo->hasTo('cliente@correo.com') && count($correo->attachments()) === 1;
        });

        $this->pagar($this->reservar($cliente, '2027-03-10', '2027-03-12'));
        $this->assertSame('001-001-000000002', Comprobante::latest('id')->first()->codigo());
    }

    public function test_la_factura_a_una_empresa_exige_ruc_y_razon_social(): void
    {
        Mail::fake();
        $reserva = $this->reservar(User::factory()->create());

        $this->pagar($reserva, ['factura_con' => 'RUC'])->assertSessionHasErrors(['ruc', 'razon_social']);
        $this->pagar($reserva, ['factura_con' => 'RUC', 'ruc' => '9900000010', 'razon_social' => 'Estudio Luz SAC'])->assertSessionHasErrors('ruc');
        $this->pagar($reserva, ['factura_con' => 'OTRO'])->assertSessionHasErrors('factura_con');
        $this->assertSame(EstadoReserva::PENDIENTE_PAGO, $reserva->fresh()->estado);

        $this->pagar($reserva, ['factura_con' => 'RUC', 'ruc' => '9900000010001', 'razon_social' => 'Estudio Luz SAC'])->assertSessionHas('ok');
        $c = Comprobante::sole();
        $this->assertSame(['001-001-000000001', 'RUC', 'Estudio Luz SAC'], [$c->codigo(), $c->tipoDocumento(), $c->receptor_nombre]);
    }

    public function test_al_cancelar_se_emite_una_nota_de_credito_por_el_alquiler_devuelto(): void
    {
        Mail::fake();
        $cliente = User::factory()->create();
        foreach ([['2027-03-10', '2027-03-13', '240.00'], ['2027-03-02', '2027-03-05', '120.00']] as [$inicio, $fin, $devuelto]) {
            $reserva = $this->reservar($cliente, $inicio, $fin);
            $this->pagar($reserva);
            $this->post("/reservas/{$reserva->id}/cancelar")->assertSessionHas('ok');

            [$factura, $nota] = $reserva->comprobantes()->get()->all();
            $this->assertSame(TipoComprobante::NOTA_CREDITO, $nota->tipo);
            $this->assertSame([$factura->id, $factura->numero, $devuelto], [$nota->referencia_id, $nota->numero, $nota->total]);
        }
        Mail::assertSentCount(4);
    }

    public function test_si_el_correo_falla_el_pago_no_se_pierde_y_se_puede_reenviar(): void
    {
        // Un servidor de correo que rechaza la conexión
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $reserva = $this->reservar(User::factory()->create());
        $this->pagar($reserva)->assertSessionHas('ok');

        $this->assertSame(EstadoReserva::CONFIRMADA, $reserva->fresh()->estado);
        $c = Comprobante::sole();
        $this->assertSame(EstadoCorreo::FALLIDO, $c->correo_estado);

        config(['mail.default' => 'array']);
        $this->post("/comprobantes/{$c->id}/enviar")->assertRedirect("/e/renta-equipos/reservas/{$reserva->id}")->assertSessionHas('ok');
        $this->assertSame(EstadoCorreo::ENVIADO, $c->fresh()->correo_estado);
    }

    public function test_a_los_usuarios_de_prueba_no_se_les_envia_correo(): void
    {
        Mail::fake();
        $this->pagar($this->reservar(User::factory()->create(['email' => 'juan@renta.test'])));

        Mail::assertNothingSent();
        $this->assertSame(EstadoCorreo::SIMULADO, Comprobante::sole()->correo_estado);
        $this->assertNull(User::factory()->make(['email' => 'juan@renta.test'])->routeNotificationForMail());
    }

    public function test_solo_el_dueno_y_el_personal_descargan_el_pdf(): void
    {
        Mail::fake();
        $this->pagar($this->reservar($dueno = User::factory()->create()));
        $url = '/comprobantes/'.Comprobante::sole()->id;

        foreach ([$dueno, User::factory()->empleado()->create()] as $usuario) {
            $pdf = $this->actingAs($usuario)->get("{$url}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
        $this->actingAs(User::factory()->create());
        $this->get("{$url}/pdf")->assertForbidden();
        $this->post("{$url}/enviar")->assertForbidden();
    }

    public function test_el_codigo_qr_lleva_a_una_pagina_publica_que_detecta_cambios(): void
    {
        Mail::fake();
        $cliente = User::factory()->create(['name' => 'Rosa Quispe', 'cedula' => '9912345678']);
        $this->pagar($this->reservar($cliente));
        $this->post('/logout');
        $c = Comprobante::sole();

        $this->get("/verificar/{$c->token}")->assertOk()->assertSee('coincide con nuestro registro')->assertSee('$ 240.00')
            ->assertSee('sin validez tributaria')->assertDontSee('Rosa Quispe')->assertDontSee('9912345678');

        DB::table('comprobantes')->update(['total' => 10]);
        $this->get("/verificar/{$c->token}")->assertOk()->assertSee('fueron alterados');
        $this->get('/verificar/00000000-0000-4000-8000-000000000000')->assertNotFound();
        $this->get('/verificar/1')->assertNotFound();
    }

    public function test_se_emiten_las_facturas_de_reservas_antiguas_una_sola_vez(): void
    {
        $this->seed(DatabaseSeeder::class);
        $antes = Comprobante::count();
        $this->assertSame(8, $antes); // 7 pagadas + 1 nota de crédito de la cancelada
        $totales = Comprobante::orderBy('total')->pluck('total')->all();
        Comprobante::whereNotNull('referencia_id')->delete();
        Comprobante::query()->delete();

        $this->artisan('comprobantes:emitir-faltantes')->assertSuccessful();
        $this->artisan('comprobantes:emitir-faltantes')->assertSuccessful();

        $this->assertSame($antes, Comprobante::count());
        $this->assertSame($totales, Comprobante::orderBy('total')->pluck('total')->all());
        $this->assertTrue(Comprobante::all()->every(fn (Comprobante $c) => $c->esIntegro() && $c->correo_estado === EstadoCorreo::NO_ENVIADO));
    }

    public function test_la_clave_de_acceso_sigue_la_estructura_del_sri(): void
    {
        Mail::fake();
        $reserva = $this->reservar(User::factory()->create(), '2027-03-10', '2027-03-13');
        $this->pagar($reserva);
        $this->post("/reservas/{$reserva->id}/cancelar");

        // fecha + tipo + RUC + ambiente de pruebas + serie + secuencial + código numérico + emisión normal + verificador
        foreach (['01', '04'] as $i => $tipo) {
            $clave = Comprobante::orderBy('id')->get()[$i]->clave_acceso;
            $this->assertMatchesRegularExpression("/^01032027{$tipo}99000000000011001001000000001\\d{8}1\\d$/", $clave);
            $this->assertSame(49, strlen($clave));
            $this->assertSame((int) substr($clave, -1), ComprobanteService::digitoVerificador(substr($clave, 0, 48)));
        }
        // 1×2 + 2×3 + 3×4 + 4×5 + 5×6 + 6×7 + 7×2 = 126; 126 mod 11 = 5; 11 − 5 = 6
        $this->assertSame(6, ComprobanteService::digitoVerificador('7654321'));
        $this->assertSame(0, ComprobanteService::digitoVerificador('0'));
        $this->assertSame(1, ComprobanteService::digitoVerificador('6'));
    }

    private function reservar(User $cliente, string $inicio = '2027-03-05', string $fin = '2027-03-08'): Reserva
    {
        $this->actingAs($cliente)->post('/reservas', [
            'equipos' => [Equipo::factory()->create(['tarifa_diaria' => 80, 'monto_deposito' => 500])->id], 'fecha_inicio' => $inicio, 'fecha_fin' => $fin,
        ])->assertRedirect();

        return Reserva::latest('id')->firstOrFail();
    }

    private function pagar(Reserva $reserva, array $datos = [])
    {
        return $this->post("/reservas/{$reserva->id}/pagar", ['metodo' => 'DEUNA', ...$datos]);
    }
}
