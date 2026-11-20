<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $personaId = collect(Schema::getColumns('reservas'))->firstWhere('name', 'persona_id');

        if ($personaId !== null && ! $personaId['nullable']) {
            Schema::table('reservas', function (Blueprint $table): void {
                $table->unsignedBigInteger('persona_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Keep this repair: the original schema intentionally allows reservations without a linked profile.
    }
};
