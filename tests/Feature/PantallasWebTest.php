<?php

namespace Tests\Feature;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pruebas de las pantallas web (Blade) con sesión de navegador. */
class PantallasWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-01 10:00:00'));
    }

    public function test_un_invitado_es_enviado_al_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/e/renta-equipos/login');
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@test.com']);

        $this->post('/login', ['email' => 'ana@test.com', 'password' => 'mal'])
            ->assertRedirect()->assertSessionHas('error', 'Correo o contraseña incorrectos.');
        $this->assertGuest();

        $this->post('/login', ['email' => 'ana@test.com', 'password' => 'password'])->assertRedirect('/e/renta-equipos/dashboard');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_los_botones_de_prueba_del_login_entran_con_usuarios_que_existen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $html = $this->get('/login')->assertOk()->assertSee('Entrar como Administrador')->getContent();

        preg_match_all('/name="email" value="([^"]+)">\s*<input type="hidden" name="password" value="([^"]+)"/', $html, $botones, PREG_SET_ORDER);
        $this->assertCount(4, $botones);

        foreach ($botones as [, $correo, $clave]) {
            $this->post('/login', ['email' => $correo, 'password' => $clave])->assertRedirect('/e/renta-equipos/dashboard');
            $this->assertAuthenticatedAs(User::where('email', $correo)->firstOrFail());
            $this->post('/logout');
        }
    }

    public function test_un_usuario_bloqueado_no_puede_entrar(): void
    {
        User::factory()->create(['email' => 'b@test.com', 'bloqueado' => true]);

        $this->post('/login', ['email' => 'b@test.com', 'password' => 'password'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_al_bloquear_a_un_usuario_se_cierra_su_sesion_web(): void
    {
        $usuario = User::factory()->create(['email' => 'c@test.com']);
        $this->post('/login', ['email' => 'c@test.com', 'password' => 'password'])->assertRedirect('/e/renta-equipos/dashboard');

        $usuario->update(['bloqueado' => true]);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect('/e/renta-equipos/login')->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_cada_rol_ve_su_dashboard_y_sus_menus(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee('Mis reservas')->assertDontSee('Operaciones');
        $this->actingAs(User::factory()->empleado()->create())->get('/dashboard')->assertOk()->assertSee('Por inspeccionar')->assertDontSee('Reportes');
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->assertSee('Ingresos del mes')->assertSee('Reportes');
    }

    public function test_el_cliente_no_entra_a_pantallas_del_personal(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/operaciones')->assertForbidden();
        $this->get('/admin/reportes')->assertForbidden();
        $this->get('/admin/equipos')->assertForbidden();
    }

    public function test_flujo_completo_con_formularios(): void
    {
        $cliente = User::factory()->create();
        $empleado = User::factory()->empleado()->create();
        $equipo = Equipo::factory()->create(); // $ 80 por día, depósito 500, valor 2 000

        // El cliente reserva y paga
        $this->actingAs($cliente)->post('/reservas', [
            'equipos' => [$equipo->id], 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-04',
        ])->assertRedirect();
        $reserva = Reserva::firstOrFail();
        $this->get("/reservas/{$reserva->id}")->assertOk()->assertSee($reserva->codigo)->assertSee('$ 740.00');
        $this->post("/reservas/{$reserva->id}/pagar", ['metodo' => 'DEUNA'])->assertSessionHas('ok');

        // Otra reserva del mismo equipo en fechas cruzadas vuelve con error
        $this->from('/e/renta-equipos/reservas/nueva')->post('/reservas', [
            'equipos' => [$equipo->id], 'fecha_inicio' => '2027-03-02', 'fecha_fin' => '2027-03-03',
        ])->assertRedirect('/e/renta-equipos/reservas/nueva')->assertSessionHas('error');

        // El empleado entrega, recibe e inspecciona con daño moderado
        $this->actingAs($empleado);
        $this->post("/reservas/{$reserva->id}/entregar")->assertSessionHas('ok');
        $this->post("/reservas/{$reserva->id}/devolver")->assertRedirect("/e/renta-equipos/reservas/{$reserva->id}/inspeccion");
        $this->get("/reservas/{$reserva->id}/inspeccion")->assertOk()->assertSee('Daño moderado');
        $this->post("/reservas/{$reserva->id}/inspeccion", [
            'inspecciones' => [[
                'reserva_item_id' => $reserva->items()->value('id'),
                'severidad' => 'MODERADO',
                'descripcion' => 'Tapa rota',
            ]],
        ])->assertRedirect("/e/renta-equipos/reservas/{$reserva->id}");

        $reserva->refresh();
        $this->assertSame(EstadoReserva::CERRADA, $reserva->estado);
        $this->assertSame('600.00', $reserva->costo_danos);      // 30 % de 2 000
        $this->assertSame('0.00', $reserva->monto_reembolso);
        $this->assertSame('100.00', $reserva->monto_deuda);      // 600 − 500
        $this->assertSame(EstadoEquipo::EN_MANTENIMIENTO, $equipo->fresh()->estado);
    }

    public function test_dano_sin_descripcion_muestra_error_de_validacion(): void
    {
        $reserva = $this->reservaDevuelta();

        $this->post("/reservas/{$reserva->id}/inspeccion", [
            'inspecciones' => [['reserva_item_id' => $reserva->items()->value('id'), 'severidad' => 'LEVE']],
        ])->assertSessionHasErrors('inspecciones.0.descripcion');
    }

    public function test_el_admin_registra_un_equipo_desde_el_formulario(): void
    {
        $categoria = Equipo::factory()->create()->categoria;

        $this->actingAs(User::factory()->admin()->create())->post('/admin/equipos', [
            'categoria_id' => $categoria->id, 'nombre' => 'GoPro Hero 12', 'marca' => 'GoPro',
            'numero_serie' => 'RE-9000', 'tarifa_diaria' => 45, 'monto_deposito' => 300, 'valor_reposicion' => 1600,
        ])->assertSessionHas('ok');

        $this->get('/admin/equipos')->assertOk()->assertSee('GoPro Hero 12');
        $this->get('/admin/reportes')->assertOk()->assertSee('Equipos más alquilados');
        $this->get('/admin/usuarios')->assertOk();
    }

    public function test_el_admin_edita_un_equipo_y_las_reservas_existentes_conservan_su_precio(): void
    {
        $equipo = Equipo::factory()->create(['tarifa_diaria' => 80]);
        $otro = Equipo::factory()->create();
        $cliente = User::factory()->create();
        $this->actingAs($cliente)->post('/reservas', ['equipos' => [$equipo->id], 'fecha_inicio' => '2027-03-05', 'fecha_fin' => '2027-03-08']);
        $datos = [
            'categoria_id' => $equipo->categoria_id, 'nombre' => 'Cámara editada', 'marca' => 'Sony', 'modelo' => '',
            'numero_serie' => $equipo->numero_serie, 'tarifa_diaria' => 95.5, 'monto_deposito' => 500, 'valor_reposicion' => 2000,
        ];

        $this->get("/admin/equipos/{$equipo->id}/editar")->assertForbidden();
        $this->put("/admin/equipos/{$equipo->id}", $datos)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get("/admin/equipos/{$equipo->id}/editar")->assertOk()->assertSee($equipo->numero_serie)->assertSee('value="80.00"', false);
        $this->put("/admin/equipos/{$equipo->id}", $datos)->assertRedirect('/e/renta-equipos/admin/equipos')->assertSessionHas('ok');

        $this->assertSame('Cámara editada', $equipo->fresh()->nombre);
        $this->assertSame('95.50', $equipo->fresh()->tarifa_diaria);
        $this->assertSame('240.00', Reserva::firstOrFail()->total_alquiler); // RN-12

        // No puede repetir el número de serie de otro equipo ni quedar sin nombre
        $this->put("/admin/equipos/{$equipo->id}", [...$datos, 'numero_serie' => $otro->numero_serie, 'nombre' => ''])
            ->assertSessionHasErrors(['numero_serie', 'nombre']);
    }

    public function test_el_formulario_de_reserva_incluye_los_datos_del_total_en_vivo(): void
    {
        Equipo::factory()->create(['tarifa_diaria' => 80, 'monto_deposito' => 500]);

        $this->actingAs(User::factory()->create())->get('/reservas/nueva')->assertOk()
            ->assertSee('data-tarifa="80.00" data-deposito="500.00"', false)
            ->assertSee('data-dias-descuento="7"', false)
            ->assertSee('data-porcentaje="15"', false)
            ->assertSee('Total a pagar');
    }

    public function test_la_pagina_de_inicio_es_publica_y_filtra_por_categoria(): void
    {
        $camara = Equipo::factory()->create(['nombre' => 'Cámara de prueba', 'tarifa_diaria' => 80, 'monto_deposito' => 500]);
        Equipo::factory()->create(['nombre' => 'Taladro de prueba']);
        Equipo::factory()->create(['nombre' => 'Equipo averiado', 'estado' => EstadoEquipo::EN_MANTENIMIENTO]);

        $this->get('/')->assertOk()
            ->assertSee('Cámara de prueba')->assertSee('Taladro de prueba')->assertDontSee('Equipo averiado')
            ->assertSee('$ 740.00') // ejemplo: 3 × 80 + 500
            ->assertSee('Iniciar sesión');
        $this->get("/?categoria={$camara->categoria_id}")->assertOk()->assertSee('Cámara de prueba')->assertDontSee('Taladro de prueba');
        $this->get('/?categoria=999999')->assertOk()->assertSee('Taladro de prueba');

        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('Ir a mi panel');
    }

    public function test_la_pagina_de_inicio_funciona_sin_equipos(): void
    {
        $this->get('/')->assertOk()->assertSee('Todavía no hay equipos disponibles.');
    }

    public function test_la_ficha_del_equipo_muestra_sus_dias_ocupados(): void
    {
        $equipo = Equipo::factory()->create();
        $this->actingAs(User::factory()->create())->post('/reservas', [
            'equipos' => [$equipo->id], 'fecha_inicio' => '2027-03-05', 'fecha_fin' => '2027-03-08',
        ]);
        $estado = fn (int $dia, array $mes) => collect($mes['semanas'])->flatten(1)->filter()->firstWhere('numero', $dia)['estado'];

        foreach ([true, false] as $conSesion) {
            $conSesion ?: $this->post('/logout');
            $marzo = $this->get("/equipos/{$equipo->id}")->assertOk()->assertSee('Marzo 2027')->assertSee('Abril 2027')->viewData('meses')[0];
            $this->assertSame('libre', $estado(4, $marzo));
            $this->assertSame('ocupado', $estado(5, $marzo));
            $this->assertSame('ocupado', $estado(7, $marzo));
            $this->assertSame('libre', $estado(8, $marzo)); // el día de devolución ya se puede recoger
        }

        // Hoy + 3 días chocaría con una reserva que empieza mañana: se propone el día en que se devuelve
        $this->travelTo(Carbon::parse('2027-03-04 10:00:00'));
        $this->assertSame('2027-03-08', $this->get("/equipos/{$equipo->id}")->viewData('sugerida')->toDateString());

        $this->get("/equipos/{$equipo->id}?mes=2020-01")->assertOk()->assertSee('Marzo 2027');
        $this->get("/equipos/{$equipo->id}?mes=abc")->assertOk()->assertSee('Marzo 2027');

        $equipo->update(['estado' => EstadoEquipo::EN_MANTENIMIENTO]);
        $this->get("/equipos/{$equipo->id}")->assertOk()->assertDontSee('Reservar este equipo');
        $equipo->update(['estado' => EstadoEquipo::DADO_DE_BAJA]);
        $this->get("/equipos/{$equipo->id}")->assertNotFound();
    }

    public function test_al_reservar_sin_sesion_el_cliente_vuelve_a_su_reserva_y_el_personal_a_su_panel(): void
    {
        $equipo = Equipo::factory()->create();
        User::factory()->create(['email' => 'cli@test.com']);
        User::factory()->admin()->create(['email' => 'adm@test.com']);
        $url = route('reservas.create', ['equipos' => [$equipo->id]]);

        $this->get($url)->assertRedirect('/e/renta-equipos/login');
        $this->post('/login', ['email' => 'cli@test.com', 'password' => 'password'])->assertRedirect($url);
        $this->post('/logout');

        $this->get($url)->assertRedirect('/e/renta-equipos/login');
        $this->post('/login', ['email' => 'adm@test.com', 'password' => 'password'])->assertRedirect('/e/renta-equipos/dashboard');
    }

    public function test_el_dashboard_del_admin_muestra_los_ingresos_por_mes(): void
    {
        $this->travelTo(Carbon::parse('2027-01-31 10:00:00'));
        $this->actingAs(User::factory()->create())->post('/reservas', [
            'equipos' => [Equipo::factory()->create(['tarifa_diaria' => 80])->id], 'fecha_inicio' => '2027-02-05', 'fecha_fin' => '2027-02-08',
        ]);
        $this->post('/reservas/'.Reserva::firstOrFail()->id.'/pagar', ['metodo' => 'DEUNA']);
        $this->travelTo(Carbon::parse('2027-03-31 10:00:00'));

        $meses = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->viewData('ingresosPorMes');

        $this->assertSame(['2026-10', '2026-11', '2026-12', '2027-01', '2027-02', '2027-03'], array_column($meses, 'mes'));
        $this->assertEquals([0, 0, 0, 240, 0, 0], array_column($meses, 'total'));
    }

    public function test_el_seeder_crea_reservas_de_demostracion_en_todos_los_estados(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        // Las 12 fotos de demostración quedan asignadas
        $this->assertSame(12, \App\Models\Equipo::whereNotNull('imagen')->count());

        $estados = Reserva::pluck('estado')->map->value->countBy();
        foreach (['CERRADA', 'RETRASADA', 'EN_CURSO', 'DEVUELTA', 'CONFIRMADA', 'CANCELADA'] as $estado) {
            $this->assertArrayHasKey($estado, $estados->all(), "Falta una reserva {$estado}");
        }

        // El "ejemplo de Juan": 2 días de atraso y daño leve → reembolso de $ 60
        $this->assertTrue(Reserva::where('multa_retraso', 240)->where('costo_danos', 200)->where('monto_reembolso', 60)->exists());

        // Volver a sembrar no duplica datos
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(7, Reserva::count());
    }

    public function test_el_comprobante_en_pdf_solo_existe_si_se_pago_y_solo_lo_ven_el_dueno_y_el_personal(): void
    {
        $cliente = User::factory()->create();
        $this->actingAs($cliente)->post('/reservas', [
            'equipos' => [Equipo::factory()->create()->id], 'fecha_inicio' => '2027-03-05', 'fecha_fin' => '2027-03-08',
        ]);
        $reserva = Reserva::firstOrFail();
        $url = "/reservas/{$reserva->id}/comprobante";

        $this->get($url)->assertRedirect("/e/renta-equipos/reservas/{$reserva->id}")->assertSessionHas('error');
        $this->get("/reservas/{$reserva->id}")->assertDontSee('Descargar resumen');

        $this->post("/reservas/{$reserva->id}/pagar", ['metodo' => 'DEUNA', 'referencia' => 'OP-123']);
        $this->get("/reservas/{$reserva->id}")->assertSee('Descargar resumen');
        $pdf = $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf')->assertDownload("comprobante-{$reserva->codigo}.pdf");
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->actingAs(User::factory()->empleado()->create())->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_el_comprobante_muestra_la_liquidacion_del_ejemplo_de_juan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $reserva = Reserva::where('multa_retraso', 240)->firstOrFail();

        $this->view('pdf.comprobante', ['reserva' => $reserva])
            ->assertSee($reserva->codigo)
            ->assertSee('Total pagado')->assertSee('$ 740.00')
            ->assertSee('Rayón superficial en el lente')
            ->assertSee('Reembolso al cliente')->assertSee('$ 60.00');
    }

    public function test_el_login_muestra_una_foto_por_categoria(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('id="vitrina"', false);

        $con = Equipo::factory()->create(['nombre' => 'Cámara con foto', 'imagen' => 'equipos/a.jpg']);
        Equipo::factory()->create(['nombre' => 'Otra de la misma categoría', 'imagen' => 'equipos/b.jpg', 'categoria_id' => $con->categoria_id]);
        Equipo::factory()->create(['nombre' => 'Taladro sin foto']);

        foreach (['/login', '/registro'] as $url) {
            $this->get($url)->assertOk()->assertSee('Cámara con foto')->assertSee('equipos/a.jpg')
                ->assertDontSee('Otra de la misma categoría')->assertDontSee('Taladro sin foto');
        }
    }

    public function test_el_comprobante_incluye_la_foto_solo_si_es_jpg(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('equipos/a.jpg', file_get_contents(database_path('seeders/imagenes/RE-1001.jpg')));
        Storage::disk('public')->put('equipos/b.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) Equipo::factory()->make(['imagen' => 'equipos/a.jpg'])->imagenParaPdf());
        foreach (['equipos/b.png', 'equipos/no-existe.jpg', null] as $imagen) {
            $this->assertNull(Equipo::factory()->make(['imagen' => $imagen])->imagenParaPdf());
        }
    }

    public function test_el_dashboard_del_cliente_muestra_primero_lo_mas_urgente(): void
    {
        $cliente = User::factory()->create();
        $this->actingAs($cliente)->get('/dashboard')->assertOk()->assertSee('¿Qué vas a alquilar?');

        $crear = function (string $inicio, string $fin): Reserva {
            $this->post('/reservas', ['equipos' => [Equipo::factory()->create()->id], 'fecha_inicio' => $inicio, 'fecha_fin' => $fin]);

            return Reserva::latest('id')->firstOrFail();
        };
        $pagada = $crear('2027-03-02', '2027-03-05');
        $this->post("/reservas/{$pagada->id}/pagar", ['metodo' => 'DEUNA']);
        $this->get('/dashboard')->assertOk()->assertSee('Recoge mañana')->assertSee('$ 500.00'); // depósito en garantía

        $sinPagar = $crear('2027-03-10', '2027-03-12');
        $respuesta = $this->get('/dashboard')->assertOk()->assertSee('Paga antes de las 10:30')->assertSee('Recoge mañana');
        $this->assertTrue($respuesta->viewData('principal')['reserva']->is($sinPagar));

        $this->travelTo(Carbon::parse('2027-03-02 09:00:00'));
        $this->actingAs(User::factory()->empleado()->create())->post("/reservas/{$pagada->id}/entregar");
        $this->travelTo(Carbon::parse('2027-03-07 09:00:00'));
        $this->actingAs($cliente)->get('/dashboard')->assertOk()->assertSee('Debías devolver hace 2 días')->assertDontSee('Paga antes');

        $cliente->update(['deuda' => 50]);
        $this->actingAs($cliente->fresh())->get('/dashboard')->assertOk()->assertSee('Pagar mi deuda')->assertDontSee('Libres hoy');
    }

    public function test_el_empleado_resuelve_sus_tareas_desde_el_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $empleado = User::where('email', 'empleado@renta.test')->firstOrFail();
        $totales = fn () => array_map(fn ($c) => $c['reservas']->count(), $this->get('/dashboard')->assertOk()->viewData('columnas'));

        $this->actingAs($empleado);
        $this->assertSame([1, 1, 1], $totales()); // la cámara de María, el drone atrasado y el parlante devuelto
        $this->get('/dashboard')->assertSee('Tienes 3 tareas pendientes')->assertSee('2 días de atraso');

        $entrega = Reserva::where('estado', EstadoReserva::CONFIRMADA)->firstOrFail();
        $this->from('/e/renta-equipos/dashboard')->post("/reservas/{$entrega->id}/entregar")->assertRedirect('/e/renta-equipos/dashboard')->assertSessionHas('ok');
        $this->assertSame([0, 1, 1], $totales());

        // Las dos reservas en curso aparecen en la agenda el día que vencen
        $agenda = $this->get('/dashboard')->viewData('agenda');
        $this->assertSame([0, 1, 1, 0, 0, 0, 0], $agenda->map(fn ($a) => $a['devoluciones']->count())->all());
    }

    private function reservaDevuelta(): Reserva
    {
        $cliente = User::factory()->create();
        $this->actingAs($cliente)->post('/reservas', [
            'equipos' => [Equipo::factory()->create()->id], 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-03',
        ]);
        $reserva = Reserva::firstOrFail();
        $this->post("/reservas/{$reserva->id}/pagar", ['metodo' => 'EFECTIVO']);

        $this->actingAs(User::factory()->empleado()->create());
        $this->post("/reservas/{$reserva->id}/entregar");
        $this->post("/reservas/{$reserva->id}/devolver");

        return $reserva;
    }
}
