<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        $duplicateCode = DB::table('historials')
            ->select('url_code')
            ->whereNotNull('url_code')
            ->groupBy('url_code')
            ->havingRaw('COUNT(*) > 1')
            ->value('url_code');

        if ($duplicateCode !== null) {
            throw new RuntimeException('No se puede asegurar url_code: existen códigos QR duplicados en historials.');
        }

        Schema::table('historials', function (Blueprint $table): void {
            $table->unique('url_code', 'historials_url_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('historials', function (Blueprint $table): void {
            $table->dropUnique('historials_url_code_unique');
        });
    }
};
