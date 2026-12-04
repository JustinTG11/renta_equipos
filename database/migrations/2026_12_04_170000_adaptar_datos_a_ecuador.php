<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** El sistema pasa al formato de Ecuador: cédula, dólares y formas de pago locales. No borra datos. */
return new class extends Migration
{
    /** Usuarios de demostración: correo => [documento anterior, cédula ficticia, teléfono anterior, teléfono nuevo] */
    private const DEMO = [
        'admin@renta.test' => ['10000001', '9900000001', null, null],
        'empleado@renta.test' => ['10000002', '9900000002', null, null],
        'juan@renta.test' => ['70000001', '9900000003', '987654321', '0987654321'],
        'maria@renta.test' => ['70000002', '9900000004', '912345678', '0912345678'],
    ];

    private const METODOS = ['YAPE' => 'DEUNA', 'PLIN' => 'PAYPHONE'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('dni', 'cedula');
            $table->renameIndex('users_dni_unique', 'users_cedula_unique');
        });
        Schema::table('users', fn (Blueprint $table) => $table->string('cedula', 10)->change());

        foreach (self::DEMO as $correo => [$documento, $cedula, $telefono, $nuevo]) {
            DB::table('users')->where('email', $correo)->where('cedula', $documento)->update(['cedula' => $cedula]);
            if ($telefono) {
                DB::table('users')->where('email', $correo)->where('telefono', $telefono)->update(['telefono' => $nuevo]);
            }
        }

        foreach (self::METODOS as $antes => $despues) {
            DB::table('pagos')->where('metodo', $antes)->update(['metodo' => $despues]);
            DB::table('historial_estados')->where('motivo', "Pago con {$antes}")->update(['motivo' => "Pago con {$despues}"]);
        }
        DB::table('historial_estados')->where('motivo', 'like', 'Liquidada con %')->update(['motivo' => DB::raw("replace(motivo, 'S/ ', '$ ')")]);
    }

    public function down(): void
    {
        DB::table('historial_estados')->where('motivo', 'like', 'Liquidada con %')->update(['motivo' => DB::raw("replace(motivo, '$ ', 'S/ ')")]);
        foreach (self::METODOS as $antes => $despues) {
            DB::table('pagos')->where('metodo', $despues)->update(['metodo' => $antes]);
            DB::table('historial_estados')->where('motivo', "Pago con {$despues}")->update(['motivo' => "Pago con {$antes}"]);
        }
        foreach (self::DEMO as $correo => [$documento, $cedula, $telefono, $nuevo]) {
            DB::table('users')->where('email', $correo)->where('cedula', $cedula)->update(['cedula' => $documento]);
            if ($telefono) {
                DB::table('users')->where('email', $correo)->where('telefono', $nuevo)->update(['telefono' => $telefono]);
            }
        }

        // La columna conserva 10 caracteres: acortarla podría fallar con las cédulas registradas después.
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('cedula', 'dni');
            $table->renameIndex('users_cedula_unique', 'users_dni_unique');
        });
    }
};
