<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dias_no_laborables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->restrictOnDelete();
            $table->date('fecha');
            $table->string('motivo')->nullable();
            $table->timestamps();
            $table->unique(['laboratorio_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dias_no_laborables');
    }
};
