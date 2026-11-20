<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('valorbcvs', function (Blueprint $table): void {
            $table->timestamp('verificado_en')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('valorbcvs', function (Blueprint $table): void {
            $table->dropIndex(['verificado_en']);
            $table->dropColumn('verificado_en');
        });
    }
};
