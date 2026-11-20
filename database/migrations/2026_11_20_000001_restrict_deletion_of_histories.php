<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('historials', function (Blueprint $table): void {
            $table->dropForeign(['persona_id']);
            $table->dropForeign(['laboratorio_id']);
        });

        Schema::table('historials', function (Blueprint $table): void {
            $table->foreign('persona_id')
                ->references('id')
                ->on('personas')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreign('laboratorio_id')
                ->references('id')
                ->on('laboratorios')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('historials', function (Blueprint $table): void {
            $table->dropForeign(['persona_id']);
            $table->dropForeign(['laboratorio_id']);
        });

        Schema::table('historials', function (Blueprint $table): void {
            $table->foreign('persona_id')
                ->references('id')
                ->on('personas')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('laboratorio_id')
                ->references('id')
                ->on('laboratorios')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }
};
