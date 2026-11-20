<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_login_stats', function (Blueprint $table): void {
            $table->date('date')->primary();
            $table->unsignedBigInteger('successful_logins')->default(0);
            $table->timestamps();
        });

        Schema::create('daily_api_usages', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('endpoint', 255);
            $table->string('method', 10);
            $table->unsignedBigInteger('request_count')->default(0);
            $table->timestamps();
            $table->unique(['date', 'endpoint', 'method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_api_usages');
        Schema::dropIfExists('daily_login_stats');
    }
};
