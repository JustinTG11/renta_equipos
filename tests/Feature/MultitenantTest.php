<?php

namespace Tests\Feature;

use App\Enums\EstadoReserva;
use App\Enums\MetodoPago;
use App\Enums\RolUsuario;
use App\Enums\TipoComprobante;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ReservaService;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * RF-47 a RF-50 y RN-15: varias empresas en la misma aplicación sin que sus datos se mezclen.
 * Aquí se usan direcciones completas (/e/{empresa}/...) para que se vea qué empresa se llama.
 */
class MultitenantTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $principal;

    private Empresa $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-01 10:00:00'));

        $this->principal = $this->empresaPrincipal();
        $this->otra = Empresa::factory()->create(['nombre' => 'Sonido Andino', 'slug' => 'sonido-andino', 'ruc' => '9900000002001']);
    }

    /** Crea datos "dentro" de una empresa, como lo hace la aplicación. */
    private function en(Empresa $empresa, callable $accion): mixed
    {
        return app(EmpresaActual::class)->durante($empresa, $accion);
    }

    /** Las pruebas reutilizan la aplicación: se olvida al usuario como si fuera otra petición del navegador. */
    private function nuevaPeticion(): void
    {
        $this->app['auth']->forgetGuards();
    }

    public function test_cada_empresa_ve_solo_su_catalogo(): void
    {
        $camara = $this->en($this->principal, fn () => Equipo::factory()->create(['nombre' => 'Cámara de la principal']));
        $parlante = $this->en($this->otra, fn () => Equipo::factory()->create(['nombre' => 'Parlante de Sonido Andino']));

        $this->getJson('/api/e/renta-equipos/equipos')->assertOk()
            ->assertJsonFragment(['nombre' => 'Cámara de la principal'])
            ->assertJsonMissing(['nombre' => 'Parlante de Sonido Andino']);

        $this->getJson('/api/e/sonido-andino/equipos')->assertOk()
            ->assertJsonFragment(['nombre' => 'Parlante de Sonido Andino'])
            ->assertJsonMissing(['nombre' => 'Cámara de la principal']);

        // El equipo de otra empresa "no existe" aunque se adivine su número
        $this->getJson("/api/e/sonido-andino/equipos/{$camara->id}")->assertNotFound();
        $this->get("/e/renta-equipos/equipos/{$parlante->id}")->assertNotFound();
    }

    public function test_el_token_de_una_empresa_no_sirve_en_otra(): void
    {
        $this->en($this->principal, fn () => User::factory()->create(['email' => 'juan@test.com']));

        $token = $this->postJson('/api/e/renta-equipos/auth/login', ['email' => 'juan@test.com', 'password' => 'password'])
            ->assertOk()->json('token');

        $this->nuevaPeticion();
        $this->withToken($token)->getJson('/api/e/sonido-andino/perfil')->assertUnauthorized();
        $this->nuevaPeticion();
        $this->withToken($token)->getJson('/api/e/renta-equipos/perfil')->assertOk()->assertJsonPath('data.email', 'juan@test.com');

        // Y en la otra empresa ese correo no existe
        $this->postJson('/api/e/sonido-andino/auth/login', ['email' => 'juan@test.com', 'password' => 'password'])->assertUnauthorized();
    }

    public function test_la_sesion_de_una_empresa_no_sirve_en_otra(): void
    {
        $this->en($this->principal, fn () => User::factory()->admin()->create(['email' => 'ana@test.com']));

        $this->post('/e/renta-equipos/login', ['email' => 'ana@test.com', 'password' => 'password'])->assertRedirect('/e/renta-equipos/dashboard');
        $this->nuevaPeticion();
        $this->get('/e/renta-equipos/admin/usuarios')->assertOk();

        $this->nuevaPeticion();
        $this->get('/e/sonido-andino/dashboard')->assertRedirect('/e/sonido-andino/login');
        $this->nuevaPeticion();
        $this->get('/e/sonido-andino/admin/usuarios')->assertRedirect('/e/sonido-andino/login');
    }

    public function test_el_personal_no_puede_abrir_reservas_de_otra_empresa(): void
    {
        $reserva = $this->en($this->principal, function () {
            $cliente = User::factory()->create();
            $equipo = Equipo::factory()->create();

            return app(ReservaService::class)->crear($cliente, [$equipo->id], '2027-03-05', '2027-03-07');
        });
        $this->en($this->otra, fn () => User::factory()->admin()->create(['email' => 'rosa@test.com']));

        $this->post('/e/sonido-andino/login', ['email' => 'rosa@test.com', 'password' => 'password'])->assertRedirect('/e/sonido-andino/dashboard');
        $this->nuevaPeticion();
        $this->get("/e/sonido-andino/reservas/{$reserva->id}")->assertNotFound();
        $this->nuevaPeticion();
        $this->post("/e/sonido-andino/reservas/{$reserva->id}/entregar")->assertNotFound();
        $this->nuevaPeticion();
        $this->get('/e/sonido-andino/operaciones')->assertOk()->assertDontSee($reserva->codigo);

        $this->assertSame(EstadoReserva::PENDIENTE_PAGO, $reserva->fresh()->estado);
    }

    public function test_el_mismo_correo_y_cedula_pueden_registrarse_en_dos_empresas(): void
    {
        $datos = ['name' => 'Juan Pérez', 'cedula' => '9900000003', 'email' => 'juan@test.com', 'password' => 'secreto123', 'password_confirmation' => 'secreto123'];

        $this->post('/e/renta-equipos/registro', $datos)->assertRedirect('/e/renta-equipos/dashboard');
        $this->post('/e/renta-equipos/logout');
        $this->nuevaPeticion();
        $this->post('/e/sonido-andino/registro', $datos)->assertRedirect('/e/sonido-andino/dashboard');
        $this->post('/e/sonido-andino/logout');
        $this->nuevaPeticion();

        // En la misma empresa sí se repite
        $this->post('/e/sonido-andino/registro', $datos)->assertSessionHasErrors(['email', 'cedula']);

        $this->assertSame(2, User::withoutGlobalScope('empresa')->where('email', 'juan@test.com')->count());
        $this->assertEqualsCanonicalizing(
            [$this->principal->id, $this->otra->id],
            User::withoutGlobalScope('empresa')->where('email', 'juan@test.com')->pluck('empresa_id')->all(),
        );
    }

    public function test_no_se_puede_usar_una_categoria_ni_un_equipo_de_otra_empresa(): void
    {
        $categoriaAjena = $this->en($this->otra, fn () => Equipo::factory()->create()->categoria);
        $equipoAjeno = $this->en($this->otra, fn () => Equipo::factory()->create());

        $admin = $this->en($this->principal, fn () => User::factory()->admin()->create());
        $this->actingAs($admin, 'sanctum')->postJson('/api/e/renta-equipos/equipos', [
            'categoria_id' => $categoriaAjena->id, 'nombre' => 'X', 'marca' => 'Y', 'numero_serie' => 'Z-1',
            'tarifa_diaria' => 10, 'monto_deposito' => 10, 'valor_reposicion' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('categoria_id');

        $cliente = $this->en($this->principal, fn () => User::factory()->create());
        $this->actingAs($cliente, 'sanctum')->postJson('/api/e/renta-equipos/reservas', [
            'equipos' => [$equipoAjeno->id], 'fecha_inicio' => '2027-03-05', 'fecha_fin' => '2027-03-07',
        ])->assertUnprocessable();

        $this->assertSame(0, Reserva::withoutGlobalScope('empresa')->count());
    }

    public function test_cada_empresa_numera_sus_facturas_y_usa_su_propio_ruc(): void
    {
        $servicio = app(ReservaService::class);
        $pagar = fn (Empresa $empresa) => $this->en($empresa, function () use ($servicio) {
            $cliente = User::factory()->create();
            $reserva = $servicio->crear($cliente, [Equipo::factory()->create()->id], '2027-03-05', '2027-03-07');

            return $servicio->pagar($reserva, $cliente, MetodoPago::TARJETA)->comprobantes()->first();
        });

        $primera = $pagar($this->principal);
        $segunda = $pagar($this->principal);
        $deLaOtra = $pagar($this->otra);

        $this->assertSame([1, 2], [$primera->numero, $segunda->numero]);
        $this->assertSame(1, $deLaOtra->numero, 'Sonido Andino empieza su numeración en 1');
        $this->assertSame($this->otra->id, $deLaOtra->empresa_id);
        $this->assertSame('9900000000001', substr($primera->clave_acceso, 10, 13));
        $this->assertSame('9900000002001', substr($deLaOtra->clave_acceso, 10, 13));

        // La factura en PDF y la página de verificación muestran a la empresa que emitió
        $this->get("/verificar/{$deLaOtra->token}")->assertOk()->assertSee('Sonido Andino')->assertSee('9900000002001');
        $this->assertSame(TipoComprobante::FACTURA, Comprobante::withoutGlobalScope('empresa')->find($deLaOtra->id)->tipo);
    }

    public function test_el_superadministrador_crea_empresas_y_nadie_mas_puede(): void
    {
        $this->en($this->principal, fn () => User::factory()->admin()->create(['email' => 'ana@test.com']));
        User::forceCreate(['empresa_id' => null, 'name' => 'Sara', 'cedula' => '9900000099', 'email' => 'sara@test.com', 'password' => 'password', 'rol' => RolUsuario::SUPERADMIN]);

        // El administrador de una empresa no entra al panel de la plataforma
        $this->post('/plataforma/login', ['email' => 'ana@test.com', 'password' => 'password'])->assertSessionHas('error');
        $this->post('/e/renta-equipos/login', ['email' => 'ana@test.com', 'password' => 'password']);
        $this->nuevaPeticion();
        $this->get('/plataforma')->assertForbidden();
        $this->post('/e/renta-equipos/logout');
        $this->nuevaPeticion();

        // El superadministrador tampoco es usuario de ninguna empresa
        $this->post('/e/renta-equipos/login', ['email' => 'sara@test.com', 'password' => 'password'])->assertSessionHas('error');
        $this->nuevaPeticion();

        $this->post('/plataforma/login', ['email' => 'sara@test.com', 'password' => 'password'])->assertRedirect('/plataforma');
        $this->nuevaPeticion();
        $this->get('/plataforma')->assertOk()->assertSee('Sonido Andino')->assertSee('/e/renta-equipos');
        $this->nuevaPeticion();

        $this->post('/plataforma/empresas', [
            'nombre' => 'Luz y Video', 'slug' => 'luz-y-video', 'ruc' => '9900000003001', 'direccion' => 'Quito',
            'admin_nombre' => 'Pablo', 'admin_cedula' => '9900000031', 'admin_email' => 'pablo@test.com', 'admin_password' => 'secreto123',
        ])->assertRedirect('/plataforma')->assertSessionHas('ok');

        $nueva = Empresa::where('slug', 'luz-y-video')->firstOrFail();
        $pablo = User::withoutGlobalScope('empresa')->where('email', 'pablo@test.com')->firstOrFail();
        $this->assertSame($nueva->id, $pablo->empresa_id);
        $this->assertSame(RolUsuario::ADMIN, $pablo->rol);

        // Direcciones repetidas o reservadas no se aceptan
        $this->nuevaPeticion();
        $this->post('/plataforma/empresas', ['slug' => 'plataforma'])->assertSessionHasErrors('slug');
        $this->post('/plataforma/empresas', ['slug' => 'luz-y-video'])->assertSessionHasErrors('slug');

        // Suspender y volver a activar
        $this->nuevaPeticion();
        $this->patch('/plataforma/empresas/luz-y-video/estado')->assertRedirect()->assertSessionHas('ok');
        $this->assertFalse($nueva->fresh()->activa);
        $this->nuevaPeticion();
        $this->patch('/plataforma/empresas/luz-y-video/estado')->assertRedirect();
        $this->assertTrue($nueva->fresh()->activa);

        // Y su administrador ya puede entrar a su empresa
        $this->nuevaPeticion();
        $this->post('/plataforma/logout');
        $this->nuevaPeticion();
        $this->post('/e/luz-y-video/login', ['email' => 'pablo@test.com', 'password' => 'secreto123'])->assertRedirect('/e/luz-y-video/dashboard');
    }

    public function test_una_empresa_suspendida_no_se_puede_usar(): void
    {
        $this->otra->update(['activa' => false]);

        $this->get('/e/sonido-andino')->assertForbidden()->assertSee('no está disponible');
        $this->get('/e/sonido-andino/login')->assertForbidden();
        $this->getJson('/api/e/sonido-andino/equipos')->assertForbidden()->assertJsonPath('message', 'Esta empresa está suspendida.');
        $this->get('http://localhost/')->assertOk()->assertDontSee('Sonido Andino');

        $this->get('/e/no-existe')->assertNotFound();
    }

    public function test_las_direcciones_de_antes_llevan_a_la_empresa_principal(): void
    {
        // Dirección completa para que la prueba no le agregue la empresa
        $this->get('http://localhost/login')->assertRedirect('/e/renta-equipos/login');
        $this->get('http://localhost/reservas/15?x=1')->assertRedirect('/e/renta-equipos/reservas/15?x=1');
        $this->get('http://localhost/')->assertOk()->assertSee('Elige la empresa');
    }

    public function test_las_tareas_automaticas_atienden_a_todas_las_empresas(): void
    {
        $servicio = app(ReservaService::class);
        $crear = fn (Empresa $empresa) => $this->en($empresa, fn () => $servicio->crear(User::factory()->create(), [Equipo::factory()->create()->id], '2027-03-05', '2027-03-07'));
        $a = $crear($this->principal);
        $b = $crear($this->otra);

        // Las tareas programadas no pasan por una dirección: no tienen empresa
        app(EmpresaActual::class)->activar(null);
        $this->travel(31)->minutes();
        $this->artisan('reservas:expirar')->assertSuccessful();

        $this->assertSame(EstadoReserva::EXPIRADA, Reserva::withoutGlobalScope('empresa')->find($a->id)->estado);
        $this->assertSame(EstadoReserva::EXPIRADA, Reserva::withoutGlobalScope('empresa')->find($b->id)->estado);
    }
}
