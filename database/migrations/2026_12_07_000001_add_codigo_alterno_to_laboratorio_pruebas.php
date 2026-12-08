<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laboratorio_pruebas', function (Blueprint $table): void {
            $table->string('codigo_alterno', 100)->nullable();
            $table->unique(['laboratorio_id', 'codigo_alterno']);
        });
    }

    public function down(): void
    {
        Schema::table('laboratorio_pruebas', function (Blueprint $table): void {
            $table->dropUnique(['laboratorio_id', 'codigo_alterno']);
            $table->dropColumn('codigo_alterno');
        });
    }
};
