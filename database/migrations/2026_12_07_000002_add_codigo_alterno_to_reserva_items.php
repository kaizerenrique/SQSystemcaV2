<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reserva_items', function (Blueprint $table): void {
            $table->string('codigo_alterno', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reserva_items', function (Blueprint $table): void {
            $table->dropColumn('codigo_alterno');
        });
    }
};
