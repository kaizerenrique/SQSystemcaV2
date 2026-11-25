<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metodos_pago_laboratorio', function (Blueprint $table): void {
            $table->index('laboratorio_id', 'metodos_pago_laboratorio_laboratorio_id_index');
        });

        Schema::table('metodos_pago_laboratorio', function (Blueprint $table): void {
            $table->dropUnique(['laboratorio_id', 'metodo']);
        });
    }

    public function down(): void
    {
        Schema::table('metodos_pago_laboratorio', function (Blueprint $table): void {
            $table->unique(['laboratorio_id', 'metodo']);
        });

        Schema::table('metodos_pago_laboratorio', function (Blueprint $table): void {
            $table->dropIndex('metodos_pago_laboratorio_laboratorio_id_index');
        });
    }
};
