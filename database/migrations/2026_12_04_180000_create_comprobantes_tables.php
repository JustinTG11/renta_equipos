<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** RF-45 y RF-46: facturación electrónica simulada y su envío por correo. */
return new class extends Migration
{
    public function up(): void
    {
        // Último secuencial usado por cada tipo de comprobante. Se bloquea la fila para no repetir números.
        Schema::create('secuenciales_comprobante', function (Blueprint $table) {
            $table->string('tipo', 20)->primary();
            $table->unsignedInteger('ultimo')->default(0);
        });
        DB::table('secuenciales_comprobante')->insert([['tipo' => 'FACTURA', 'ultimo' => 0], ['tipo' => 'NOTA_CREDITO', 'ultimo' => 0]]);

        Schema::create('comprobantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas');
            $table->foreignId('referencia_id')->nullable()->constrained('comprobantes'); // nota de crédito → factura que modifica
            $table->string('tipo', 20);   // FACTURA | NOTA_CREDITO
            $table->string('serie', 7);   // establecimiento-punto de emisión: 001-001
            $table->unsignedInteger('numero');
            $table->char('clave_acceso', 49)->unique();

            // Copia de los datos del receptor: no cambian aunque el cliente edite su perfil
            $table->string('receptor_documento', 20); // cédula o RUC
            $table->string('receptor_nombre', 150);

            $table->decimal('subtotal', 10, 2);
            $table->decimal('iva', 10, 2);
            $table->decimal('total', 10, 2);
            $table->string('hash', 64);
            $table->uuid('token')->unique(); // enlace público del código QR
            $table->timestamp('emitido_en');

            $table->string('correo_estado', 20)->default('NO_ENVIADO'); // NO_ENVIADO | ENVIADO | SIMULADO | FALLIDO
            $table->timestamp('correo_en')->nullable();
            $table->timestamps();

            $table->unique(['tipo', 'serie', 'numero']);
            $table->index('reserva_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes');
        Schema::dropIfExists('secuenciales_comprobante');
    }
};
