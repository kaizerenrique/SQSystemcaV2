<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auth_providers', function (Blueprint $table): void {
            $table->text('token')->change();
        });

        DB::table('auth_providers')->orderBy('id')->chunkById(100, function ($providers): void {
            foreach ($providers as $provider) {
                DB::table('auth_providers')
                    ->where('id', $provider->id)
                    ->update(['token' => Crypt::encryptString($provider->token)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('auth_providers')->orderBy('id')->chunkById(100, function ($providers): void {
            foreach ($providers as $provider) {
                DB::table('auth_providers')
                    ->where('id', $provider->id)
                    ->update(['token' => Crypt::decryptString($provider->token)]);
            }
        });
    }
};
