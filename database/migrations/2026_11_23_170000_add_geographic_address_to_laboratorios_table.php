<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laboratorios', function (Blueprint $table): void {
            $table->foreignId('estado_id')->nullable()->constrained('estados')->restrictOnDelete();
            $table->foreignId('municipio_id')->nullable()->constrained('municipios')->restrictOnDelete();
            $table->foreignId('parroquia_id')->nullable()->constrained('parroquias')->restrictOnDelete();
            $table->foreignId('ciudad_id')->nullable()->constrained('ciudades')->restrictOnDelete();
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->string('google_place_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('laboratorios', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('estado_id');
            $table->dropConstrainedForeignId('municipio_id');
            $table->dropConstrainedForeignId('parroquia_id');
            $table->dropConstrainedForeignId('ciudad_id');
            $table->dropColumn(['latitud', 'longitud', 'google_place_id']);
        });
    }
};
