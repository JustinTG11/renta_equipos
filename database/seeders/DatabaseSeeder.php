<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\User;
use App\Support\EmpresaActual;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración. Todas las contraseñas son: password
 */
class DatabaseSeeder extends Seeder
{
    public function run(EmpresaActual $actual): void
    {
        // La empresa principal la crea la migración de empresas
        $principal = Empresa::where('slug', Empresa::PRINCIPAL)->firstOrFail();

        // Si ya hay datos (por ejemplo, al reiniciar el contenedor), no se vuelve a sembrar.
        if ($principal->usuarios()->exists()) {
            $this->command?->info('La empresa principal ya tiene datos; se omite su seeder.');
        } else {
            $actual->durante($principal, fn () => $this->sembrarPrincipal());
        }

        // Superadministrador y segunda empresa de ejemplo (solo crea lo que falta)
        $this->call(PlataformaSeeder::class);
    }

    private function sembrarPrincipal(): void
    {

        // Cédulas ficticias: en Ecuador no existe la provincia 99
        User::create(['name' => 'Ana Administradora', 'cedula' => '9900000001', 'email' => 'admin@renta.test', 'password' => 'password', 'rol' => RolUsuario::ADMIN]);
        User::create(['name' => 'Pedro Almacén', 'cedula' => '9900000002', 'email' => 'empleado@renta.test', 'password' => 'password', 'rol' => RolUsuario::EMPLEADO]);
        User::create(['name' => 'Juan Pérez', 'cedula' => '9900000003', 'telefono' => '0987654321', 'email' => 'juan@renta.test', 'password' => 'password', 'rol' => RolUsuario::CLIENTE]);
        User::create(['name' => 'María López', 'cedula' => '9900000004', 'telefono' => '0912345678', 'email' => 'maria@renta.test', 'password' => 'password', 'rol' => RolUsuario::CLIENTE]);

        $catalogo = [
            'Cámaras' => [
                ['Cámara Sony Alpha a7 III', 'Sony', 'ILCE-7M3', 80, 500, 2000],
                ['Cámara Canon EOS R6', 'Canon', 'EOS R6', 90, 600, 2500],
                ['Lente Sigma 24-70mm f/2.8', 'Sigma', 'DG DN Art', 40, 300, 1200],
                ['Drone DJI Mini 3 Pro', 'DJI', 'Mini 3 Pro', 70, 500, 1800],
            ],
            'Herramientas' => [
                ['Taladro percutor Bosch', 'Bosch', 'GSB 18V-55', 25, 150, 450],
                ['Amoladora DeWalt 4½"', 'DeWalt', 'DWE4120', 20, 100, 350],
                ['Andamio modular 2 m', 'Ulma', 'AM-200', 35, 250, 900],
            ],
            'Instrumentos' => [
                ['Guitarra eléctrica Fender Stratocaster', 'Fender', 'Player Strat', 45, 400, 1500],
                ['Teclado Yamaha PSR-E473', 'Yamaha', 'PSR-E473', 30, 250, 900],
                ['Amplificador Marshall 50W', 'Marshall', 'DSL40CR', 35, 300, 1100],
            ],
            'Sonido e iluminación' => [
                ['Parlante JBL PartyBox 310', 'JBL', 'PartyBox 310', 50, 350, 1300],
                ['Kit de luces LED Godox', 'Godox', 'SL60W x2', 40, 250, 800],
            ],
        ];

        $serie = 1000;
        foreach ($catalogo as $nombreCategoria => $equipos) {
            $categoria = Categoria::create(['nombre' => $nombreCategoria]);

            foreach ($equipos as [$nombre, $marca, $modelo, $tarifa, $deposito, $valor]) {
                Equipo::create([
                    'categoria_id' => $categoria->id,
                    'nombre' => $nombre,
                    'marca' => $marca,
                    'modelo' => $modelo,
                    'numero_serie' => 'RE-'.(++$serie),
                    'tarifa_diaria' => $tarifa,
                    'monto_deposito' => $deposito,
                    'valor_reposicion' => $valor,
                ]);
            }
        }

        // Fotos opcionales: database/seeders/imagenes/RE-1001.jpg, RE-1002.png, ...
        app(\App\Services\ImagenEquipoService::class)->cargarDesdeCarpeta(database_path('seeders/imagenes'));

        $this->call(ReservasDemoSeeder::class);
    }
}
