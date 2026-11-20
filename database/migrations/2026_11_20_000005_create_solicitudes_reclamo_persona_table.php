<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_reclamo_persona', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('persona_id')->constrained()->restrictOnDelete();
            $table->string('estado', 24)->default('pendiente');
            $table->foreignId('verificado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verificado_en')->nullable();
            $table->text('observacion')->nullable();
            $table->timestamps();
            $table->index(['estado', 'created_at']);
            $table->index(['user_id', 'estado']);
            $table->index(['persona_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_reclamo_persona');
    }
};
