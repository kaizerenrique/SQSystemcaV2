<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = Schema::getColumnListing('reservas');

        Schema::table('reservas', function (Blueprint $table) use ($columns): void {
            if (! in_array('paciente_nacionalidad', $columns, true)) {
                $table->string('paciente_nacionalidad', 1)->nullable();
            }

            if (! in_array('paciente_cedula', $columns, true)) {
                $table->string('paciente_cedula', 12)->nullable();
            }

            if (! in_array('paciente_nombres', $columns, true)) {
                $table->string('paciente_nombres', 120)->nullable();
            }

            if (! in_array('paciente_apellidos', $columns, true)) {
                $table->string('paciente_apellidos', 120)->nullable();
            }

            if (! in_array('prueba_realizada_en', $columns, true)) {
                $table->timestamp('prueba_realizada_en')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep repaired columns: they may have been created by the original reservation migration.
    }
};
