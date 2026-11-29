<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Añade el ciclo de cumplimiento (asistencia y entrega del resultado)
     * como una dimensión independiente del estado comercial de la reserva.
     */
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table): void {
            $table->string('estado_cumplimiento', 32)->default('pendiente');
            $table->timestamp('asistencia_confirmada_en')->nullable();
            $table->foreignId('atendida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resultado_historial_id')->nullable()->constrained('historials')->nullOnDelete();
            $table->timestamp('resultado_subido_en')->nullable();
            $table->timestamp('resultado_entregado_en')->nullable();
            $table->timestamp('cumplimiento_completado_en')->nullable();
            $table->text('motivo_no_asistio')->nullable();

            $table->index(['laboratorio_id', 'estado_cumplimiento'], 'reservas_lab_cumplimiento_index');
            $table->index(['estado_cumplimiento', 'fecha_preferida'], 'reservas_cumplimiento_fecha_index');
        });

        $this->migrarEstadosExistentes();
    }

    /**
     * Traduce el estado comercial heredado a la nueva dimensión de cumplimiento.
     * Es deliberadamente conservador: una reserva histórica marcada como
     * "completada" solo acredita que la prueba se realizó, no que el resultado
     * se haya entregado, por lo que queda en 'en_proceso'.
     */
    private function migrarEstadosExistentes(): void
    {
        DB::table('reservas')
            ->whereIn('estado', ['pendiente_pago', 'pendiente_revision_laboratorio'])
            ->update(['estado_cumplimiento' => 'pendiente']);

        DB::table('reservas')
            ->where('estado', 'aceptada')
            ->update(['estado_cumplimiento' => 'programada']);

        DB::table('reservas')
            ->where('estado', 'completada')
            ->update([
                'estado_cumplimiento' => 'en_proceso',
                'asistencia_confirmada_en' => DB::raw('COALESCE(prueba_realizada_en, created_at)'),
            ]);

        DB::table('reservas')
            ->whereIn('estado', ['cancelada', 'rechazada', 'expirada'])
            ->update(['estado_cumplimiento' => 'cancelada']);
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table): void {
            $table->dropIndex('reservas_lab_cumplimiento_index');
            $table->dropIndex('reservas_cumplimiento_fecha_index');
            $table->dropConstrainedForeignId('atendida_por');
            $table->dropConstrainedForeignId('resultado_historial_id');
            $table->dropColumn([
                'estado_cumplimiento',
                'asistencia_confirmada_en',
                'resultado_subido_en',
                'resultado_entregado_en',
                'cumplimiento_completado_en',
                'motivo_no_asistio',
            ]);
        });
    }
};
