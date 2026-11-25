<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reserva_pagos', 'rechazado_en')) {
            Schema::table('reserva_pagos', function (Blueprint $table): void {
                $table->timestamp('rechazado_en')->nullable();
            });
        }

        if (! Schema::hasColumn('reserva_pagos', 'observacion_rechazo')) {
            Schema::table('reserva_pagos', function (Blueprint $table): void {
                $table->text('observacion_rechazo')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep repaired columns: they may have been created by the original table migration.
    }
};
