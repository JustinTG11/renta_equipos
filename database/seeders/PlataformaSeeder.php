<?php

namespace Database\Seeders;

use App\Enums\MetodoPago;
use App\Enums\RolUsuario;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\User;
use App\Services\ReservaService;
use App\Support\EmpresaActual;
use Illuminate\Database\Seeder;

/**
 * Multitenant (RF-47 a RF-50): el superadministrador de la plataforma y una segunda
 * empresa de ejemplo, para mostrar que los datos de cada empresa no se mezclan.
 * Se puede ejecutar muchas veces: solo crea lo que falta. Contraseña de todos: password
 */
class PlataformaSeeder extends Seeder
{
    public const SEGUNDA = 'sonido-andino';

    public function run(EmpresaActual $actual, ReservaService $servicio): void
    {
        // empresa_id null: no pertenece a ninguna empresa
        if (! User::withoutGlobalScope('empresa')->whereNull('empresa_id')->where('email', 'plataforma@renta.test')->exists()) {
            User::forceCreate(['empresa_id' => null, 'name' => 'Sara Plataforma', 'cedula' => '9900000099', 'email' => 'plataforma@renta.test', 'password' => 'password', 'rol' => RolUsuario::SUPERADMIN]);
        }

        if (Empresa::where('slug', self::SEGUNDA)->exists()) {
            return;
        }

        $empresa = Empresa::create([
            'nombre' => 'Sonido Andino',
            'slug' => self::SEGUNDA,
            'ruc' => '9900000002001', // ficticio, como el de la empresa principal
            'direccion' => 'Calle Larga 4-20, Cuenca',
            'lema' => 'Sonido e iluminación para eventos',
            'color' => '#0f766e',
        ]);

        // Todo lo de aquí adentro se guarda con el empresa_id de Sonido Andino
        $actual->durante($empresa, function () use ($servicio) {
            User::create(['name' => 'Rosa Andrade', 'cedula' => '9900000011', 'email' => 'admin@sonidoandino.test', 'password' => 'password', 'rol' => RolUsuario::ADMIN]);
            User::create(['name' => 'Luis Quispe', 'cedula' => '9900000012', 'email' => 'empleado@sonidoandino.test', 'password' => 'password', 'rol' => RolUsuario::EMPLEADO]);
            $carla = User::create(['name' => 'Carla Mendoza', 'cedula' => '9900000013', 'telefono' => '0991234567', 'email' => 'carla@sonidoandino.test', 'password' => 'password', 'rol' => RolUsuario::CLIENTE]);

            $catalogo = [
                'Sonido' => [
                    ['Consola Yamaha MG10XU', 'Yamaha', 'MG10XU', 30, 200, 450],
                    ['Par de parlantes activos QSC K12.2', 'QSC', 'K12.2', 60, 400, 1800],
                    ['Micrófono inalámbrico Shure SLX-D', 'Shure', 'SLXD24/SM58', 25, 150, 700],
                ],
                'Iluminación' => [
                    ['Cabeza móvil Chauvet Intimidator', 'Chauvet', 'Spot 260', 35, 250, 900],
                    ['Máquina de humo Antari', 'Antari', 'Z-1000', 15, 80, 250],
                ],
                'DJ' => [
                    ['Controlador Pioneer DDJ-FLX6', 'Pioneer', 'DDJ-FLX6', 40, 300, 800],
                ],
            ];

            $serie = 2000;
            foreach ($catalogo as $nombreCategoria => $equipos) {
                $categoria = Categoria::create(['nombre' => $nombreCategoria]);
                foreach ($equipos as [$nombre, $marca, $modelo, $tarifa, $deposito, $valor]) {
                    Equipo::create([
                        'categoria_id' => $categoria->id,
                        'nombre' => $nombre,
                        'marca' => $marca,
                        'modelo' => $modelo,
                        'numero_serie' => 'SA-'.(++$serie),
                        'tarifa_diaria' => $tarifa,
                        'monto_deposito' => $deposito,
                        'valor_reposicion' => $valor,
                    ]);
                }
            }

            // Una reserva pagada: su factura es la 001-001-000000001 de Sonido Andino, con su propio RUC
            $parlantes = Equipo::where('numero_serie', 'SA-2002')->value('id');
            $reserva = $servicio->crear($carla, [$parlantes], today()->addDays(3)->toDateString(), today()->addDays(5)->toDateString());
            $servicio->pagar($reserva, $carla, MetodoPago::TRANSFERENCIA, 'TRF-'.random_int(100000, 999999));
        });

        $this->command?->info('Empresa de ejemplo Sonido Andino creada en /e/'.self::SEGUNDA);
    }
}
