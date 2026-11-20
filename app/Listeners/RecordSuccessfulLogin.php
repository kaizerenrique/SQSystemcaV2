<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        try {
            $date = today()->toDateString();
            $now = now();

            DB::table('daily_login_stats')->insertOrIgnore([
                'date' => $date,
                'successful_logins' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('daily_login_stats')
                ->where('date', $date)
                ->increment('successful_logins', 1, ['updated_at' => $now]);
        } catch (QueryException $exception) {
            Log::error('No se pudo registrar el inicio de sesión para estadísticas.', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
