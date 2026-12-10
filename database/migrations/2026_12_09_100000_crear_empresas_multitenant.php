<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RF-47 a RF-50: la aplicación pasa a ser multiempresa (SaaS multitenant).
 *
 * Todas las empresas comparten la misma base de datos, pero cada fila sabe a qué
 * empresa pertenece (columna empresa_id). Los datos que ya existían quedan en la
 * empresa 1, "RentaEquipos", así que no se pierde nada.
 */
return new class extends Migration
{
    /** Tablas que guardan el empresa_id. Las demás (ítems, inspecciones, daños, historial) cuelgan de una reserva. */
    private const TABLAS = ['users', 'categorias', 'equipos', 'reservas', 'pagos', 'comprobantes'];

    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('slug', 40)->unique(); // dirección: /e/{slug}
            $table->char('ruc', 13)->unique();
            $table->string('direccion', 150);
            $table->string('lema', 80)->nullable();
            $table->string('color', 7)->default('#5b35e0');
            $table->string('logo', 60)->nullable(); // carpeta de public/ con el logo; sin logo se usan las iniciales
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        $principal = DB::table('empresas')->insertGetId([
            'nombre' => 'RentaEquipos',
            'slug' => 'renta-equipos',
            'ruc' => '9900000000001', // ficticio: no existe la provincia 99
            'direccion' => 'Av. Principal s/n, Ecuador',
            'lema' => 'Alquiler de equipos por días',
            'color' => '#5b35e0',
            'logo' => 'img/marca',
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Columna nueva y datos existentes a la empresa principal
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas'));
            DB::table($tabla)->update(['empresa_id' => $principal]);
        }

        // 2. Obligatoria en todas, menos en users: el superadministrador de la plataforma no es de ninguna empresa
        foreach (array_diff(self::TABLAS, ['users']) as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->unsignedBigInteger('empresa_id')->nullable(false)->change());
        }

        // 3. Lo que antes era único en todo el sistema ahora es único dentro de cada empresa
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique('users_email_unique');
            $t->dropUnique('users_cedula_unique');
            $t->unique(['empresa_id', 'email']);
            $t->unique(['empresa_id', 'cedula']);
        });
        Schema::table('categorias', function (Blueprint $t) {
            $t->dropUnique('categorias_nombre_unique');
            $t->unique(['empresa_id', 'nombre']);
        });
        Schema::table('equipos', function (Blueprint $t) {
            $t->dropUnique('equipos_numero_serie_unique');
            $t->unique(['empresa_id', 'numero_serie']);
        });
        Schema::table('comprobantes', function (Blueprint $t) {
            $t->dropUnique('comprobantes_tipo_serie_numero_unique');
            $t->unique(['empresa_id', 'tipo', 'serie', 'numero']);
        });

        // 4. Cada empresa numera sus facturas desde 1
        $secuenciales = DB::table('secuenciales_comprobante')->get();
        Schema::drop('secuenciales_comprobante');
        Schema::create('secuenciales_comprobante', function (Blueprint $table) {
            $table->foreignId('empresa_id')->constrained('empresas');
            $table->string('tipo', 20);
            $table->unsignedInteger('ultimo')->default(0);
            $table->primary(['empresa_id', 'tipo']);
        });
        foreach ($secuenciales as $fila) {
            DB::table('secuenciales_comprobante')->insert(['empresa_id' => $principal, 'tipo' => $fila->tipo, 'ultimo' => $fila->ultimo]);
        }
    }

    /** Solo funciona si queda una sola empresa: con varias, los datos chocarían. */
    public function down(): void
    {
        $secuenciales = DB::table('secuenciales_comprobante')->where('empresa_id', 1)->get();
        Schema::drop('secuenciales_comprobante');
        Schema::create('secuenciales_comprobante', function (Blueprint $table) {
            $table->string('tipo', 20)->primary();
            $table->unsignedInteger('ultimo')->default(0);
        });
        foreach ($secuenciales as $fila) {
            DB::table('secuenciales_comprobante')->insert(['tipo' => $fila->tipo, 'ultimo' => $fila->ultimo]);
        }

        Schema::table('comprobantes', function (Blueprint $t) {
            $t->dropUnique(['empresa_id', 'tipo', 'serie', 'numero']);
            $t->unique(['tipo', 'serie', 'numero']);
        });
        Schema::table('equipos', function (Blueprint $t) {
            $t->dropUnique(['empresa_id', 'numero_serie']);
            $t->unique('numero_serie');
        });
        Schema::table('categorias', function (Blueprint $t) {
            $t->dropUnique(['empresa_id', 'nombre']);
            $t->unique('nombre');
        });

        DB::table('users')->whereNull('empresa_id')->delete(); // superadministradores
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['empresa_id', 'email']);
            $t->dropUnique(['empresa_id', 'cedula']);
            $t->unique('email');
            $t->unique('cedula');
        });

        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $t) {
                $t->dropConstrainedForeignId('empresa_id');
            });
        }

        Schema::drop('empresas');
    }
};
