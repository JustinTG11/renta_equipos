<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del dominio de alquiler de equipos.
 * Los montos se guardan como DECIMAL(10,2) (RNF-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->string('descripcion')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->string('nombre', 120);
            $table->string('marca', 60);
            $table->string('modelo', 60)->nullable();
            $table->string('numero_serie', 60)->unique();
            $table->text('descripcion')->nullable();
            $table->decimal('tarifa_diaria', 10, 2);
            $table->decimal('monto_deposito', 10, 2);
            $table->decimal('valor_reposicion', 10, 2);
            $table->string('estado', 20)->default('DISPONIBLE'); // DISPONIBLE | EN_MANTENIMIENTO | DADO_DE_BAJA
            $table->timestamps();

            $table->index(['categoria_id', 'estado']);
        });

        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('cliente_id')->constrained('users');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->unsignedSmallInteger('dias');
            $table->string('estado', 20);

            // Montos calculados al crear la reserva (RN-02, RN-03, RN-12)
            $table->decimal('subtotal', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('total_alquiler', 10, 2);
            $table->decimal('total_deposito', 10, 2);

            // Montos de la liquidación (RN-05, RN-06, RN-07, RN-08)
            $table->unsignedSmallInteger('dias_atraso')->default(0);
            $table->decimal('multa_retraso', 10, 2)->default(0);
            $table->decimal('costo_danos', 10, 2)->default(0);
            $table->decimal('monto_reembolso', 10, 2)->default(0);
            $table->decimal('monto_deuda', 10, 2)->default(0);

            // Marcas de tiempo del flujo
            $table->timestamp('expira_en')->nullable();
            $table->timestamp('pagado_en')->nullable();
            $table->timestamp('entregado_en')->nullable();
            $table->timestamp('devuelto_en')->nullable();
            $table->timestamp('cerrado_en')->nullable();
            $table->timestamp('cancelado_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha_inicio', 'fecha_fin']); // RNF-09
            $table->index(['estado', 'expira_en']);
        });

        Schema::create('reserva_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('equipo_id')->constrained('equipos');
            $table->decimal('tarifa_aplicada', 10, 2);
            $table->decimal('deposito_aplicado', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('multa', 10, 2)->default(0);
            $table->decimal('costo_danos', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['reserva_id', 'equipo_id']);
            $table->index('equipo_id'); // RNF-09
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users');
            $table->foreignId('reserva_id')->nullable()->constrained('reservas');
            $table->string('tipo', 20);   // ALQUILER | DEPOSITO | MULTA | DANO | REEMBOLSO | PAGO_DEUDA
            $table->decimal('monto', 10, 2);
            $table->string('metodo', 20)->nullable(); // TARJETA | YAPE | PLIN | EFECTIVO | TRANSFERENCIA
            $table->string('referencia', 60)->nullable();
            $table->timestamps();

            $table->index(['tipo', 'created_at']);
        });

        Schema::create('inspecciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_item_id')->unique()->constrained('reserva_items');
            $table->foreignId('empleado_id')->constrained('users');
            $table->string('estado_general', 20); // BUENO | CON_DANOS
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('danos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspeccion_id')->constrained('inspecciones')->cascadeOnDelete();
            $table->string('descripcion');
            $table->string('severidad', 20); // LEVE | MODERADO | GRAVE | PERDIDA_TOTAL
            $table->decimal('costo', 10, 2);
            $table->string('foto_url')->nullable();
            $table->timestamps();
        });

        Schema::create('historial_estados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20);
            $table->foreignId('usuario_id')->nullable()->constrained('users'); // null = sistema
            $table->string('motivo')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_estados');
        Schema::dropIfExists('danos');
        Schema::dropIfExists('inspecciones');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('reserva_items');
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('equipos');
        Schema::dropIfExists('categorias');
    }
};
