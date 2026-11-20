<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laboratorios', function (Blueprint $table): void {
            $table->text('direccion')->nullable();
            $table->json('horario_atencion')->nullable();
        });

        Schema::create('laboratorio_pruebas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->restrictOnDelete();
            $table->string('nombre', 160);
            $table->text('descripcion')->nullable();
            $table->decimal('precio_usd', 12, 2);
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->unique(['id', 'laboratorio_id']);
            $table->unique(['laboratorio_id', 'nombre']);
            $table->index(['laboratorio_id', 'activa']);
        });

        Schema::create('metodos_pago_laboratorio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->restrictOnDelete();
            $table->string('metodo', 24);
            $table->string('titular')->nullable();
            $table->string('tipo_identificacion', 3)->nullable();
            $table->string('identificacion', 24)->nullable();
            $table->char('codigo_banco', 4)->nullable();
            $table->string('numero_cuenta', 32)->nullable();
            $table->string('telefono', 24)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['laboratorio_id', 'metodo']);
            $table->unique(['id', 'laboratorio_id']);
        });

        Schema::create('reservas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('persona_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('paciente_nacionalidad', 1);
            $table->string('paciente_cedula', 12);
            $table->string('paciente_nombres', 120);
            $table->string('paciente_apellidos', 120);
            $table->date('fecha_preferida');
            $table->time('hora_preferida');
            $table->date('fecha_nacimiento_paciente');
            $table->string('estado', 32)->default('pendiente_pago');
            $table->decimal('total_usd', 12, 2);
            $table->decimal('tasa_bcv', 16, 6);
            $table->decimal('total_bs', 18, 2);
            $table->timestamp('tasa_observada_en');
            $table->timestamp('cotizacion_aceptada_en');
            $table->timestamp('cotizacion_expira_en');
            $table->timestamp('respuesta_laboratorio_en')->nullable();
            $table->text('observacion_laboratorio')->nullable();
            $table->timestamp('prueba_realizada_en')->nullable();
            $table->timestamps();
            $table->unique(['id', 'laboratorio_id']);
            $table->index(['laboratorio_id', 'estado']);
            $table->index(['user_id', 'estado']);
            $table->index(['estado', 'cotizacion_expira_en']);
        });

        Schema::create('reserva_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->restrictOnDelete();
            $table->foreignId('reserva_id');
            $table->foreignId('laboratorio_prueba_id');
            $table->string('nombre_prueba', 160);
            $table->decimal('precio_unitario_usd', 12, 2);
            $table->unsignedSmallInteger('cantidad')->default(1);
            $table->decimal('subtotal_usd', 12, 2);
            $table->timestamps();
            $table->foreign(['reserva_id', 'laboratorio_id'], 'reserva_items_reserva_lab_foreign')
                ->references(['id', 'laboratorio_id'])
                ->on('reservas')
                ->cascadeOnDelete();
            $table->foreign(['laboratorio_prueba_id', 'laboratorio_id'], 'reserva_items_prueba_lab_foreign')
                ->references(['id', 'laboratorio_id'])
                ->on('laboratorio_pruebas')
                ->restrictOnDelete();
        });

        Schema::create('reserva_pagos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->restrictOnDelete();
            $table->foreignId('reserva_id');
            $table->foreignId('metodo_pago_laboratorio_id');
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('metodo', 24);
            $table->json('destino_snapshot')->nullable();
            $table->decimal('monto_bs', 18, 2);
            $table->string('estado', 32)->default('pendiente_comprobante');
            $table->string('referencia', 100)->nullable();
            $table->string('comprobante_path')->nullable();
            $table->timestamp('comprobante_enviado_en')->nullable();
            $table->timestamp('verificado_en')->nullable();
            $table->timestamp('rechazado_en')->nullable();
            $table->text('observacion_rechazo')->nullable();
            $table->string('referencia_reembolso', 100)->nullable();
            $table->timestamp('reembolsado_en')->nullable();
            $table->timestamps();
            $table->index(['reserva_id', 'estado']);
            $table->foreign(['reserva_id', 'laboratorio_id'], 'reserva_pagos_reserva_lab_foreign')
                ->references(['id', 'laboratorio_id'])
                ->on('reservas')
                ->restrictOnDelete();
            $table->foreign(['metodo_pago_laboratorio_id', 'laboratorio_id'], 'reserva_pagos_metodo_lab_foreign')
                ->references(['id', 'laboratorio_id'])
                ->on('metodos_pago_laboratorio')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva_pagos');
        Schema::dropIfExists('reserva_items');
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('metodos_pago_laboratorio');
        Schema::dropIfExists('laboratorio_pruebas');

        Schema::table('laboratorios', function (Blueprint $table): void {
            $table->dropColumn(['direccion', 'horario_atencion']);
        });
    }
};
