<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratorio_persona', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratorio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('persona_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['laboratorio_id', 'persona_id']);
        });

        DB::table('historials')
            ->whereNotNull('laboratorio_id')
            ->whereNotNull('persona_id')
            ->distinct()
            ->orderBy('laboratorio_id')
            ->orderBy('persona_id')
            ->select(['laboratorio_id', 'persona_id'])
            ->chunk(500, function ($records): void {
                $now = now();
                $links = $records->map(fn ($record) => [
                    'laboratorio_id' => $record->laboratorio_id,
                    'persona_id' => $record->persona_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('laboratorio_persona')->insertOrIgnore($links);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratorio_persona');
    }
};
